<?php

namespace Tests\Feature\GpRequests;

use App\Domains\GpRequests\Models\GpRequest;
use App\Domains\GpRequests\Models\GpRequestEvent;
use App\Domains\Medicines\Models\Medicine;
use Illuminate\Support\Arr;

class DecisionTest extends GpRequestsTestCase
{
    private GpRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        $folicAcid = Medicine::factory()->create(['name' => 'Folic acid', 'strength' => '5 mg']);
        $this->request = $this->sentRequest(['items' => [$this->item($this->medicine), $this->item($folicAcid)]]);
    }

    /** GP-35, GP-36, GP-39 */
    public function test_the_medicines_decide_the_status(): void
    {
        $this->decide($this->request, ['Folic acid' => 'Medication review needed'])
            ->assertOk()
            ->assertJsonPath('message', 'Decision saved for GPR-0001: partly approved')
            ->assertJsonPath('data.gp_request.status', 'partly_approved');
        $this->browser->get(self::URL."/{$this->request->id}")
            ->assertJsonPath('data.gp_request.items.1.rejection_reason', 'Medication review needed')
            ->assertJsonPath('data.gp_request.decided_by', $this->user->full_name)
            ->assertJsonPath('data.gp_request.reply_channel', 'nhsmail');

        $this->decide($this->request)->assertJsonPath('data.gp_request.status', 'approved');
        $this->assertNull($this->request->refresh()->items[1]->rejection_reason);
        $this->decide($this->request, ['Omeprazole' => 'x', 'Folic acid' => 'y'])->assertJsonPath('data.gp_request.status', 'rejected');
    }

    /** GP-35, GP-38: nothing is saved when one part is wrong. */
    public function test_an_incomplete_decision_is_refused(): void
    {
        [$first, $second] = $this->request->items->modelKeys();
        $foreign = $this->sentRequest()->items->sole()->id;
        $approved = fn (string $id) => ['id' => $id, 'decision' => 'approved'];
        $valid = [
            'version' => $this->request->version, 'reply_date' => '2026-12-22', 'reply_channel' => 'phone',
            'items' => [$approved($first), $approved($second)],
        ];
        $wrong = [
            'items' => [
                [], [$approved($first)], [$approved($first), $approved($first)], [$approved($first), $approved($second), $approved($foreign)],
                [$approved($first), $approved($foreign)],
            ],
            'items.1.decision' => [[$approved($first), ['id' => $second, 'decision' => 'waiting']], [$approved($first), ['id' => $second]]],
            'items.1.reason' => [[$approved($first), ['id' => $second, 'decision' => 'rejected']], [$approved($first), ['id' => $second, 'decision' => 'rejected', 'reason' => ' ']]],
            'reply_date' => ['2026-12-21', '2026-12-23', 'x', null],
            'reply_channel' => ['fax', null],
        ];

        foreach ($wrong as $field => $values) {
            foreach ($values as $value) {
                $response = $this->browser->put(self::URL."/{$this->request->id}/decision", [...$valid, explode('.', $field)[0] => $value]);
                $response->assertUnprocessable();
                $this->assertArrayHasKey($field, $response->json('errors'), $field.json_encode($value));
            }
        }

        $this->assertSame('sent', $this->request->refresh()->status->value);
        $this->assertSame(['waiting', 'waiting'], $this->request->items->map(fn ($item) => $item->decision->value)->all());

        // The status is never taken from the input.
        $this->browser->put(self::URL."/{$this->request->id}/decision", [...$valid, 'status' => 'rejected'])
            ->assertJsonPath('data.gp_request.status', 'approved');
    }

    /** GP-46 */
    public function test_the_second_person_must_reload(): void
    {
        $input = [
            'version' => $this->request->version, 'reply_date' => '2026-12-22', 'reply_channel' => 'phone',
            'items' => $this->request->items->map(fn ($item) => ['id' => $item->id, 'decision' => 'approved'])->all(),
        ];
        [, $colleague] = $this->signIn('administrator');

        $colleague->put(self::URL."/{$this->request->id}/decision", $input)->assertOk();
        $this->browser->put(self::URL."/{$this->request->id}/decision", $input)->assertConflict()->assertJsonPath('code', 'VERSION_CONFLICT');
    }

    /** GP-43, GP-45 */
    public function test_a_correction_keeps_the_old_decision_and_asks_to_tell_the_patient_again(): void
    {
        $this->act($this->request, 'patient-told')->assertConflict();
        $this->decide($this->request, ['Folic acid' => 'Review needed']);
        $this->act($this->request, 'patient-told')->assertOk();
        $this->browser->get(self::URL."/{$this->request->id}")
            ->assertJsonPath('data.gp_request.patient_told_by', $this->user->full_name)
            ->assertJsonPath('data.gp_request.patient_told_at', '2026-12-22T10:00:00+00:00');
        $this->act($this->request, 'patient-told')->assertConflict()->assertJsonPath('code', 'WRONG_STATUS');

        // The same medicines: the patient knows already.
        $this->decide($this->request, ['Folic acid' => 'Another reason'])->assertOk();
        $this->assertNotNull($this->request->refresh()->patient_told_at);

        $this->decide($this->request, ['Omeprazole' => 'Stopped'])->assertOk();
        $this->assertNull($this->request->refresh()->patient_told_at);
        $details = GpRequestEvent::query()->where('event', 'decision_corrected')->latest('id')->firstOrFail()->details;
        $this->assertSame('Another reason', Arr::get($details, 'old.items.1.reason'));
        $this->assertNotNull(Arr::get($details, 'old.patient_told_at'));
        $this->assertSame('rejected', Arr::get($details, 'new.items.0.decision'));
    }

    public function test_a_request_that_was_not_sent_has_no_decision(): void
    {
        $this->decide($this->newRequest())->assertConflict()->assertJsonPath('code', 'WRONG_STATUS');
    }
}
