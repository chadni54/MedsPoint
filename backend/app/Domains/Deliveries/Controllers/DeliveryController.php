<?php

namespace App\Domains\Deliveries\Controllers;

use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\Deliveries\Requests\CancelDeliveryRequest;
use App\Domains\Deliveries\Requests\SaveDeliveryRequest;
use App\Domains\Deliveries\Requests\SearchDeliveriesRequest;
use App\Domains\Deliveries\Resources\DeliveryFormResource;
use App\Domains\Deliveries\Resources\DeliveryListResource;
use App\Domains\Deliveries\Resources\DeliveryResource;
use App\Domains\Deliveries\Services\DeliveryService;
use App\Shared\Responses\ApiResponse;
use App\Shared\Support\PageMeta;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;

class DeliveryController
{
    public function __construct(private readonly DeliveryService $deliveries) {}

    public function search(SearchDeliveriesRequest $request): JsonResponse
    {
        $filters = $request->filters();
        $page = $this->deliveries->search($filters, $request->page());

        return ApiResponse::success([
            'deliveries' => DeliveryListResource::collection($page->getCollection()),
            'counts' => $this->deliveries->tabCounts($filters),
            'meta' => PageMeta::of($page),
        ]);
    }

    /** What staff can choose from on the form of this patient. */
    public function form(string $patient): JsonResponse
    {
        return ApiResponse::success(['form' => new DeliveryFormResource($this->deliveries->form($patient))]);
    }

    public function store(SaveDeliveryRequest $request): JsonResponse
    {
        $delivery = $this->deliveries->create($request->fields(), $request->user());
        $date = CarbonImmutable::parse($delivery->delivery_date)->format('d/m/Y');

        return $this->saved($delivery, "Delivery request {$delivery->request_code} created and scheduled for {$date}", 201);
    }

    public function show(string $delivery): JsonResponse
    {
        return ApiResponse::success(['delivery' => new DeliveryResource($this->deliveries->details($delivery))]);
    }

    public function update(SaveDeliveryRequest $request, string $delivery): JsonResponse
    {
        $saved = $this->deliveries->edit($delivery, $request->version(), $request->fields(), $request->user());

        return $this->saved($saved, "Delivery request {$saved->request_code} saved");
    }

    public function cancel(CancelDeliveryRequest $request, string $delivery): JsonResponse
    {
        $saved = $this->deliveries->cancel(
            $delivery,
            (int) $request->validated('version'),
            $request->validated('reason'),
            $request->user(),
        );

        return $this->saved($saved, "Delivery request {$saved->request_code} cancelled");
    }

    private function saved(DeliveryRequest $delivery, string $message, int $status = 200): JsonResponse
    {
        return ApiResponse::success(['delivery' => [
            'id' => $delivery->id,
            'request_code' => $delivery->request_code,
            'patient_id' => $delivery->patient_id,
            'status' => $delivery->status->value,
            'version' => $delivery->version,
        ]], $message, $status);
    }
}
