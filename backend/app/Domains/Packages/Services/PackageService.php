<?php

namespace App\Domains\Packages\Services;

use App\Domains\ActivityLogs\Enums\ActivityAction;
use App\Domains\ActivityLogs\Services\ActivityRecorder;
use App\Domains\ActivityLogs\Support\ActivityRecord;
use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\Deliveries\Services\DeliveryLookup;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Services\PackingService;
use App\Domains\Packages\Enums\PackageStatus;
use App\Domains\Packages\Enums\PackageTab;
use App\Domains\Packages\Models\Package;
use App\Domains\Packages\Repositories\PackageRepository;
use App\Domains\Packages\Support\PackageFilters;
use App\Domains\Packages\Support\PackageRow;
use App\Models\User;
use App\Shared\Support\NumberSequence;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PackageService
{
    public function __construct(
        private readonly PackageRepository $packages,
        private readonly PackingService $packing,
        private readonly DeliveryLookup $deliveries,
        private readonly ActivityRecorder $activity,
    ) {}

    /** @return LengthAwarePaginator<int, PackageRow> */
    public function search(PackageFilters $filters, int $page): LengthAwarePaginator
    {
        $found = $this->packages->page($filters, $page, config('packages.list.per_page'));
        $orderIds = $found->getCollection()->modelKeys();
        $packages = $this->packages->forOrders($orderIds);
        $deliveries = $this->deliveries->newestForOrders($orderIds);

        return $found->through(fn (Order $order) => new PackageRow($order, $packages->get($order->id), $deliveries->get($order->id)));
    }

    /** @return array<string, int> Every tab, with "all" as their sum. */
    public function tabCounts(PackageFilters $filters): array
    {
        $found = $this->packages->countByOrderStatus($filters);
        $counts = [];

        foreach (PackageTab::cases() as $tab) {
            $counts[$tab->value] = array_sum(array_map(
                fn (PackageStatus $status) => $found[$status->orderStatus()->value] ?? 0,
                $tab->statuses(),
            ));
        }

        return ['all' => array_sum($counts), ...$counts];
    }

    public function details(string $id): Package
    {
        return $this->packages->detailsOrFail($id);
    }

    public function deliveryOf(Package $package): ?DeliveryRequest
    {
        return $this->deliveries->newestForOrders([$package->order_id])->get($package->order_id);
    }

    /** The order for the form. Refused when it cannot be packed. */
    public function form(string $orderId): Order
    {
        return $this->packing->packable($orderId)->load(['items', 'patient.mainRecord']);
    }

    /**
     * What the form shows. pack() checks it again, with a lock.
     *
     * @param  ?list<string>  $itemIds  Null when they are wrong already, as with the barcode.
     * @return array<string, string> Field => message.
     */
    public function problems(string $orderId, ?array $itemIds, ?string $barcode): array
    {
        return $this->problemsOf($this->packing->packable($orderId), $itemIds, $barcode);
    }

    /**
     * PAC-20: the package and the status of the order are saved together.
     *
     * @param  list<string>  $itemIds  The medicines that staff put in the package.
     */
    public function pack(string $orderId, array $itemIds, string $barcode, User $user): Package
    {
        return $this->refusingUsed($barcode, fn () => DB::transaction(function () use ($orderId, $itemIds, $barcode, $user): Package {
            $order = $this->packing->packable($orderId, lock: true);
            $this->refuse($this->problemsOf($order, $itemIds, $barcode));
            $this->packing->pack($order, $user);
            $number = NumberSequence::next('packages');

            $package = $this->packages->create([
                'package_number' => $number,
                'package_code' => "PK-{$number}",
                'order_id' => $order->id,
                'barcode' => $barcode,
                'ready_at' => now(),
                'packed_by' => $user->id,
            ]);
            $this->activity->record(ActivityAction::PackagesPacked, $user, $this->recordOf($package));

            return $package;
        }));
    }

    /** A wrong or damaged label. Only until the package leaves, because the rider scans it. */
    public function changeBarcode(string $id, string $barcode, User $user): Package
    {
        $orderId = $this->packages->findOrFail($id)->order_id;

        return $this->refusingUsed($barcode, fn () => DB::transaction(function () use ($id, $orderId, $barcode, $user): Package {
            $order = $this->packing->lockPacked($orderId);
            // Read after the lock, so that the history has the barcode that is replaced.
            $package = $this->packages->findOrFail($id);

            if ($package->barcode !== $barcode) {
                $this->refuse($this->barcodeProblems($order, $barcode));
                $this->packing->recordNewBarcode($order, $package->barcode, $barcode, $user);
                $this->packages->changeBarcode($package, $barcode);
                $this->activity->record(ActivityAction::PackagesBarcodeChanged, $user, $this->recordOf($package));
            }

            return $package;
        }));
    }

    private function recordOf(Package $package): ActivityRecord
    {
        return new ActivityRecord($package->package_code, 'package', $package->id);
    }

    /**
     * @param  ?list<string>  $itemIds
     * @return array<string, string>
     */
    private function problemsOf(Order $order, ?array $itemIds, ?string $barcode): array
    {
        $problems = $barcode === null ? [] : $this->barcodeProblems($order, $barcode);

        if ($itemIds !== null) {
            $needed = $order->items->modelKeys();
            sort($needed);
            sort($itemIds);

            // Not the number of medicines: one could be there twice.
            if ($itemIds !== $needed) {
                $problems['item_ids'] = 'Put every medicine in the package, or go back to the order.';
            }
        }

        return $problems;
    }

    /** @return array<string, string> */
    private function barcodeProblems(Order $order, string $barcode): array
    {
        $other = $this->packages->findByBarcode($barcode);

        return match (true) {
            $other !== null => ['barcode' => $this->alreadyUsed($other)],
            // It is on the outside of the package.
            str_contains($barcode, $order->currentPatient()->nhs_number) => ['barcode' => 'This is the NHS number. Scan the barcode of the package.'],
            default => [],
        };
    }

    /** @param array<string, string> $problems */
    private function refuse(array $problems): void
    {
        if ($problems !== []) {
            throw ValidationException::withMessages($problems);
        }
    }

    /**
     * The unique index decides, so that two people cannot use one barcode at the same moment.
     *
     * @param  Closure(): Package  $save
     */
    private function refusingUsed(string $barcode, Closure $save): Package
    {
        try {
            return $save();
        } catch (UniqueConstraintViolationException $e) {
            $other = $this->packages->findByBarcode($barcode);

            throw $other === null ? $e : ValidationException::withMessages(['barcode' => $this->alreadyUsed($other)]);
        }
    }

    private function alreadyUsed(Package $package): string
    {
        return "This barcode is already on package {$package->package_code}. Scan a new one.";
    }
}
