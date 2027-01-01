<?php

namespace Tests\Unit\Reminders;

use App\Domains\Orders\Support\SupplyDates;
use App\Domains\Reminders\Support\ReminderPlan;
use App\Shared\Support\UkDate;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ReminderPlanTest extends TestCase
{
    /** The tables of SRS 04, section 3. */
    #[TestWith([30, [10, 5], '2027-01-30', ['2027-01-21', '2027-01-26']])]
    #[TestWith([20, [10, 5], '2027-01-20', ['2027-01-11', '2027-01-16']])]
    #[TestWith([28, [10, 5], '2027-01-28', ['2027-01-19', '2027-01-24']])]
    #[TestWith([60, [10, 5], '2027-03-01', ['2027-02-20', '2027-02-25']])]
    #[TestWith([10, [10, 5], '2027-01-10', ['2027-01-06']])]
    #[TestWith([10, [10], '2027-01-10', ['2027-01-06']])]
    #[TestWith([2, [10], '2027-01-02', ['2027-01-02']])]
    public function test_dates(int $days, array $daysBefore, string $end, array $expected): void
    {
        $this->assertSame($end, SupplyDates::endsOn('2027-01-01', $days));
        $dates = ReminderPlan::dates($end, ReminderPlan::fitting($this->times($daysBefore), $days), UkDate::at('2027-01-01', '07:00'));

        $this->assertSame($expected, array_column($dates, 'sends_on'));
        $this->assertSame($expected, array_column($dates, 'send_date'));
    }

    public function test_medicines_within_seven_days_share_a_reminder_and_a_day_supply_has_none(): void
    {
        $rows = array_map(fn (string $date) => ['due_date' => $date, 'days_of_supply' => 20], ['2027-01-22', '2027-01-15', '2027-01-21']);
        $rows[] = ['due_date' => '2027-01-10', 'days_of_supply' => 1];

        $this->assertSame(
            [['2027-01-15', '2027-01-21'], ['2027-01-22']],
            array_map(fn (array $group) => array_column($group, 'due_date'), ReminderPlan::split($rows)),
        );
        $this->assertSame([], ReminderPlan::split([$rows[3]]));
    }

    /** REM-09 */
    #[TestWith(['2027-01-21 08:59', ['2027-01-21', '2027-01-26']])]
    #[TestWith(['2027-01-22 08:00', ['2027-01-22', '2027-01-26']])]
    #[TestWith(['2027-01-22 10:00', ['2027-01-23', '2027-01-26']])]
    #[TestWith(['2027-01-25 10:00', [null, '2027-01-26']])]
    #[TestWith(['2027-01-27 10:00', [null, '2027-01-28']])]
    #[TestWith(['2027-01-30 10:00', [null, null]])]
    public function test_one_message_goes_at_the_next_send_time_when_dates_have_passed(string $now, array $expected): void
    {
        $dates = ReminderPlan::dates('2027-01-30', $this->times([5, 10]), UkDate::at(...explode(' ', $now)));

        $this->assertSame($expected, array_column($dates, 'sends_on'));
        $this->assertSame($expected === [null, null], ReminderPlan::isTooLate($dates));
    }

    private function times(array $daysBefore): array
    {
        return array_map(fn (int $days) => ['days_before' => $days, 'send_time' => '09:00'], $daysBefore);
    }
}
