<?php

namespace Tests\Feature\Reminders;

use App\Domains\Orders\Models\Order;
use App\Domains\Patients\Models\PatientChange;
use App\Domains\Reminders\Enums\CloseReason;
use App\Domains\Reminders\Enums\ReminderStatus;
use App\Domains\Reminders\Jobs\PlanCurrentSupplies;
use App\Domains\Reminders\Models\Reminder;
use App\Domains\Reminders\Services\CurrentSupplies;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use LogicException;

/** REM-01 to REM-16, REM-25, REM-47 to REM-49. */
class PlanTest extends RemindersTestCase
{
    public function test_a_repeat_order_plans_its_messages(): void
    {
        $reminder = $this->reminder();

        $this->assertSame('2027-01-30', $reminder->medicine_end_date);
        $this->assertSame(ReminderStatus::Scheduled, $reminder->status);
        $this->assertSame(['2027-01-21 09:00 planned', '2027-01-26 09:00 planned'], $this->plan($reminder));
        $this->browser->get(self::URL."/{$reminder->order_id}")->assertOk()
            ->assertJsonPath('data.order.reminders.0.next_reminder_on', '2027-01-21');
        $this->browser->post('/api/v1/patients/search')->assertJsonPath('data.patients.0.next_reminder_on', '2027-01-21');
    }

    public function test_one_off_erd_and_unticked_orders_get_none(): void
    {
        $this->setUpReminders()->assertOk();

        $this->supply(30, ['set_reminder' => false]);
        $this->supply(30, ['source' => 'erd_batch', 'prescription_type' => 'erd']);
        $this->newOrder();
        $this->supply(1);
        $this->browser->post(self::URL, $this->form(['set_reminder' => true]))->assertJsonValidationErrorFor('prescription_type');

        $this->assertSame(0, Reminder::query()->count());
    }

    public function test_medicines_that_end_in_other_weeks_get_their_own_reminder(): void
    {
        $this->setUpReminders()->assertOk();
        $third = $this->medicine('Third', '1 mg');
        $this->supply(30, ['items' => [
            $this->item($this->amlodipine, 15, ['days_of_supply' => 15, 'start_date' => '2027-01-01']),
            $this->item($this->ramipril, 21, ['days_of_supply' => 21, 'start_date' => '2027-01-01']),
            $this->item($third, 22, ['days_of_supply' => 22, 'start_date' => '2027-01-01']),
        ]]);

        [$first, $second] = Reminder::query()->orderBy('medicine_end_date')->get()->all();
        $this->assertSame(2, $first->medicines()->count());
        $this->assertSame('2027-01-06 09:00 planned', $this->plan($first)[0]);
        $this->assertSame('2027-01-13 09:00 planned', $this->plan($second)[0]);
    }

    public function test_nothing_is_planned_until_the_settings_are_complete(): void
    {
        $order = $this->supply();
        $ended = $this->supply(5, ['patient_id' => $this->newPatient()->id], '2026-12-01');
        $soon = $this->supply(20, ['patient_id' => $this->newPatient(['email' => 'b@example.com'])->id], '2026-12-16');
        $this->assertSame(0, Reminder::query()->count());
        $this->browser->post(self::REMINDERS.'/search')->assertJsonPath('data.is_setup_complete', false);
        $this->browser->get(self::SETTINGS)->assertOk()
            ->assertJsonPath('data.settings.times', [['days_before' => 10, 'send_time' => null]])
            ->assertJsonPath('data.settings.staff_call_days', null);

        // Staff first hear how many patients it is about.
        $this->setUpReminders()->assertConflict()->assertJsonPath('code', 'CONFIRM_CURRENT_SUPPLIES')
            ->assertJsonPath('errors', ['patients' => 2, 'patients_emailed_next' => 1]);
        $this->assertDatabaseCount('reminder_setting_changes', 0);

        $this->setUpReminders(changes: ['confirm_current_supplies' => true])->assertOk()->assertJsonPath('data.settings.is_complete', true);
        Queue::assertPushed(PlanCurrentSupplies::class, 1);
        app(CurrentSupplies::class)->plan();
        app(CurrentSupplies::class)->plan();

        $this->assertEqualsCanonicalizing([$order->id, $soon->id], Reminder::query()->pluck('order_id')->all());
        $this->assertNotContains($ended->id, Reminder::query()->pluck('order_id')->all());

        $this->setUpReminders([7 => '10:00'])->assertOk();
        Queue::assertPushed(PlanCurrentSupplies::class, 1);
    }

    public function test_new_settings_are_for_new_reminders_only(): void
    {
        $reminder = $this->reminder();
        $this->setUpReminders([10 => '09:00', 5 => '09:00', 2 => '14:00'], ['staff_call_days' => 9])->assertOk();

        $this->assertCount(2, $this->plan($reminder));
        $this->assertSame(2, $reminder->refresh()->staff_call_days);

        $other = $this->supply(30, ['patient_id' => $this->newPatient()->id]);
        $this->assertCount(3, $this->plan($other->reminders()->sole()));

        $change = json_decode(DB::table('reminder_setting_changes')->latest('id')->value('details'), true);
        $this->assertSame([2, 9], [$change['old']['staff_call_days'], $change['new']['staff_call_days']]);
    }

    public function test_wrong_settings_are_refused(): void
    {
        foreach ([
            [['times' => []], 'times'],
            [['times' => $this->times([10 => null])], 'times.0.send_time'],
            [['times' => $this->times([10 => '03:00'])], 'times.0.send_time'],
            [['times' => $this->times([0 => '09:00'])], 'times.0.days_before'],
            [['times' => [...$this->times([5 => '09:00']), ...$this->times([5 => '10:00'])]], 'times.1.days_before'],
            [['staff_call_days' => 0], 'staff_call_days'],
            [['count_from' => 'delivery'], 'count_from'],
            [['show_website' => false, 'show_bewell' => false, 'show_gp' => false, 'show_staff' => false], 'show_website'],
        ] as [$changes, $field]) {
            $this->setUpReminders(changes: $changes)->assertUnprocessable()->assertJsonValidationErrorFor($field);
        }

        $this->assertDatabaseHas('reminder_settings', ['id' => 1, 'staff_call_days' => null]);
    }

    public function test_editing_the_order_moves_its_reminder_and_keeps_the_messages_of_staff(): void
    {
        $reminder = $this->reminder();
        $this->browser->patch(self::REMINDERS."/{$reminder->id}", ['version' => 1, 'staff_call_days' => 3, 'times' => $this->times([7 => '11:00'])])->assertOk();
        $this->assertSame(['2027-01-21 09:00 stopped', '2027-01-24 11:00 planned', '2027-01-26 09:00 stopped'], $this->plan($reminder));

        $order = Order::query()->sole();
        $form = ['rxweb_order_ref' => $order->rxweb_order_ref];
        $edit = fn (array $changes) => $this->browser->patch(self::URL."/{$order->id}", $this->repeatForm([
            ...$form, 'version' => $order->refresh()->version, 'items' => [$this->item($this->amlodipine, 30, ['start_date' => '2027-01-03'])], ...$changes,
        ]))->assertOk();

        $edit([]);
        $this->assertSame('2027-02-01', $reminder->refresh()->medicine_end_date);
        $this->assertContains('2027-01-26 11:00 planned', $this->plan($reminder));
        $version = $reminder->version;

        $edit(['note' => 'Another note']);
        $this->assertSame($version, $reminder->refresh()->version);

        $edit(['set_reminder' => false]);
        $this->assertSame(CloseReason::Removed, $reminder->refresh()->close_reason);

        $edit([]);
        $this->assertSame(2, Reminder::query()->count());
        $this->assertSame(ReminderStatus::Scheduled, $order->reminders()->get()->last()->status);
    }

    public function test_a_removed_medicine_leaves_and_another_week_gets_its_own_reminder(): void
    {
        $this->setUpReminders()->assertOk();
        $order = $this->supply();
        $this->browser->patch(self::URL."/{$order->id}", $this->repeatForm([
            'rxweb_order_ref' => $order->rxweb_order_ref, 'version' => 1, 'items' => [
                $this->item($this->amlodipine, 30, ['start_date' => '2027-01-01']),
                $this->item($this->ramipril, 30, ['start_date' => '2027-01-20']),
            ],
        ]))->assertOk();
        $this->assertSame(2, $order->reminders()->count());

        $this->browser->patch(self::URL."/{$order->id}", $this->repeatForm([
            'rxweb_order_ref' => $order->rxweb_order_ref, 'version' => 2, 'items' => [$this->item($this->ramipril, 30, ['start_date' => '2027-01-20'])],
        ]))->assertOk();
        $this->assertSame(['closed', 'scheduled'], $order->reminders()->get()->map(fn ($r) => $r->status->value)->all());
    }

    public function test_an_inactive_patient_has_no_open_reminders(): void
    {
        $reminder = $this->reminder();
        $this->browser->post("/api/v1/patients/{$this->patient->id}/deactivate")->assertOk();

        $this->assertSame(CloseReason::PatientInactive, $reminder->refresh()->close_reason);
        $this->assertSame(['2027-01-21 09:00 stopped', '2027-01-26 09:00 stopped'], $this->plan($reminder));

        $this->browser->post("/api/v1/patients/{$this->patient->id}/activate")->assertOk();
        $this->assertSame(ReminderStatus::Closed, $reminder->refresh()->status);
    }

    public function test_the_patient_record_says_whether_reminders_are_wanted(): void
    {
        $url = "/api/v1/patients/{$this->patient->id}";
        $this->browser->get($url)->assertJsonPath('data.patient.reminders_allowed', true);
        $this->browser->patch($url, ['version' => 1, 'reminders_allowed' => false])->assertOk();
        $this->browser->get($url)->assertJsonPath('data.patient.reminders_allowed', false);
        $this->browser->patch($url, ['version' => 2, 'reminders_allowed' => 'x'])->assertJsonValidationErrorFor('reminders_allowed');
        $this->assertStringContainsString('reminders_allowed', PatientChange::query()->get()->toJson());
    }

    public function test_nothing_is_ever_deleted(): void
    {
        $this->expectException(LogicException::class);
        $this->reminder()->delete();
    }
}
