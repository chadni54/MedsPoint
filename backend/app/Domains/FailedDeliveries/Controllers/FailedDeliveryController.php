<?php

namespace App\Domains\FailedDeliveries\Controllers;

use App\Domains\FailedDeliveries\Models\DeliveryFailure;
use App\Domains\FailedDeliveries\Requests\RecordFailureRequest;
use App\Domains\FailedDeliveries\Requests\RescheduleRequest;
use App\Domains\FailedDeliveries\Requests\SearchFailuresRequest;
use App\Domains\FailedDeliveries\Requests\StartReturnRequest;
use App\Domains\FailedDeliveries\Resources\FailureChoiceResource;
use App\Domains\FailedDeliveries\Resources\FailureResource;
use App\Domains\FailedDeliveries\Resources\FailureRowResource;
use App\Domains\FailedDeliveries\Services\FailedDeliveryService;
use App\Domains\Riders\Resources\RiderSummaryResource;
use App\Shared\Responses\ApiResponse;
use App\Shared\Support\PageMeta;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;

class FailedDeliveryController
{
    public function __construct(private readonly FailedDeliveryService $failures) {}

    public function search(SearchFailuresRequest $request): JsonResponse
    {
        $filters = $request->filters();
        $page = $this->failures->search($filters, $request->page());

        return ApiResponse::success([
            'failures' => FailureRowResource::collection($page->getCollection()),
            'counts' => $this->failures->tabCounts($filters),
            'riders' => RiderSummaryResource::collection($this->failures->riders()),
            'meta' => PageMeta::of($page),
        ]);
    }

    public function show(string $failure): JsonResponse
    {
        return ApiResponse::success(['failure' => new FailureResource($this->failures->details($failure))]);
    }

    public function form(): JsonResponse
    {
        return ApiResponse::success(['deliveries' => FailureChoiceResource::collection($this->failures->choices())]);
    }

    public function store(RecordFailureRequest $request): JsonResponse
    {
        $failure = $this->failures->record(
            $request->validated('delivery_id'),
            (int) $request->validated('version'),
            $request->reason(),
            $request->validated('comment'),
            $request->attemptedAt(),
            $request->user(),
        );

        return $this->saved($failure, "{$failure->delivery->request_code} is recorded as failed", 201);
    }

    public function reschedule(RescheduleRequest $request, string $failure): JsonResponse
    {
        $saved = $this->failures->reschedule(
            $failure,
            (int) $request->validated('version'),
            $request->validated('rider_id'),
            $request->details(),
            $request->user(),
        );
        $date = CarbonImmutable::parse($saved->delivery->delivery_date)->format('d/m/Y');

        return $this->saved($saved, "{$saved->delivery->request_code} is rescheduled for {$date}");
    }

    public function startReturn(StartReturnRequest $request, string $failure): JsonResponse
    {
        $saved = $this->failures->startReturn($failure, (int) $request->validated('version'), $request->user());

        return $this->saved($saved, "{$saved->delivery->package->package_code} is returning to the pharmacy");
    }

    private function saved(DeliveryFailure $failure, string $message, int $status = 200): JsonResponse
    {
        return ApiResponse::success(['failure' => $failure->only(['id'])], $message, $status);
    }
}
