<?php

namespace App\Domains\Medicines\Controllers;

use App\Domains\Medicines\Requests\ChangeStockRequest;
use App\Domains\Medicines\Requests\SaveMedicineRequest;
use App\Domains\Medicines\Resources\MedicineResource;
use App\Domains\Medicines\Services\MedicineService;
use App\Domains\Medicines\Services\StockService;
use App\Shared\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

class MedicineController
{
    public function __construct(
        private readonly MedicineService $medicines,
        private readonly StockService $stock,
    ) {}

    public function index(): JsonResponse
    {
        return ApiResponse::success(['medicines' => MedicineResource::collection($this->medicines->all())]);
    }

    public function store(SaveMedicineRequest $request): JsonResponse
    {
        $medicine = $this->medicines->add($request->validated());

        return ApiResponse::success(['medicine' => new MedicineResource($medicine)], 'Medicine added', 201);
    }

    public function update(SaveMedicineRequest $request, string $medicine): JsonResponse
    {
        $saved = $this->medicines->edit($medicine, $request->validated());

        return ApiResponse::success(['medicine' => new MedicineResource($saved)], 'Medicine saved');
    }

    public function changeStock(ChangeStockRequest $request, string $medicine): JsonResponse
    {
        $saved = $this->stock->change($medicine, $request->seenQuantity(), $request->newQuantity());

        return ApiResponse::success(['medicine' => new MedicineResource($saved)], 'Stock saved');
    }
}
