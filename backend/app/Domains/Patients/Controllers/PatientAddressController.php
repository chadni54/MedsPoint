<?php

namespace App\Domains\Patients\Controllers;

use App\Domains\Patients\Requests\StoreAddressRequest;
use App\Domains\Patients\Requests\UpdateAddressRequest;
use App\Domains\Patients\Resources\PatientAddressResource;
use App\Domains\Patients\Services\PatientAddressService;
use App\Shared\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatientAddressController
{
    public function __construct(private readonly PatientAddressService $addresses) {}

    public function store(StoreAddressRequest $request, string $patient): JsonResponse
    {
        $address = $this->addresses->add($patient, $request->validated(), $request->user());

        return ApiResponse::success(['address' => new PatientAddressResource($address)], 'Address added', 201);
    }

    public function update(UpdateAddressRequest $request, string $patient, string $address): JsonResponse
    {
        $saved = $this->addresses->edit($patient, $address, $request->validated(), $request->user());

        return ApiResponse::success(['address' => new PatientAddressResource($saved)], 'Address saved');
    }

    public function destroy(Request $request, string $patient, string $address): JsonResponse
    {
        $this->addresses->remove($patient, $address, $request->user());

        return ApiResponse::success(message: 'Address removed');
    }
}
