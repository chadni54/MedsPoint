<?php

namespace App\Domains\Schedule\Controllers;

use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\Deliveries\Resources\DeliveryListResource;
use App\Domains\Schedule\Requests\AssignRequest;
use App\Domains\Schedule\Requests\ChangeDateRequest;
use App\Domains\Schedule\Requests\DayRequest;
use App\Domains\Schedule\Requests\ReassignRequest;
use App\Domains\Schedule\Resources\DayRiderResource;
use App\Domains\Schedule\Services\ScheduleService;
use App\Domains\Schedule\Support\TimeSlots;
use App\Shared\Responses\ApiResponse;
use App\Shared\Support\PageMeta;
use Illuminate\Http\JsonResponse;

class ScheduleController
{
    public function __construct(private readonly ScheduleService $schedule) {}

    public function show(DayRequest $request): JsonResponse
    {
        $page = $this->schedule->day($request->day(), $request->page());

        return ApiResponse::success([
            'date' => $request->day(),
            'riders' => DayRiderResource::collection($this->schedule->riders($request->day())),
            'deliveries' => DeliveryListResource::collection($page->getCollection()),
            'cancelled_by_riders' => DeliveryListResource::collection($this->schedule->cancelledByRiders()),
            'meta' => PageMeta::of($page),
        ]);
    }

    /** What the forms to assign and reassign need. */
    public function riders(DayRequest $request): JsonResponse
    {
        return ApiResponse::success([
            'date' => $request->day(),
            'riders' => DayRiderResource::collection($this->schedule->riders($request->day())),
            'times' => TimeSlots::times(),
        ]);
    }

    public function assign(AssignRequest $request): JsonResponse
    {
        $assigned = $this->schedule->assign(
            $request->versions(),
            $request->validated('slot_from'),
            $request->validated('slot_to'),
            $request->validated('rider_id'),
            $request->user(),
        );
        $rider = $assigned->first()->assignment()->rider->full_name;
        $what = $assigned->count() === 1
            ? "{$assigned->first()->request_code} is"
            : "{$assigned->count()} deliveries are";

        return ApiResponse::success(
            ['deliveries' => $assigned->map($this->saved(...))->values()],
            "{$what} assigned to {$rider}",
            201,
        );
    }

    public function reassign(ReassignRequest $request, string $delivery): JsonResponse
    {
        $saved = $this->schedule->reassign(
            $delivery,
            (int) $request->validated('version'),
            $request->validated('rider_id'),
            $request->validated('reason'),
            $request->user(),
        );

        return ApiResponse::success(
            ['delivery' => $this->saved($saved)],
            "{$saved->request_code} is moved to {$saved->assignment()->rider->full_name}",
        );
    }

    public function changeDate(ChangeDateRequest $request, string $delivery): JsonResponse
    {
        $saved = $this->schedule->changeDate(
            $delivery,
            (int) $request->validated('version'),
            $request->validated('delivery_date'),
            $request->user(),
        );

        return ApiResponse::success(
            ['delivery' => $this->saved($saved)],
            "{$saved->request_code} has a new date. Assign a rider again",
        );
    }

    /** @return array<string, mixed> */
    private function saved(DeliveryRequest $delivery): array
    {
        return [
            'id' => $delivery->id,
            'request_code' => $delivery->request_code,
            'status' => $delivery->status->value,
            'version' => $delivery->version,
        ];
    }
}
