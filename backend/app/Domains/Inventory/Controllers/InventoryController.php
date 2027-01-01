<?php

namespace App\Domains\Inventory\Controllers;

use App\Domains\Inventory\Enums\MovementKind;
use App\Domains\Inventory\Requests\ForecastRequest;
use App\Domains\Inventory\Requests\ListInventoryRequest;
use App\Domains\Inventory\Requests\ListMovementsRequest;
use App\Domains\Inventory\Requests\SaveInventorySettingsRequest;
use App\Domains\Inventory\Resources\InventorySettingsResource;
use App\Domains\Inventory\Resources\StockMovementResource;
use App\Domains\Inventory\Resources\StockOverviewResource;
use App\Domains\Inventory\Services\InventoryService;
use App\Domains\Inventory\Support\InventoryFilters;
use App\Shared\Responses\ApiResponse;
use App\Shared\Support\PageMeta;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;

class InventoryController
{
    public function __construct(private readonly InventoryService $inventory) {}

    public function index(ListInventoryRequest $request): JsonResponse
    {
        return $this->list($this->inventory->search($request->filters(), $request->page()));
    }

    public function forecast(ForecastRequest $request): JsonResponse
    {
        return $this->list($this->inventory->search(new InventoryFilters, $request->page(), $request->days()));
    }

    public function alerts(): JsonResponse
    {
        return ApiResponse::success(['count' => $this->inventory->lowCount()]);
    }

    public function show(string $medicine): JsonResponse
    {
        return ApiResponse::success([
            'medicine' => new StockOverviewResource($this->inventory->details($medicine)),
            'safety_buffer_percent' => $this->bufferPercent(),
        ]);
    }

    /** The only answer here with names of patients, so its route asks for a second permission. */
    public function patientsDue(ForecastRequest $request, string $medicine): JsonResponse
    {
        $overview = $this->inventory->details($medicine, $request->days());
        $page = $this->inventory->patientsDue($overview->medicine, $request->days(), $request->page());

        return ApiResponse::success([
            'medicine' => new StockOverviewResource($overview),
            'patients' => $page->items(),
            'meta' => PageMeta::of($page),
        ]);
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

    public function settings(): JsonResponse
    {
        return ApiResponse::success(['settings' => new InventorySettingsResource($this->inventory->settings())]);
    }

    public function saveSettings(SaveInventorySettingsRequest $request): JsonResponse
    {
        $settings = $this->inventory->saveSettings((int) $request->validated('safety_buffer_percent'), $request->user());

        return ApiResponse::success(['settings' => new InventorySettingsResource($settings)], 'Forecast settings are saved');
    }

    /** @param array{page: LengthAwarePaginator, counts: array<string, int>} $found */
    private function list(array $found): JsonResponse
    {
        return ApiResponse::success([
            'medicines' => StockOverviewResource::collection($found['page']->getCollection()),
            'counts' => $found['counts'],
            'safety_buffer_percent' => $this->bufferPercent(),
            'meta' => PageMeta::of($found['page']),
        ]);
    }

    private function bufferPercent(): int
    {
        return $this->inventory->settings()->safety_buffer_percent;
    }
}
