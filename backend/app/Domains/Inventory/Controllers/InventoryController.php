<?php

namespace App\Domains\Inventory\Controllers;

use App\Domains\Inventory\Enums\MovementKind;
use App\Domains\Inventory\Requests\ListInventoryRequest;
use App\Domains\Inventory\Requests\ListMovementsRequest;
use App\Domains\Inventory\Requests\SaveLevelsRequest;
use App\Domains\Inventory\Requests\UsageRequest;
use App\Domains\Inventory\Resources\StockMovementResource;
use App\Domains\Inventory\Resources\StockOverviewResource;
use App\Domains\Inventory\Services\InventoryService;
use App\Shared\Responses\ApiResponse;
use App\Shared\Support\PageMeta;
use Illuminate\Http\JsonResponse;

class InventoryController
{
    public function __construct(private readonly InventoryService $inventory) {}

    public function index(ListInventoryRequest $request): JsonResponse
    {
        ['page' => $page, 'counts' => $counts] = $this->inventory->search($request->filters(), $request->page());

        return ApiResponse::success([
            'medicines' => StockOverviewResource::collection($page->getCollection()),
            'counts' => $counts,
            'meta' => PageMeta::of($page),
        ]);
    }

    public function alerts(): JsonResponse
    {
        return ApiResponse::success(['count' => $this->inventory->alertCount()]);
    }

    public function show(string $medicine): JsonResponse
    {
        return ApiResponse::success(['medicine' => $this->resource($medicine)]);
    }

    public function movements(ListMovementsRequest $request, string $medicine): JsonResponse
    {
        $page = $this->inventory->movements(
            $medicine,
            $request->enum('kind', MovementKind::class),
            $request->validated('from'),
            $request->validated('to'),
            $request->integer('page', 1),
        );

        return ApiResponse::success([
            'movements' => StockMovementResource::collection($page->getCollection()),
            'meta' => PageMeta::of($page),
        ]);
    }

    public function usage(UsageRequest $request, string $medicine): JsonResponse
    {
        return ApiResponse::success(['usage' => $this->inventory->usage($medicine, $request->validated('by') ?? 'day')]);
    }

    public function setLevels(SaveLevelsRequest $request, string $medicine): JsonResponse
    {
        $this->inventory->setLevels($medicine, $request->level('minimum_stock'), $request->level('reorder_level'));

        return ApiResponse::success(['medicine' => $this->resource($medicine)], 'Stock levels saved');
    }

    private function resource(string $medicineId): StockOverviewResource
    {
        return new StockOverviewResource($this->inventory->details($medicineId));
    }
}
