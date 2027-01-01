<?php

namespace Tests\Feature\FailedDeliveries;

use App\Domains\FailedDeliveries\Enums\FailureStatus;
use App\Domains\FailedDeliveries\Models\DeliveryFailure;
use Illuminate\Support\Facades\DB;

class FailureListTest extends FailuresTestCase
{
    /** @param array<string, mixed> $filters */
    private function ids(array $filters = []): array
    {
        return array_column($this->browser->post(self::FAILURES.'/search', $filters)->assertOk()->json('data.failures'), 'id');
    }

    public function test_the_tabs_add_up_and_agree_with_the_page(): void
    {
        $review = $this->failedDelivery();
        $rescheduled = $this->failedDelivery();
        $this->rescheduling($rescheduled, $this->sam)->assertOk();
        $returning = $this->failedDelivery();
        $this->startedReturn($returning);
        $returned = $this->failedDelivery();
        $this->confirming($this->startedReturn($returned))->assertOk();
        $both = $this->failedDelivery();
        $this->confirming($this->startedReturn($both))->assertOk();
        $this->rescheduling($both, $this->sam)->assertOk();

        $this->browser->post(self::FAILURES.'/search', ['search' => 'nobody', 'tab' => 'returning'])
            ->assertJsonPath('data.counts', ['all' => 4, 'needs_review' => 1, 'rescheduled' => 2, 'returning' => 1])
            ->assertJsonCount(0, 'data.failures');
        $this->assertSame([$review->id], $this->ids(['tab' => 'needs_review']));
        $this->assertSame([$returning->id], $this->ids(['tab' => 'returning']));
        $this->assertEqualsCanonicalizing([$rescheduled->id, $both->id], $this->ids(['tab' => 'rescheduled']));
        $this->assertSame($review->id, $this->ids()[0]);

        $inSql = DeliveryFailure::query()
            ->leftJoin('delivery_returns', 'delivery_returns.delivery_failure_id', '=', 'delivery_failures.id')
            ->selectRaw('delivery_failures.*, '.FailureStatus::SQL.' as badge')->get();
        $this->assertCount(5, $inSql);
        foreach ($inSql as $failure) {
            $this->assertSame($failure->badge, FailureStatus::of($failure)->value);
        }
        $this->browser->get(self::FAILURES."/{$returned->id}")->assertJsonPath('data.failure.status', 'returned');
        $this->browser->post(self::FAILURES.'/search', ['tab' => 'returned'])->assertUnprocessable();
    }

    public function test_search_and_filters(): void
    {
        $leila = $this->newRider();
        $first = $this->failedDelivery($leila, ['reason' => 'address_not_found']);
        $second = $this->failedDelivery();

        foreach (['DR-1001', 'leila'] as $text) {
            $this->assertSame([$first->id], $this->ids(['search' => $text]));
        }
        $this->assertCount(2, $this->ids(['search' => ' ann  example ']));
        $this->assertSame([$first->id], $this->ids(['reason' => 'address_not_found']));
        $this->assertSame([$second->id], $this->ids(['rider_id' => $this->sam->id]));
        $this->assertSame([], $this->ids(['rider_id' => $this->user->id]));
        foreach (['%', '_'] as $text) {
            $this->assertSame([], $this->ids(['search' => $text]));
        }
        foreach ([['search' => str_repeat('a', 121)], ['search' => ['x']], ['reason' => 'lost'], ['days' => 31], ['rider_id' => 'x'], ['tab' => ['x']]] as $wrong) {
            $this->browser->post(self::FAILURES.'/search', $wrong)->assertUnprocessable();
        }
    }

    public function test_the_date_never_hides_work(): void
    {
        $review = $this->failedDelivery();
        $returning = $this->failedDelivery();
        $this->startedReturn($returning);
        $done = $this->failedDelivery();
        $this->rescheduling($done, $this->sam)->assertOk();
        DB::table('delivery_failures')->update(['attempted_at' => '2026-11-12 10:00:00']);

        $this->assertEqualsCanonicalizing([$review->id, $returning->id], $this->ids());
        $this->assertCount(3, $this->ids(['days' => 90]));
        $this->assertCount(3, $this->ids(['days' => null]));
    }

    public function test_more_rows_need_no_more_queries(): void
    {
        $this->failedDelivery();
        $one = $this->queriesOf(fn () => $this->ids());
        $this->failedDelivery($this->newRider());
        $this->failedDelivery();

        $this->assertSame($one, $this->queriesOf(fn () => $this->ids()));
    }

    public function test_the_answers_have_no_private_details(): void
    {
        $failure = $this->failedDelivery();

        $this->assertHasNoPrivateDetails($this->browser->post(self::FAILURES.'/search'), $this->patient->mobile, '1 Test Street');
        $this->assertHasNoPrivateDetails($this->browser->get(self::FAILURES."/{$failure->id}")->assertJsonPath('data.failure.mobile', $this->patient->mobile));
    }

    public function test_who_can_use_it(): void
    {
        $id = $this->failedDelivery()->id;

        $this->assertRoutesAreProtected('FailedDeliveries', [
            'deliveries.view' => [['post', self::FAILURES.'/search'], ['get', self::FAILURES."/{$id}"]],
            'deliveries.edit' => [['get', self::FAILURES.'/form'], ['post', self::FAILURES], ['post', self::FAILURES."/{$id}/return"]],
            'deliveries.assign' => [['post', self::FAILURES."/{$id}/reschedule"]],
        ]);
    }
}
