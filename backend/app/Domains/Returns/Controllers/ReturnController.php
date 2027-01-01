<?php

namespace App\Domains\Returns\Controllers;

use App\Domains\Returns\Requests\ConfirmReturnRequest;
use App\Domains\Returns\Requests\SearchReturnsRequest;
use App\Domains\Returns\Resources\ReturnResource;
use App\Domains\Returns\Resources\ReturnRowResource;
use App\Domains\Returns\Services\ReturnService;
use App\Domains\Riders\Resources\RiderSummaryResource;
use App\Shared\Responses\ApiResponse;
use App\Shared\Support\PageMeta;
use Illuminate\Http\JsonResponse;

class ReturnController
{
    public function __construct(private readonly ReturnService $returns) {}

    public function search(SearchReturnsRequest $request): JsonResponse
    {
        $filters = $request->filters();
        $page = $this->returns->search($filters, $request->page());

        return ApiResponse::success([
            'returns' => ReturnRowResource::collection($page->getCollection()),
            'counts' => $this->returns->tabCounts($filters),
            'riders' => RiderSummaryResource::collection($this->returns->riders()),
            'meta' => PageMeta::of($page),
        ]);
    }

    public function show(string $return): JsonResponse
    {
        return ApiResponse::success(['return' => new ReturnResource($this->returns->details($return))]);
    }

    public function confirm(ConfirmReturnRequest $request, string $return): JsonResponse
    {
        $this->returns->confirm($return, $request->validated('comment'), $request->user());
        $saved = $this->returns->details($return);

        return ApiResponse::success(
            ['return' => new ReturnResource($saved)],
            "{$saved->failure->delivery->package->package_code} is back at the pharmacy",
        );
    }
}
