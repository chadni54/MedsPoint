<?php

namespace App\Domains\Orders\Controllers;

use App\Domains\GpRequests\Services\ApprovedRequests;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Requests\ApprovedGpRequestsRequest;
use App\Domains\Orders\Requests\CheckMedicineRequest;
use App\Domains\Orders\Requests\FinishDispensingRequest;
use App\Domains\Orders\Requests\SaveOrderRequest;
use App\Domains\Orders\Requests\SearchOrdersRequest;
use App\Domains\Orders\Resources\ApprovedGpRequestResource;
use App\Domains\Orders\Resources\OrderListResource;
use App\Domains\Orders\Resources\OrderResource;
use App\Domains\Orders\Services\DispensingService;
use App\Domains\Orders\Services\OrderService;
use App\Shared\Responses\ApiResponse;
use App\Shared\Support\PageMeta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController
{
    public function __construct(
        private readonly OrderService $orders,
        private readonly DispensingService $dispensing,
        private readonly ApprovedRequests $approvedRequests,
    ) {}

    public function search(SearchOrdersRequest $request): JsonResponse
    {
        $filters = $request->filters();
        $page = $this->orders->search($filters, $request->page());

        return ApiResponse::success([
            'orders' => OrderListResource::collection($page->getCollection()),
            'counts' => $this->orders->tabCounts($filters),
            'meta' => PageMeta::of($page),
        ]);
    }

    /** The choices for "Approved GP request" on the form. */
    public function approvedGpRequests(ApprovedGpRequestsRequest $request, string $patient): JsonResponse
    {
        $found = $this->approvedRequests->withoutOrder($patient, $request->validated('order_id'));

        return ApiResponse::success(['gp_requests' => ApprovedGpRequestResource::collection($found)]);
    }

    public function store(SaveOrderRequest $request): JsonResponse
    {
        $order = $this->orders->create($request->fields(), $request->user());

        return $this->saved($order, "Order {$order->order_code} saved for {$order->currentPatient()->full_name}", 201);
    }

    public function show(string $order): JsonResponse
    {
        return ApiResponse::success(['order' => new OrderResource($this->orders->details($order))]);
    }

    public function update(SaveOrderRequest $request, string $order): JsonResponse
    {
        $saved = $this->orders->edit($order, $request->version(), $request->fields(), $request->user());

        return $this->saved($saved, "Order {$saved->order_code} saved for {$saved->currentPatient()->full_name}");
    }

    public function startDispensing(Request $request, string $order): JsonResponse
    {
        $saved = $this->dispensing->start($order, $request->user());

        return $this->saved($saved, "Dispensing started for {$saved->order_code}");
    }

    public function check(CheckMedicineRequest $request, string $order): JsonResponse
    {
        $item = $this->dispensing->check($order, $request->validated('item_id'), $request->boolean('is_checked'), $request->user());

        return ApiResponse::success(['item' => ['id' => $item->id, 'is_checked' => $item->checked_at !== null]]);
    }

    public function finishDispensing(FinishDispensingRequest $request, string $order): JsonResponse
    {
        $saved = $this->dispensing->finish($order, $request->picks(), $request->user());

        return $this->saved($saved, "Dispensing finished for {$saved->order_code}");
    }

    public function pack(Request $request, string $order): JsonResponse
    {
        $saved = $this->dispensing->pack($order, $request->user());

        return $this->saved($saved, "Order {$saved->order_code} is packed");
    }

    private function saved(Order $order, string $message, int $status = 200): JsonResponse
    {
        return ApiResponse::success(['order' => [
            'id' => $order->id,
            'order_code' => $order->order_code,
            'status' => $order->status->value,
            'version' => $order->version,
            // The next step depends on it: start dispensing, or wait for stock.
            'is_short' => $order->load('items.medicine.batches')->shortages() !== [],
        ]], $message, $status);
    }
}
