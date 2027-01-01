<?php

namespace App\Domains\Inventory\Controllers;

use App\Domains\Inventory\Requests\AdjustStockRequest;
use App\Domains\Inventory\Requests\CorrectBatchRequest;
use App\Domains\Inventory\Requests\ReceiveStockRequest;
use App\Domains\Inventory\Requests\RemoveStockRequest;
use App\Domains\Inventory\Resources\StockOverviewResource;
use App\Domains\Inventory\Services\InventoryService;
use App\Domains\Inventory\Services\StockService;
use App\Domains\Medicines\Models\Medicine;
use App\Shared\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

class StockController
{
    public function __construct(
        private readonly StockService $stock,
        private readonly InventoryService $inventory,
    ) {}

    public function receive(ReceiveStockRequest $request, string $medicine): JsonResponse
    {
        return $this->saved($this->stock->receive($medicine, $request->fields(), $request->user()), 'Stock added to');
    }

    public function remove(RemoveStockRequest $request, string $medicine): JsonResponse
    {
        return $this->saved($this->stock->remove($medicine, $request->fields(), $request->user()), 'Stock taken out of');
    }

    public function adjust(AdjustStockRequest $request, string $medicine): JsonResponse
    {
        return $this->saved($this->stock->adjust($medicine, $request->fields(), $request->user()), 'Stock corrected for');
    }

    public function correctBatch(CorrectBatchRequest $request, string $medicine, string $batch): JsonResponse
    {
        return $this->saved($this->stock->correctBatch($medicine, $batch, $request->fields(), $request->user()), 'Batch saved for');
    }

    private function saved(Medicine $medicine, string $message): JsonResponse
    {
        return ApiResponse::success(
            ['medicine' => new StockOverviewResource($this->inventory->details($medicine->id))],
            "{$message} {$medicine->fullLabel()}",
        );
    }
}
