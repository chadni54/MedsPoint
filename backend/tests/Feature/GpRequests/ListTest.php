<?php

namespace Tests\Feature\GpRequests;

use App\Domains\GpRequests\Models\GpRequest;
use App\Domains\Medicines\Models\Medicine;
use App\Domains\Patients\Models\GpSurgery;

class ListTest extends GpRequestsTestCase
{
    /** GP-01, GP-02 */
    public function test_counts_every_tab(): void
    {
        $this->newRequest();
        $this->sentRequest();
        $this->decide($this->sentRequest())->assertOk();

        $response = $this->search();
        $this->assertSame(
            ['all' => 3, 'pending' => 1, 'sent' => 1, 'email_failed' => 0, 'approved' => 1, 'partly_approved' => 0, 'rejected' => 0],
            $response->json('data.counts'),
        );
        $response->assertJsonPath('data.meta.total', 3)
            ->assertJsonPath('data.gp_requests.0.request_code', 'GPR-0003')
            ->assertJsonPath('data.gp_requests.2.patient.full_name', 'Ann Example')
            ->assertJsonPath('data.gp_requests.2.first_medicine', 'Omeprazole 20 mg')
            ->assertJsonPath('data.gp_requests.2.item_count', 1)
            ->assertJsonPath('data.gp_requests.2.gp.full_name', 'Dr. Test Example');
        $this->assertSame(['GPR-0002'], $this->codesFound(['status' => 'sent']));
    }

    /** GP-03, GP-04, GP-08 */
    public function test_searches_and_filters(): void
    {
        $otherSurgery = GpSurgery::factory()->withGp()->create();
        $naproxen = Medicine::factory()->create(['name' => 'Naproxen', 'strength' => '250 mg']);
        $bob = $this->newPatient(['full_name' => 'Bob 100% Test']);
        $this->newRequest();
        $this->newRequest([
            'patient_id' => $bob->id, 'source' => 'bewell_app', 'gp_surgery_id' => $otherSurgery->id,
            'gp_id' => $otherSurgery->gps->first()->id, 'items' => [$this->item($naproxen)],
        ]);

        foreach (['ANN  exam', 'gpr-0001', 'omeprazole 20', $this->patient->patient_code] as $text) {
            $this->assertSame(['GPR-0001'], $this->codesFound(['search' => $text]), $text);
        }
        $this->assertSame(['GPR-0002'], $this->codesFound(['search' => '0%']));
        $this->assertSame([], $this->codesFound(['search' => "' or 1=1 --"]));
        $this->assertSame(['GPR-0002'], $this->codesFound(['gp_surgery_id' => $otherSurgery->id]));
        $this->assertSame(['GPR-0002'], $this->codesFound(['gp_id' => $otherSurgery->gps->first()->id]));
        $this->assertSame(['GPR-0002'], $this->codesFound(['source' => 'bewell_app']));

        // The tabs keep their numbers when nothing is found.
        $this->search(['search' => 'Naproxen 500 mg'])->assertJsonPath('data.meta.total', 0)->assertJsonPath('data.counts.all', 2);

        foreach ([['search' => ['x']], ['status' => 'late'], ['days' => 31], ['page' => 0], ['search' => str_repeat('a', 121)]] as $wrong) {
            $this->browser->post(self::URL.'/search', $wrong)->assertUnprocessable();
        }
    }

    /** GP-04, GP-06: the period never hides a request that still waits. */
    public function test_the_date_filter_hides_only_old_decided_requests(): void
    {
        $this->newRequest();
        $this->sentRequest();
        $this->decide($this->sentRequest())->assertOk();
        GpRequest::query()->update(['requested_at' => '2026-10-01 10:00:00']);

        $this->assertSame(['GPR-0002', 'GPR-0001'], $this->codesFound());
        $this->search()->assertJsonPath('data.counts.all', 2)->assertJsonPath('data.counts.approved', 0);
        $this->assertCount(3, $this->codesFound(['days' => null]));
        $this->assertCount(3, $this->codesFound(['days' => 90]));
    }

    /** GP-05, GP-33 */
    public function test_the_sent_tab_shows_the_longest_wait_first_and_marks_nothing_as_late(): void
    {
        $this->sentRequest();
        $this->travelTo('2027-01-05 10:00:00');
        [$this->user, $this->browser] = $this->signIn('pharmacy_staff');
        $this->sentRequest();
        $this->travelTo('2027-06-22 10:00:00');
        [$this->user, $this->browser] = $this->signIn('pharmacy_staff');

        $this->search(['status' => 'sent'])
            ->assertJsonPath('data.gp_requests.*.request_code', ['GPR-0001', 'GPR-0002'])
            ->assertJsonPath('data.gp_requests.0.days_waiting', 182)
            ->assertJsonPath('data.gp_requests.0.send_method', 'nhsmail')
            ->assertJsonPath('data.gp_requests.0.sent_on', '2026-12-22')
            ->assertJsonPath('data.gp_requests.0.status', 'sent');
    }

    /** GP-07, GP-19 to GP-21 */
    public function test_flags_review_due_and_too_early_without_blocking(): void
    {
        $this->patient->forceFill(['next_gp_review' => '2026-12-22'])->save();
        $request = $this->newRequest();
        $this->search()->assertJsonPath('data.gp_requests.0.is_review_due', false)->assertJsonPath('data.gp_requests.0.is_too_early', false);

        $this->patient->forceFill(['next_gp_review' => '2026-12-15'])->save();
        $request->forceFill(['due_date' => '2027-01-17', 'send_from' => '2027-01-08'])->save();

        $this->search()->assertJsonPath('data.gp_requests.0.is_review_due', true)->assertJsonPath('data.gp_requests.0.is_too_early', true);
        $this->browser->get(self::URL."/{$request->id}")
            ->assertJsonPath('data.gp_request.review_was_due_on', '2026-12-15')
            ->assertJsonPath('data.gp_request.is_too_early', true)
            ->assertJsonPath('data.gp_request.due_date', '2027-01-17')
            ->assertJsonPath('data.gp_request.send_from', '2027-01-08');
        $this->act($request, 'send')->assertAccepted();
    }

    /** GP-34 */
    public function test_a_patient_sees_the_requests_of_linked_records_too(): void
    {
        $other = $this->newPatient();
        $this->newRequest();
        $this->newRequest(['patient_id' => $other->id]);
        $this->newRequest(['patient_id' => $this->newPatient()->id]);
        $other->forceFill(['linked_to_patient_id' => $this->patient->id])->save();

        $this->assertSame(['GPR-0002', 'GPR-0001'], $this->codesFound(['patient_id' => $this->patient->id]));
        $this->assertSame(['GPR-0002', 'GPR-0001'], $this->codesFound(['patient_id' => $other->id]));
        $this->assertSame(['GPR-0002', 'GPR-0001'], $this->codesFound(['search' => 'Ann Example']));
        $this->browser->post(self::URL.'/search', ['patient_id' => '019b7400-0000-7000-8000-000000000000'])->assertNotFound();
    }
}
