<?php

namespace Tests\Feature\Reminders;

use App\Domains\Reminders\Models\Reminder;
use App\Domains\Reminders\Models\ReminderEvent;

/** REM-06 to REM-11, REM-46, REM-47. */
class AddAndChangeTest extends RemindersTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpReminders()->assertOk();
    }

    public function test_the_form_starts_with_the_newest_supply_of_each_medicine(): void
    {
        $this->supply(10, ['set_reminder' => false]);
        $this->supply(30, ['set_reminder' => false]);
        $this->supply(20, ['set_reminder' => false, 'items' => [$this->item($this->ramipril, 20, ['days_of_supply' => 20])]]);

        $this->browser->get(self::REMINDERS."/form/{$this->patient->id}")->assertOk()
            ->assertJsonPath('data.staff_call_days', 2)
            ->assertJsonPath('data.medicines.*.label', ['Ramipril 5 mg', 'Amlodipine 5 mg'])
            ->assertJsonPath('data.medicines.1.end_date', '2027-01-30');
    }

    public function test_preview_shows_dates_and_message_without_saving(): void
    {
        $this->supply(30, ['set_reminder' => false]);
        $this->browser->post(self::REMINDERS.'/preview', $this->addForm())->assertOk()
            ->assertJsonPath('data.reminders.0.medicine_end_date', '2027-01-30')
            ->assertJsonPath('data.reminders.0.times.*.send_date', ['2027-01-21', '2027-01-26'])
            ->assertJsonPath('data.message.to', 'ann@example.com')
            ->assertJsonPath('data.message.text', fn (string $text) => str_starts_with($text, 'Hello Ann,') && ! str_contains($text, 'Amlodipine'));

        // The order form has no patient or messages of its own. The short supply rule applies.
        $this->browser->post(self::REMINDERS.'/preview', ['medicines' => [['start_date' => '2027-01-01', 'days_of_supply' => 10]]])->assertOk()
            ->assertJsonPath('data.reminders.0.times.*.send_date', ['2027-01-06'])
            ->assertJsonPath('data.message', null);
        $this->browser->post(self::REMINDERS.'/preview', ['times' => $this->times([35 => '09:00']), 'medicines' => [['start_date' => '2027-01-01', 'days_of_supply' => 30]]])
            ->assertJsonPath('data.unused_times', [0]);

        $this->assertSame(0, Reminder::query()->count());
    }

    public function test_adding_a_reminder_by_hand(): void
    {
        $this->supply(30, ['set_reminder' => false]);
        $this->browser->post(self::REMINDERS, $this->addForm())->assertCreated()
            ->assertJsonPath('message', 'Reminder added for Ann Example')
            ->assertJsonPath('data.reminders.0.next_reminder', ['send_date' => '2027-01-21', 'send_time' => '09:00']);

        // REM-10
        $this->browser->post(self::REMINDERS, $this->addForm())->assertConflict()->assertJsonPath('code', 'SAME_REMINDER_EXISTS');

        $this->actOn(Reminder::query()->sole(), 'close')->assertOk();
        $this->browser->post(self::REMINDERS, $this->addForm())->assertCreated();
    }

    public function test_every_field_error_shows_at_once(): void
    {
        $this->supply(30, ['set_reminder' => false, 'items' => [$this->item($this->amlodipine), $this->item($this->ramipril)]]);
        $response = $this->browser->post(self::REMINDERS, $this->addForm(['times' => $this->times([35 => '09:00', 5 => '']), 'medicines' => [
            ['medicine_id' => $this->amlodipine->id, 'start_date' => '2027-01-01', 'days_of_supply' => 0],
            ['medicine_id' => $this->ramipril->id, 'start_date' => '2027-01-01', 'days_of_supply' => 30],
        ]]))->assertUnprocessable();

        $errors = $response->json('errors');
        $this->assertSame('Amlodipine 5 mg: enter the days of supply, 1 or more', $errors['medicines.0.days_of_supply'][0]);
        $this->assertSame('Enter a number smaller than the days of supply', $errors['times.0.days_before'][0]);
        $this->assertSame('Enter the time to send the reminder.', $errors['times.1.send_time'][0]);
        $this->assertSame(0, Reminder::query()->count());
    }

    public function test_only_medicines_of_this_patient_and_known_fields_are_accepted(): void
    {
        $this->supply(30, ['set_reminder' => false]);
        $row = ['medicine_id' => $this->ramipril->id, 'start_date' => '2027-01-01', 'days_of_supply' => 30];
        $this->browser->post(self::REMINDERS, $this->addForm(['medicines' => [$row]]))->assertJsonValidationErrorFor('medicines.0.medicine_id');
        $this->browser->post(self::REMINDERS, $this->addForm(['medicines' => [[...$row, 'end_date' => '2029-01-01']]]))->assertUnprocessable();
        $this->browser->post(self::REMINDERS, $this->addForm(['medicines' => 'x', 'times' => 'x']))->assertUnprocessable();
        $this->browser->post(self::REMINDERS, $this->addForm(['times' => ['x', ['days_before' => []]]]))->assertUnprocessable();
        // A status that somebody adds is ignored.
        $this->browser->post(self::REMINDERS, $this->addForm(['status' => 'confirmed']))->assertCreated()->assertJsonPath('data.reminders.0.status', 'scheduled');
    }

    public function test_patients_who_cannot_have_a_reminder(): void
    {
        $this->supply(30, ['set_reminder' => false]);

        foreach (['PATIENT_NOT_REPEAT' => ['prescription_type' => 'erd'], 'PATIENT_INACTIVE' => ['prescription_type' => 'repeat', 'status' => 'inactive']] as $code => $attributes) {
            $this->patient->forceFill($attributes)->save();
            $this->browser->post(self::REMINDERS, $this->addForm())->assertConflict()->assertJsonPath('code', $code);
            $this->browser->get(self::REMINDERS."/form/{$this->patient->id}")->assertConflict()->assertJsonPath('code', $code);
        }
    }

    public function test_an_ended_medicine_is_refused_and_a_passed_date_moves(): void
    {
        $this->supply(30, ['set_reminder' => false]);
        $start = fn (string $date) => $this->addForm(['medicines' => [['medicine_id' => $this->amlodipine->id, 'start_date' => $date, 'days_of_supply' => 30]]]);

        $this->browser->post(self::REMINDERS, $start('2026-11-01'))->assertConflict()->assertJsonPath('code', 'MEDICINE_ENDED');
        $this->browser->post(self::REMINDERS, $start('2026-12-10'))->assertCreated();
        $this->assertSame(['2027-01-01 09:00 planned', '2027-01-04 09:00 planned'], $this->plan(Reminder::query()->sole()));
    }

    public function test_changing_a_scheduled_reminder(): void
    {
        $reminder = $this->reminder();
        $change = fn (array $input) => $this->browser->patch(self::REMINDERS."/{$reminder->id}", ['version' => $reminder->refresh()->version, 'staff_call_days' => 4, ...$input]);

        $change(['times' => $this->times([10 => '12:30']), 'medicines' => [['medicine_id' => $this->amlodipine->id, 'start_date' => '2027-01-02', 'days_of_supply' => 30]]])->assertOk();
        $this->assertSame(['2027-01-22 12:30 planned', '2027-01-26 09:00 stopped'], $this->plan($reminder));
        $change(['times' => []])->assertJsonValidationErrorFor('times');
        $change(['times' => $this->times([30 => '09:00'])])->assertJsonValidationErrorFor('times.0.days_before');
        $change(['version' => 1, 'times' => $this->times([5 => '09:00'])])->assertConflict()->assertJsonPath('code', 'VERSION_CONFLICT');

        // Removed messages can come back.
        $change(['times' => $this->times([5 => '10:00'])])->assertOk();
        $this->assertSame(['2027-01-22 12:30 stopped', '2027-01-27 10:00 planned'], $this->plan($reminder));
        $this->assertSame(2, ReminderEvent::query()->where('event', 'date_changed')->count());
    }

    public function test_only_messages_that_are_left_can_change_after_one_was_sent(): void
    {
        $reminder = $this->sentReminder();
        $change = fn (array $input) => $this->browser->patch(self::REMINDERS."/{$reminder->id}", ['version' => $reminder->refresh()->version, 'staff_call_days' => 2, ...$input]);

        $change(['times' => $this->times([10 => '09:00'])])->assertJsonValidationErrorFor('times.0.days_before');
        $change(['times' => [], 'medicines' => [['medicine_id' => $this->amlodipine->id, 'start_date' => '2027-01-02', 'days_of_supply' => 30]]])
            ->assertConflict()->assertJsonPath('code', 'ALREADY_SENT');
        $change(['times' => $this->times([3 => '15:00'])])->assertOk();
        $this->assertSame(['2027-01-21 09:00 sent', '2027-01-26 09:00 stopped', '2027-01-28 15:00 planned'], $this->plan($reminder));
    }

    /** @return array<string, mixed> */
    private function addForm(array $changes = []): array
    {
        return [
            'patient_id' => $this->patient->id, 'count_from' => 'medicine_start', 'staff_call_days' => 2,
            'times' => $this->times([10 => '09:00', 5 => '09:00']),
            'medicines' => [['medicine_id' => $this->amlodipine->id, 'start_date' => '2027-01-01', 'days_of_supply' => 30]],
            ...$changes,
        ];
    }
}
