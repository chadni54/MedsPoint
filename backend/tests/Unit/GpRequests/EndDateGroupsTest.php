<?php

namespace Tests\Unit\GpRequests;

use App\Domains\GpRequests\Support\EndDateGroups;
use App\Domains\GpRequests\Support\NhsNumbersInText;
use Tests\TestCase;

class EndDateGroupsTest extends TestCase
{
    /** The table of SRS 03, "Grouping by end date". */
    public function test_groups_by_the_first_end_date_and_the_next_six_days(): void
    {
        $rows = $this->rows('2027-02-04', '2027-01-22', '2027-01-15', '2027-02-04', '2027-01-21');
        $groups = EndDateGroups::split($rows);

        $this->assertSame(
            [['2027-01-15', '2027-01-21'], ['2027-01-22'], ['2027-02-04', '2027-02-04']],
            array_map(fn (array $group) => array_column($group, 'due_date'), $groups),
        );
        $this->assertSame(
            ['2027-01-06', '2027-01-13', '2027-01-26'],
            array_map(fn (array $group) => EndDateGroups::window($group, 10)['send_from'], $groups),
        );
        $this->assertSame('2027-01-08', EndDateGroups::window($this->rows('2027-01-17'), 10)['send_from']);
    }

    public function test_a_medicine_without_a_date_joins_the_first_group(): void
    {
        $this->assertSame([$this->rows('2027-01-15', null), $this->rows('2027-01-30')], EndDateGroups::split($this->rows(null, '2027-01-30', '2027-01-15')));
        $this->assertSame([$this->rows(null, null)], EndDateGroups::split($this->rows(null, null)));
        $this->assertSame(['due_date' => null, 'send_from' => null], EndDateGroups::window($this->rows(null), 10));
    }

    public function test_finds_nhs_numbers_but_not_phone_numbers(): void
    {
        $this->assertSame(
            'A ******0018, ******0018 and ******0018. Call 0161 496 0000 or +447700900123.',
            NhsNumbersInText::mask('A 9990000018, 999 000 0018 and 999-000-0018. Call 0161 496 0000 or +447700900123.'),
        );
        $this->assertTrue(NhsNumbersInText::contains('x999 000 0018x'));
        $this->assertFalse(NhsNumbersInText::contains('999 000 0019'));
    }

    /** @return list<array{due_date: ?string}> */
    private function rows(?string ...$dates): array
    {
        return array_map(fn (?string $date) => ['due_date' => $date], $dates);
    }
}
