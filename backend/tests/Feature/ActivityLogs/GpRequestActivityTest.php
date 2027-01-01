<?php

namespace Tests\Feature\ActivityLogs;

use App\Domains\ActivityLogs\Models\ActivityLog;
use Tests\Feature\GpRequests\GpRequestsTestCase;
use Tests\Support\ReadsActivityLog;

class GpRequestActivityTest extends GpRequestsTestCase
{
    use ReadsActivityLog;

    public function test_gp_requests_without_the_decision(): void
    {
        $request = null;
        $entry = $this->logOf(function () use (&$request): void {
            $request = $this->newRequest();
        })->sole();
        $code = $request->request_code;
        $this->assertSame(['gp_requests.created', $code, 'gp_request', $request->id], [$entry->action->value, $entry->record_label, $entry->record_type, $entry->record_id]);

        $entry = $this->assertLogs('gp_requests.sent', $code, function () use ($request): void {
            $this->act($request, 'send')->assertAccepted();
            $this->runJob();
        });
        $this->assertSame([$this->user->id, ['Sending method' => '- > Nhsmail']], [$entry->user_id, $this->changesOf($entry)]);

        $entry = $this->assertLogs('gp_requests.decision_saved', $code, fn () => $this->decide($request, ['Omeprazole' => 'Kidney disease'])->assertOk());
        $this->assertNull($entry->changes);

        foreach (['Kidney', 'Omeprazole', 'Ann Example', '9990000018'] as $private) {
            $this->assertStringNotContainsString($private, ActivityLog::query()->get()->toJson());
        }
    }
}
