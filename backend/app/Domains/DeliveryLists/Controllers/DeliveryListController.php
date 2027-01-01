<?php

namespace App\Domains\DeliveryLists\Controllers;

use App\Domains\DeliveryLists\Models\DeliveryList;
use App\Domains\DeliveryLists\Requests\AddDeliveriesRequest;
use App\Domains\DeliveryLists\Requests\CreateDeliveryListRequest;
use App\Domains\DeliveryLists\Requests\DeliveryChoicesRequest;
use App\Domains\DeliveryLists\Requests\SearchDeliveryListsRequest;
use App\Domains\DeliveryLists\Resources\ListDetailsResource;
use App\Domains\DeliveryLists\Resources\ListedDeliveryResource;
use App\Domains\DeliveryLists\Resources\ListSummaryResource;
use App\Domains\DeliveryLists\Services\DeliveryListService;
use App\Domains\Riders\Resources\RiderSummaryResource;
use App\Shared\Responses\ApiResponse;
use App\Shared\Support\PageMeta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeliveryListController
{
    public function __construct(private readonly DeliveryListService $lists) {}

    public function search(SearchDeliveryListsRequest $request): JsonResponse
    {
        $filters = $request->filters();
        $page = $this->lists->search($filters, $request->page());

        return ApiResponse::success([
            'lists' => ListSummaryResource::collection($page->getCollection()),
            'counts' => $this->lists->tabCounts($filters),
            'riders' => RiderSummaryResource::collection($this->lists->riders()),
            'meta' => PageMeta::of($page),
        ]);
    }

    public function show(string $list): JsonResponse
    {
        return ApiResponse::success(['list' => new ListDetailsResource($this->lists->details($list))]);
    }

    public function choices(DeliveryChoicesRequest $request): JsonResponse
    {
        $found = $this->lists->choices($request->type(), $request->day());
        $max = config('delivery_lists.deliveries.max_choices');

        return ApiResponse::success([
            'date' => $request->day(),
            'deliveries' => ListedDeliveryResource::collection($found->take($max)),
            'has_more' => $found->count() > $max,
        ]);
    }

    public function store(CreateDeliveryListRequest $request): JsonResponse
    {
        $list = $this->lists->create($request->type(), $request->day(), $request->deliveryIds(), $request->user());

        return $this->saved($list, "Delivery list {$list->list_code} created", 201);
    }

    public function add(AddDeliveriesRequest $request, string $list): JsonResponse
    {
        $count = count($request->deliveryIds());
        $saved = $this->lists->add($list, $request->deliveryIds(), $request->user());

        return $this->saved($saved, ($count === 1 ? '1 delivery' : "{$count} deliveries")." added to {$saved->list_code}");
    }

    public function remove(Request $request, string $list, string $delivery): JsonResponse
    {
        $removed = $this->lists->remove($list, $delivery, $request->user());

        return ApiResponse::success(null, "{$removed->request_code} removed from {$removed->deliveryList->list_code}");
    }

    private function saved(DeliveryList $list, string $message, int $status = 200): JsonResponse
    {
        return ApiResponse::success(['list' => $list->only(['id', 'list_code'])], $message, $status);
    }
}
