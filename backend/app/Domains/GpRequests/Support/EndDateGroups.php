<?php

namespace App\Domains\GpRequests\Support;

use Carbon\CarbonImmutable;

/** GP-47 to GP-49: medicines that end within the same 7 days go in one request. */
class EndDateGroups
{
    /**
     * A medicine without a known end date goes in the first group.
     *
     * @template T of array{due_date: ?string}
     *
     * @param  list<T>  $rows
     * @return list<list<T>> The group that ends first comes first.
     */
    public static function split(array $rows): array
    {
        $undated = array_values(array_filter($rows, fn (array $row) => $row['due_date'] === null));
        $dated = array_values(array_filter($rows, fn (array $row) => $row['due_date'] !== null));
        usort($dated, fn (array $a, array $b) => $a['due_date'] <=> $b['due_date']);

        $groups = [];
        $lastDay = null;

        foreach ($dated as $row) {
            if ($lastDay === null || $row['due_date'] > $lastDay) {
                $groups[] = [];
                // The first end date is one of the days.
                $lastDay = self::move($row['due_date'], config('gp_requests.grouping.days') - 1);
            }

            $groups[array_key_last($groups)][] = $row;
        }

        $groups[0] = [...$groups[0] ?? [], ...$undated];

        return $groups;
    }

    /**
     * The end date of the request and the day its reorder window opens.
     *
     * @param  list<array{due_date: ?string}>  $rows
     * @param  int  $daysBefore  When the first reminder for this supply goes. See ReorderWindow.
     * @return array{due_date: ?string, send_from: ?string}
     */
    public static function window(array $rows, int $daysBefore): array
    {
        $dates = array_filter(array_column($rows, 'due_date'));

        if ($dates === []) {
            return ['due_date' => null, 'send_from' => null];
        }

        $first = min($dates);

        // "10 days before" counts the end date itself: 15 January gives 6 January.
        return [
            'due_date' => $first,
            'send_from' => self::move($first, 1 - $daysBefore),
        ];
    }

    private static function move(string $date, int $days): string
    {
        return CarbonImmutable::parse($date)->addDays($days)->toDateString();
    }
}
