<?php

namespace App\Domains\Orders\Services;

use App\Domains\GpRequests\Models\GpRequest;
use App\Domains\GpRequests\Services\ApprovedRequests;
use App\Domains\Medicines\Models\Medicine;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Repositories\OrderRepository;
use App\Domains\Patients\Services\GpSurgeryService;
use Illuminate\Validation\ValidationException;

/** The checks that need the database. The form shows their problems together with the others. */
class OrderFormCheck
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly OrderMedicines $medicines,
        private readonly ApprovedRequests $approvedRequests,
        private readonly GpSurgeryService $surgeries,
    ) {}

    /**
     * OR-13: a GP is required, but some surgeries have none saved.
     *
     * @return array<string, string> Field => message.
     */
    public function gpProblems(string $surgeryId, ?string $gpId, ?Order $order): array
    {
        // An order keeps its GP, also when that GP became inactive.
        if ($order !== null && $order->gp_surgery_id === $surgeryId && $order->gp_id === $gpId) {
            return [];
        }

        try {
            $this->surgeries->checkSelection($surgeryId, $gpId);
        } catch (ValidationException) {
            return ['gp_surgery_id' => 'Select the GP.'];
        }

        return $gpId === null && $this->surgeries->hasActiveGp($surgeryId) ? ['gp_surgery_id' => 'Select the GP.'] : [];
    }

    /**
     * OR-15, OR-16: an approved request of this patient without another order, and only the
     * medicines that the GP approved.
     *
     * @param  array<int|string, ?Medicine>  $medicines  For each row.
     * @param  bool  $lock  When saving, inside the transaction.
     * @return array<string, string> Field => message.
     */
    public function gpRequestProblems(string $requestId, string $patientId, array $medicines, ?Order $order, bool $lock = false): array
    {
        $request = $this->approvedRequests->find($requestId, $patientId, $lock);

        if ($request === null) {
            return ['gp_request_id' => 'Select the approved GP request.'];
        }

        if ($this->orders->existsForGpRequest($request->id, $order?->id)) {
            return ['gp_request_id' => "There is already an order for {$request->request_code}."];
        }

        $approved = $this->approvedIds($request);
        $problems = [];

        foreach ($medicines as $index => $medicine) {
            if ($medicine !== null && ! in_array($medicine->id, $approved, true)) {
                $problems["items.{$index}.medicine_id"] = "{$medicine->label()} was not approved in {$request->request_code}. Remove it, or enter a separate order.";
            }
        }

        return $problems;
    }

    /**
     * @param  array<int|string, ?Medicine>  $medicines  For each row.
     * @return array<string, string> Field => message.
     */
    public function medicineProblems(array $medicines, ?string $gpRequestId, ?string $patientId, ?Order $order): array
    {
        $request = $gpRequestId === null || $patientId === null ? null : $this->approvedRequests->find($gpRequestId, $patientId);

        // The GP approved it, or the order has it already.
        return $this->medicines->problems($medicines, [
            ...$order?->items->pluck('medicine_id')->all() ?? [],
            ...$request === null ? [] : $this->approvedIds($request),
        ]);
    }

    public function usedIn(string $reference, ?Order $order): ?Order
    {
        return $this->orders->findByReference($reference, $order?->id);
    }

    /** @return list<string> */
    private function approvedIds(GpRequest $request): array
    {
        return $request->approvedItems()->pluck('medicine_id')->all();
    }
}
