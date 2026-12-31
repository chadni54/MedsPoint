<?php

namespace App\Domains\GpRequests\Controllers;

use App\Domains\GpRequests\Models\GpRequest;
use App\Domains\GpRequests\Requests\CopyGpRequestRequest;
use App\Domains\GpRequests\Requests\MarkSentRequest;
use App\Domains\GpRequests\Requests\SaveDecisionRequest;
use App\Domains\GpRequests\Requests\SaveGpRequestRequest;
use App\Domains\GpRequests\Requests\SearchGpRequestsRequest;
use App\Domains\GpRequests\Requests\VersionRequest;
use App\Domains\GpRequests\Resources\GpRequestListResource;
use App\Domains\GpRequests\Resources\GpRequestResource;
use App\Domains\GpRequests\Resources\GpRequestSendResource;
use App\Domains\GpRequests\Services\GpDecisionService;
use App\Domains\GpRequests\Services\GpRequestSendService;
use App\Domains\GpRequests\Services\GpRequestService;
use App\Shared\Responses\ApiResponse;
use App\Shared\Support\PageMeta;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class GpRequestController
{
    public function __construct(
        private readonly GpRequestService $gpRequests,
        private readonly GpRequestSendService $sends,
        private readonly GpDecisionService $decisions,
    ) {}

    public function search(SearchGpRequestsRequest $request): JsonResponse
    {
        $filters = $request->filters();
        $page = $this->gpRequests->search($filters, $request->page());

        return ApiResponse::success([
            'gp_requests' => GpRequestListResource::collection($page->getCollection()),
            'counts' => $this->gpRequests->tabCounts($filters),
            'meta' => PageMeta::of($page),
        ]);
    }

    public function store(SaveGpRequestRequest $request): JsonResponse
    {
        $saved = $this->gpRequests->create($request->fields(), $request->allowsRepeats(), $request->user());

        return $this->created($saved);
    }

    public function show(string $gpRequest): JsonResponse
    {
        return ApiResponse::success(['gp_request' => new GpRequestResource($this->gpRequests->details($gpRequest))]);
    }

    public function update(SaveGpRequestRequest $request, string $gpRequest): JsonResponse
    {
        $saved = $this->gpRequests->edit(
            $gpRequest,
            $request->version(),
            $request->fields(),
            $request->allowsRepeats(),
            $request->user(),
        );

        return $this->saved($saved, "GP request {$saved->request_code} saved");
    }

    /** 202: the email is waiting, and the status changes when the mail server answers. */
    public function send(VersionRequest $request, string $gpRequest): JsonResponse
    {
        $saved = $this->sends->send($gpRequest, $request->version(), $request->user());

        return $this->saved($saved, "GP request {$saved->request_code} is being sent", 202);
    }

    public function markSent(MarkSentRequest $request, string $gpRequest): JsonResponse
    {
        $saved = $this->sends->markSent(
            $gpRequest,
            $request->version(),
            Arr::except($request->validated(), 'version'),
            $request->user(),
        );

        return $this->saved($saved, "GP request {$saved->request_code} marked as sent");
    }

    public function sends(string $gpRequest): JsonResponse
    {
        return ApiResponse::success(['sends' => GpRequestSendResource::collection($this->sends->history($gpRequest))]);
    }

    public function decide(SaveDecisionRequest $request, string $gpRequest): JsonResponse
    {
        $saved = $this->decisions->save(
            $gpRequest,
            $request->version(),
            Arr::except($request->validated(), 'version'),
            $request->user(),
        );

        return $this->saved($saved, "Decision saved for {$saved->request_code}: ".Str::lower($saved->status->label()));
    }

    public function patientTold(VersionRequest $request, string $gpRequest): JsonResponse
    {
        $saved = $this->gpRequests->markPatientTold($gpRequest, $request->version(), $request->user());

        return $this->saved($saved, "Patient told about {$saved->request_code}");
    }

    public function copy(CopyGpRequestRequest $request, string $gpRequest): JsonResponse
    {
        return $this->created($this->gpRequests->copy($gpRequest, $request->boolean('allow_repeats'), $request->user()));
    }

    /** @param list<GpRequest> $requests */
    private function created(array $requests): JsonResponse
    {
        $codes = Arr::join(array_column($requests, 'request_code'), ', ', ' and ');

        return ApiResponse::success(
            ['gp_requests' => array_map($this->summary(...), $requests)],
            'GP '.Str::plural('request', count($requests))." {$codes} saved as Pending",
            201,
        );
    }

    private function saved(GpRequest $request, string $message, int $status = 200): JsonResponse
    {
        return ApiResponse::success(['gp_request' => $this->summary($request)], $message, $status);
    }

    /** @return array{id: string, request_code: string, status: string, version: int} */
    private function summary(GpRequest $request): array
    {
        return [
            'id' => $request->id,
            'request_code' => $request->request_code,
            'status' => $request->status->value,
            'version' => $request->version,
        ];
    }
}
