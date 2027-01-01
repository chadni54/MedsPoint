<?php

namespace App\Domains\Medicines\Controllers;

use App\Domains\Medicines\Requests\SaveMedicineRequest;
use App\Domains\Medicines\Resources\MedicineResource;
use App\Domains\Medicines\Services\MedicineService;
use App\Shared\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

class MedicineController
{
    public function __construct(private readonly MedicineService $medicines) {}

    public function index(): JsonResponse
    {
        return ApiResponse::success(['medicines' => MedicineResource::collection($this->medicines->all())]);
    }

    public function show(string $medicine): JsonResponse
    {
        return ApiResponse::success(['medicine' => new MedicineResource($this->medicines->details($medicine))]);
    }

    public function store(SaveMedicineRequest $request): JsonResponse
    {
        $medicine = $this->medicines->add($request->validated(), $request->user());

        return ApiResponse::success(['medicine' => new MedicineResource($medicine)], 'Medicine added', 201);
    }

    public function update(SaveMedicineRequest $request, string $medicine): JsonResponse
    {
        $saved = $this->medicines->edit($medicine, $request->validated(), $request->user());

        return ApiResponse::success(['medicine' => new MedicineResource($saved)], 'Medicine saved');
    }
}
