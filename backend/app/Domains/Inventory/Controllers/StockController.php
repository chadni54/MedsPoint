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
use Closure;
use Illuminate\Http\JsonResponse;

class StockController
{
    public function __construct(
        private readonly StockService $stock,
        private readonly InventoryService $inventory,
    ) {}

    public function receive(ReceiveStockRequest $request, string $medicine): JsonResponse
    {
        return $this->saved($medicine, fn () => $this->stock->receive($medicine, $request->fields(), $request->user()));
    }

    public function remove(RemoveStockRequest $request, string $medicine): JsonResponse
    {
        return $this->saved($medicine, fn () => $this->stock->remove($medicine, $request->fields(), $request->user()));
    }

    public function adjust(AdjustStockRequest $request, string $medicine): JsonResponse
    {
        return $this->saved($medicine, fn () => $this->stock->adjust($medicine, $request->fields(), $request->user()));
    }

    public function correctBatch(CorrectBatchRequest $request, string $medicine, string $batch): JsonResponse
    {
        return $this->saved($medicine, fn () => $this->stock->correctBatch($medicine, $batch, $request->fields(), $request->user()), 'Batch saved');
    }

    /** @param Closure(): Medicine $save */
    private function saved(string $medicineId, Closure $save, string $message = 'Stock updated'): JsonResponse
    {
        $wasLow = $this->inventory->details($medicineId)->isLow();
        $save();
        $overview = $this->inventory->details($medicineId);

        return ApiResponse::success([
            'medicine' => new StockOverviewResource($overview),
            // INV-54
            'is_no_longer_low' => $wasLow && ! $overview->isLow(),
        ], $message);
    }
}
