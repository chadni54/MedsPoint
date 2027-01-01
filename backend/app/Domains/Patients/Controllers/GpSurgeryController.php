<?php

namespace App\Domains\Patients\Controllers;

use App\Domains\Patients\Requests\SaveGpRequest;
use App\Domains\Patients\Requests\SaveGpSurgeryRequest;
use App\Domains\Patients\Resources\GpResource;
use App\Domains\Patients\Resources\GpSurgeryResource;
use App\Domains\Patients\Services\GpSurgeryService;
use App\Shared\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

class GpSurgeryController
{
    public function __construct(private readonly GpSurgeryService $surgeries) {}

    public function index(): JsonResponse
    {
        return ApiResponse::success(['gp_surgeries' => GpSurgeryResource::collection($this->surgeries->all())]);
    }

    public function store(SaveGpSurgeryRequest $request): JsonResponse
    {
        $surgery = $this->surgeries->add($request->fields(), $request->validated('gp_name'), $request->user());

        return ApiResponse::success(['gp_surgery' => new GpSurgeryResource($surgery)], 'GP surgery added', 201);
    }

    public function update(SaveGpSurgeryRequest $request, string $surgery): JsonResponse
    {
        $saved = $this->surgeries->edit($surgery, (int) $request->validated('version'), $request->fields(), $request->user());

        return ApiResponse::success(['gp_surgery' => new GpSurgeryResource($saved)], 'GP surgery saved');
    }

    public function storeGp(SaveGpRequest $request, string $surgery): JsonResponse
    {
        $gp = $this->surgeries->addGp($surgery, $request->validated(), $request->user());

        return ApiResponse::success(['gp' => new GpResource($gp)], 'GP added', 201);
    }

    public function updateGp(SaveGpRequest $request, string $gp): JsonResponse
    {
        $saved = $this->surgeries->editGp($gp, $request->validated(), $request->user());

        return ApiResponse::success(['gp' => new GpResource($saved)], 'GP saved');
    }
}
