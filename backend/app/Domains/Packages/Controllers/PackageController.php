<?php

namespace App\Domains\Packages\Controllers;

use App\Domains\Packages\Models\Package;
use App\Domains\Packages\Requests\ChangeBarcodeRequest;
use App\Domains\Packages\Requests\PackOrderRequest;
use App\Domains\Packages\Requests\SearchPackagesRequest;
use App\Domains\Packages\Resources\PackageListResource;
use App\Domains\Packages\Resources\PackageResource;
use App\Domains\Packages\Resources\PackFormResource;
use App\Domains\Packages\Services\PackageService;
use App\Shared\Responses\ApiResponse;
use App\Shared\Support\PageMeta;
use Illuminate\Http\JsonResponse;

class PackageController
{
    public function __construct(private readonly PackageService $packages) {}

    public function search(SearchPackagesRequest $request): JsonResponse
    {
        $filters = $request->filters();
        $page = $this->packages->search($filters, $request->page());

        return ApiResponse::success([
            'packages' => PackageListResource::collection($page->getCollection()),
            'counts' => $this->packages->tabCounts($filters),
            'meta' => PageMeta::of($page),
        ]);
    }

    /** What the form shows for this order. */
    public function form(string $order): JsonResponse
    {
        return ApiResponse::success(['form' => new PackFormResource($this->packages->form($order))]);
    }

    public function store(PackOrderRequest $request): JsonResponse
    {
        $package = $this->packages->pack(
            $request->validated('order_id'),
            $request->validated('item_ids'),
            $request->validated('barcode'),
            $request->user(),
        );

        return $this->saved($package, "Package {$package->package_code} is ready", 201);
    }

    public function show(string $package): JsonResponse
    {
        $found = $this->packages->details($package);

        return ApiResponse::success(['package' => new PackageResource($found, $this->packages->deliveryOf($found))]);
    }

    public function changeBarcode(ChangeBarcodeRequest $request, string $package): JsonResponse
    {
        $saved = $this->packages->changeBarcode($package, $request->validated('barcode'), $request->user());

        return $this->saved($saved, "Barcode of {$saved->package_code} saved");
    }

    private function saved(Package $package, string $message, int $status = 200): JsonResponse
    {
        return ApiResponse::success(['package' => $package->only(['id', 'package_code', 'order_id', 'barcode'])], $message, $status);
    }
}
