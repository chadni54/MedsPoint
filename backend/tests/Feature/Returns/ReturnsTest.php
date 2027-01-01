<?php

namespace Tests\Feature\Returns;

use App\Domains\Returns\Models\DeliveryReturn;
use App\Domains\Returns\Services\ReturnService;
use App\Shared\Exceptions\ApiException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\Feature\FailedDeliveries\FailuresTestCase;

class ReturnsTest extends FailuresTestCase
{
    /** @param array<string, mixed> $filters */
    private function ids(array $filters = []): array
    {
        return array_column($this->browser->post(self::RETURNS.'/search', $filters)->assertOk()->json('data.returns'), 'id');
    }

    public function test_staff_start_a_return(): void
    {
        $failure = $this->failedDelivery();

        $this->startingReturn($failure)->assertOk()->assertJsonPath('message', $failure->delivery->package->package_code.' is returning to the pharmacy');

        $return = DeliveryReturn::query()->sole();
        $this->assertSame('failed', $failure->delivery()->sole()->status->value);
        $this->assertSame($this->user->id, $return->started_by);
        $this->browser->post(self::RETURNS.'/search')
            ->assertJsonPath('data.counts', ['all' => 1, 'waiting' => 1, 'returned' => 0])
            ->assertJsonPath('data.returns.0.status', 'waiting')
            ->assertJsonPath('data.returns.0.brought_back_at', null)
            ->assertJsonPath('data.returns.0.rider_comment', null)
            ->assertJsonPath('data.returns.0.reason', 'no_one_home');

        $this->startingReturn($failure)->assertConflict();
        $this->browser->post(self::FAILURES."/{$failure->id}/return", ['version' => 1])->assertConflict()->assertJsonPath('code', 'VERSION_CONFLICT');
        $this->assertDatabaseCount('delivery_returns', 1);
    }

    public function test_staff_confirm_a_return_once(): void
    {
        $return = $this->startedReturn();
        $stock = DB::table('stock_batches')->pluck('quantity', 'id');
        $this->travel(10)->minutes();

        // The server sets the person and the time, and does not invent when the rider came.
        $this->confirming($return, ['comment' => ' Not  <b>opened</b> ', 'confirmed_by' => $this->sam->id, 'confirmed_at' => '2020-01-01', 'brought_back_at' => '2020-01-01'])
            ->assertOk()
            ->assertJsonPath('message', $return->failure->delivery->package->package_code.' is back at the pharmacy')
            ->assertJsonPath('data.return.status', 'returned')
            ->assertJsonPath('data.return.confirmed_by', $this->user->full_name)
            ->assertJsonPath('data.return.confirmed_at', '2026-12-22T11:25:00+00:00')
            ->assertJsonPath('data.return.brought_back_at', null)
            ->assertJsonPath('data.return.staff_comment', 'Not <b>opened</b>')
            ->assertJsonPath('data.return.delivery.status', 'returned');

        $this->assertSame('failed', $return->failure->delivery->order->status->value);
        $this->assertEquals($stock, DB::table('stock_batches')->pluck('quantity', 'id'));

        [, $other] = $this->signIn('administrator');
        $this->confirming($return, browser: $other)->assertConflict()->assertJsonPath('code', 'WRONG_STATUS')
            ->assertJsonPath('message', "This return is already confirmed by {$this->user->full_name}.");
        $this->assertSame(1, $return->failure->delivery->events()->where('event', 'returned')->count());
    }

    public function test_nothing_is_saved_without_the_tick(): void
    {
        $return = $this->startedReturn();

        foreach ([null, false, '0', ['x']] as $value) {
            $this->confirming($return, ['is_checked' => $value])->assertUnprocessable()->assertJsonPath('errors.is_checked.0', 'Tick the box to confirm.');
        }
        $this->confirming($return, ['comment' => '999 000 0018'])->assertJsonPath('errors.comment.0', 'Remove the NHS number.');
        $this->confirming($return, ['comment' => str_repeat('a', 251)])->assertUnprocessable();

        $this->assertNull($return->refresh()->confirmed_at);
        $this->browser->post(self::RETURNS.'/11111111-1111-4111-8111-111111111111/confirm', ['is_checked' => true])->assertNotFound();
        $this->browser->get(self::RETURNS.'/1')->assertNotFound();
    }

    public function test_only_the_rider_of_the_attempt_brings_it_back(): void
    {
        $return = $this->startedReturn();
        $service = app(ReturnService::class);

        try {
            $service->broughtBack($return->id, null, $this->newRider());
            $this->fail('Another rider could record it.');
        } catch (ModelNotFoundException) {
            $this->assertNull($return->refresh()->brought_back_at);
        }

        $service->broughtBack($return->id, 'Package not opened', $this->sam);
        $this->browser->get(self::RETURNS."/{$return->id}")
            ->assertJsonPath('data.return.status', 'waiting')
            ->assertJsonPath('data.return.rider_comment', 'Package not opened')
            ->assertJsonPath('data.return.brought_back_at', '2026-12-22T11:15:00+00:00');

        $this->confirming($return)->assertOk();
        $this->expectException(ApiException::class);
        $service->broughtBack($return->id, null, $this->sam);
    }

    public function test_a_package_can_come_back_twice(): void
    {
        $first = $this->startedReturn();
        $this->confirming($first)->assertOk();
        $this->rescheduling($first->failure, $this->newRider())->assertOk();
        $delivery = $this->pickUp($first->failure->delivery()->firstOrFail());
        $this->recording($delivery)->assertCreated();
        $second = $this->startedReturn($delivery->failures()->get()->last());

        $this->assertSame([$second->id, $first->id], $this->ids());
        $this->assertSame([$first->id], $this->ids(['tab' => 'returned']));
        $this->assertSame([$second->id], $this->ids(['tab' => 'waiting']));
        $this->assertSame([$second->id], $this->ids(['search' => 'LEILA']));
        $this->assertSame([$first->id], $this->ids(['rider_id' => $this->sam->id]));
        $this->assertCount(2, $this->ids(['search' => $delivery->package->package_code]));
        $this->assertCount(2, $this->ids(['search' => 'example']));
        $this->assertSame([], $this->ids(['search' => '%']));
        foreach ([['search' => str_repeat('a', 121)], ['tab' => 'failed'], ['days' => 1], ['rider_id' => ['x']]] as $wrong) {
            $this->browser->post(self::RETURNS.'/search', $wrong)->assertUnprocessable();
        }
    }

    public function test_the_longest_wait_is_first_and_never_hidden(): void
    {
        $new = $this->startedReturn();
        $old = $this->startedReturn();
        $done = $this->startedReturn();
        $this->confirming($done)->assertOk();
        DB::table('delivery_returns')->where('id', $old->id)->update(['started_at' => '2026-11-12 10:00:00']);

        $this->assertSame([$old->id, $new->id, $done->id], $this->ids());

        DB::table('delivery_returns')->where('id', $done->id)->update(['confirmed_at' => '2026-11-12 10:00:00']);
        $this->assertSame([$old->id, $new->id], $this->ids());
        $this->assertCount(3, $this->ids(['days' => null]));
    }

    public function test_the_answers_have_no_private_details_and_few_queries(): void
    {
        $return = $this->startedReturn();
        $one = $this->queriesOf(fn () => $this->ids());
        $this->startedReturn();
        $this->startedReturn();
        $this->assertSame($one, $this->queriesOf(fn () => $this->ids()));

        $hidden = ['1 Test Street', 'M1 1AE', $this->patient->mobile];
        $this->assertHasNoPrivateDetails($this->browser->post(self::RETURNS.'/search'), ...$hidden);
        $this->assertHasNoPrivateDetails($this->browser->get(self::RETURNS."/{$return->id}"), ...$hidden);
        $this->assertHasNoPrivateDetails($this->confirming($return), ...$hidden);
    }

    public function test_who_can_use_it(): void
    {
        $id = $this->startedReturn()->id;

        $this->assertRoutesAreProtected('Returns', [
            'deliveries.view' => [['post', self::RETURNS.'/search'], ['get', self::RETURNS."/{$id}"]],
            'deliveries.edit' => [['post', self::RETURNS."/{$id}/confirm"]],
        ]);
    }

    public function test_a_return_cannot_be_deleted(): void
    {
        $this->expectException(LogicException::class);
        $this->startedReturn()->delete();
    }
}
