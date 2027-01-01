<?php

namespace Tests\Support;

use App\Domains\ActivityLogs\Models\ActivityLog;
use Illuminate\Support\Collection;

trait ReadsActivityLog
{
    /**
     * @param  callable(): mixed  $work
     * @return Collection<int, ActivityLog> What the work added to the log.
     */
    protected function logOf(callable $work): Collection
    {
        $last = (int) ActivityLog::query()->max('id');
        $work();

        return ActivityLog::query()->where('id', '>', $last)->orderBy('id')->get();
    }

    /**
     * One action of a person is one entry.
     *
     * @param  callable(): mixed  $work
     */
    protected function assertLogs(string $action, ?string $label, callable $work): ActivityLog
    {
        $entries = $this->logOf($work);
        $this->assertSame([$action], $entries->map(fn (ActivityLog $entry) => $entry->action->value)->all());
        $this->assertSame($label, $entries[0]->record_label, $action);

        return $entries[0];
    }

    /** @return array<string, string> Field => "before > after", or "changed" when the value is hidden. */
    protected function changesOf(ActivityLog $entry): array
    {
        return array_column(array_map(fn (array $change) => [
            'field' => $change['field'],
            'text' => $change['is_hidden'] ? 'changed' : ($change['before'] ?? '-').' > '.($change['after'] ?? '-'),
        ], $entry->changes ?? []), 'text', 'field');
    }
}
