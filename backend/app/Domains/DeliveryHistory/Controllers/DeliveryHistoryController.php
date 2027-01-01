<?php

namespace App\Domains\DeliveryHistory\Controllers;

use App\Domains\DeliveryHistory\Requests\SearchHistoryRequest;
use App\Domains\DeliveryHistory\Resources\HistoryResource;
use App\Domains\DeliveryHistory\Resources\HistoryRowResource;
use App\Domains\DeliveryHistory\Services\DeliveryHistoryService;
use App\Domains\Riders\Resources\RiderSummaryResource;
use App\Shared\Responses\ApiResponse;
use App\Shared\Support\PageMeta;
use Illuminate\Http\JsonResponse;

class DeliveryHistoryController
{
    public function __construct(private readonly DeliveryHistoryService $history) {}

    public function search(SearchHistoryRequest $request): JsonResponse
    {
        $page = $this->history->search($request->filters(), $request->page());

        return ApiResponse::success([
            'deliveries' => HistoryRowResource::collection($page->getCollection()),
            'riders' => RiderSummaryResource::collection($this->history->riders()),
            'meta' => PageMeta::of($page),
        ]);
    }

    public function show(string $delivery): JsonResponse
    {
        return ApiResponse::success(['delivery' => new HistoryResource($this->history->details($delivery))]);
    }
}
