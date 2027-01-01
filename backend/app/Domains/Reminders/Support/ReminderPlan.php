<?php

namespace App\Domains\Reminders\Support;

use App\Domains\GpRequests\Support\EndDateGroups;
use App\Shared\Support\UkDate;
use Carbon\CarbonImmutable;

/**
 * Works out which medicines share a reminder and when its messages go. The only place that does
 * (SRS 04, section 3), so that the preview, the order form and the saved reminder always agree.
 *
 * Rows have "due_date", the day the medicine ends, and "days_of_supply".
 */
class ReminderPlan
{
    /**
     * REM-08. A medicine for 1 day gets no reminder (REM-47).
     *
     * @template T of array{due_date: string, days_of_supply: int}
     *
     * @param  list<T>  $rows
     * @return list<list<T>> The group that ends first comes first.
     */
    public static function split(array $rows): array
    {
        $rows = array_values(array_filter($rows, fn (array $row) => $row['days_of_supply'] > 1));

        return $rows === [] ? [] : EndDateGroups::split($rows);
    }

    /** @param non-empty-list<array{due_date: string}> $rows */
    public static function endDate(array $rows): string
    {
        return min(array_column($rows, 'due_date'));
    }

    /**
     * The days of the medicine that ends first. They decide which messages fit.
     *
     * @param  non-empty-list<array{due_date: string, days_of_supply: int}>  $rows
     */
    public static function supplyDays(array $rows): int
    {
        $end = self::endDate($rows);

        return min(array_column(array_filter($rows, fn (array $row) => $row['due_date'] === $end), 'days_of_supply'));
    }

    /**
     * REM-47: leaves out the messages that do not fit. If none is left, one goes at half of the
     * supply.
     *
     * @template T of array{days_before: int, send_time: ?string}
     *
     * @param  non-empty-list<T>  $times
     * @return non-empty-list<T>
     */
    public static function fitting(array $times, int $supplyDays): array
    {
        $fitting = array_values(array_filter($times, fn (array $time) => $time['days_before'] < $supplyDays));

        return $fitting !== [] ? $fitting : [[...$times[0], 'days_before' => max(1, intdiv($supplyDays, 2))]];
    }

    /**
     * Messages that fit none of the groups.
     *
     * @param  list<array{due_date: string, days_of_supply: int}>  $rows
     * @param  array<int, array{days_before: int}>  $times
     * @return list<int> Their positions.
     */
    public static function unusedTimes(array $rows, array $times): array
    {
        $groups = self::split($rows);
        $longest = $groups === [] ? 0 : max(array_map(self::supplyDays(...), $groups));

        return $longest === 0 ? [] : array_keys(array_filter($times, fn (array $time) => $time['days_before'] >= $longest));
    }

    /** REM-03: "10 days before" counts the end date itself, so 30 January gives 21 January. */
    public static function sendDate(string $endDate, int $daysBefore): string
    {
        return CarbonImmutable::parse($endDate)->subDays($daysBefore - 1)->toDateString();
    }

    /**
     * REM-09: of the messages whose moment has passed, one goes at the next send time and the
     * others never go. None goes when a later message is due on that day, or the medicine has
     * ended by then.
     *
     * @param  list<array{days_before: int, send_time: ?string}>  $times
     * @return list<array{days_before: int, send_time: ?string, send_date: string, date_passed: bool, sends_on: ?string}>
     *                                                                                                                    In the order in which they go. "sends_on" is null when the message does not go.
     */
    public static function dates(string $endDate, array $times, CarbonImmutable $now): array
    {
        usort($times, fn (array $a, array $b) => $b['days_before'] <=> $a['days_before']);

        $dated = array_map(function (array $time) use ($endDate, $now): array {
            $date = self::sendDate($endDate, $time['days_before']);
            // Without a time, as on the settings page, the whole day still counts.
            $hasPassed = UkDate::at($date, $time['send_time'] ?? '23:59')->lessThanOrEqualTo($now);

            return [
                'days_before' => $time['days_before'],
                'send_time' => $time['send_time'],
                'send_date' => $date,
                'date_passed' => $hasPassed,
                'sends_on' => $hasPassed ? null : $date,
            ];
        }, $times);

        $passed = array_keys(array_filter($dated, fn (array $time) => $time['date_passed']));

        if ($passed === []) {
            return $dated;
        }

        $last = end($passed);
        $isLaterToday = UkDate::at($now->toDateString(), $dated[$last]['send_time'] ?? '23:59')->greaterThan($now);
        $next = $now->addDays($isLaterToday ? 0 : 1)->toDateString();
        $following = $dated[$last + 1]['send_date'] ?? null;

        if ($next <= $endDate && ($following === null || $following > $next)) {
            $dated[$last]['sends_on'] = $next;
        }

        return $dated;
    }

    /** @param list<array{sends_on: ?string}> $dates */
    public static function isTooLate(array $dates): bool
    {
        return array_filter(array_column($dates, 'sends_on')) === [];
    }
}
