<?php

namespace App\Domains\ActivityLogs\Controllers;

use App\Domains\ActivityLogs\Requests\SearchActivityRequest;
use App\Domains\ActivityLogs\Resources\ActivityLogResource;
use App\Domains\ActivityLogs\Services\ActivityLogService;
use App\Shared\Responses\ApiResponse;
use App\Shared\Support\PageMeta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Only reads. Nothing in Medspoint changes or deletes an entry. */
class ActivityLogController
{
    public function __construct(private readonly ActivityLogService $logs) {}

    public function search(SearchActivityRequest $request): JsonResponse
    {
        $page = $this->logs->search($request->filters(), $request->page());

        return ApiResponse::success([
            'entries' => ActivityLogResource::collection($page->getCollection()),
            'meta' => PageMeta::of($page),
        ]);
    }

    public function filters(): JsonResponse
    {
        return ApiResponse::success($this->logs->choices());
    }

    public function show(Request $request, int $entry): JsonResponse
    {
        $found = $this->logs->details($entry);

        return ApiResponse::success(['entry' => [
            ...(new ActivityLogResource($found))->toArray($request),
            'changes' => $found->changes ?? [],
        ]]);
    }
}
