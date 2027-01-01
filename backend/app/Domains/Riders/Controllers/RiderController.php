<?php

namespace App\Domains\Riders\Controllers;

use App\Domains\Deliveries\Resources\DeliveryListResource;
use App\Domains\Riders\Requests\RiderDeliveriesRequest;
use App\Domains\Riders\Requests\RiderVersionRequest;
use App\Domains\Riders\Requests\SaveRiderRequest;
use App\Domains\Riders\Requests\SearchRidersRequest;
use App\Domains\Riders\Resources\RiderResource;
use App\Domains\Riders\Services\RiderService;
use App\Domains\Riders\Support\SavedRider;
use App\Domains\Schedule\Services\AssignmentLookup;
use App\Models\User;
use App\Shared\Responses\ApiResponse;
use App\Shared\Support\PageMeta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RiderController
{
    public function __construct(private readonly RiderService $riders) {}

    public function search(SearchRidersRequest $request): JsonResponse
    {
        $filters = $request->filters();
        $page = $this->riders->search($filters, $request->page());
        $today = $this->riders->deliveriesToday($page->getCollection()->modelKeys());

        return ApiResponse::success([
            'riders' => $page->getCollection()->map(fn (User $rider) => [
                ...(new RiderResource($rider))->toArray($request),
                'deliveries_today' => $today[$rider->id] ?? 0,
            ]),
            'counts' => $this->riders->tabCounts($filters),
            'meta' => PageMeta::of($page),
        ]);
    }

    public function show(Request $request, string $rider): JsonResponse
    {
        $found = $this->riders->details($rider);

        return ApiResponse::success(['rider' => [
            ...(new RiderResource($found))->toArray($request),
            'open_deliveries' => $this->riders->openDeliveries($found),
        ]]);
    }

    public function deliveries(RiderDeliveriesRequest $request, AssignmentLookup $assignments, string $rider): JsonResponse
    {
        $page = $assignments->ofRider($this->riders->details($rider)->id, $request->day(), $request->page());

        return ApiResponse::success([
            'date' => $request->day(),
            'deliveries' => DeliveryListResource::collection($page->getCollection()),
            'meta' => PageMeta::of($page),
        ]);
    }

    public function store(SaveRiderRequest $request): JsonResponse
    {
        $saved = $this->riders->add($request->fields(), $request->user(), $request->ip());
        $rider = $saved->rider;

        return $this->saved($saved, "{$rider->full_name} is added as {$rider->riderProfile->rider_type->inText()}", 201);
    }

    public function update(SaveRiderRequest $request, string $rider): JsonResponse
    {
        $saved = $this->riders->edit($rider, $request->version(), $request->fields(), $request->user(), $request->ip());

        return $this->saved($saved, "{$saved->rider->full_name} is saved");
    }

    public function deactivate(RiderVersionRequest $request, string $rider): JsonResponse
    {
        $saved = $this->riders->deactivate($rider, $request->version(), $request->user(), $request->ip());

        return $this->saved($saved, "{$saved->rider->full_name} is inactive");
    }

    public function activate(RiderVersionRequest $request, string $rider): JsonResponse
    {
        $saved = $this->riders->activate($rider, $request->version(), $request->user(), $request->ip());

        return $this->saved($saved, "{$saved->rider->full_name} is active");
    }

    public function resetPin(Request $request, string $rider): JsonResponse
    {
        $saved = $this->riders->resetPin($rider, $request->user(), $request->ip());

        return $this->saved($saved, "{$saved->rider->full_name} has a new temporary PIN");
    }

    /** The only answer with a PIN, so no browser or proxy may keep it. */
    private function saved(SavedRider $saved, string $message, int $status = 200): JsonResponse
    {
        return ApiResponse::success([
            'rider' => new RiderResource($saved->rider),
            'temporary_pin' => $saved->temporaryPin,
        ], $message, $status)->header('Cache-Control', 'no-store, private');
    }
}
