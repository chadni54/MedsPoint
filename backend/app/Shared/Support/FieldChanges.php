<?php

namespace App\Shared\Support;

use Illuminate\Database\Eloquent\Model;

/** What a save is about to change, for a history. */
class FieldChanges
{
    /**
     * Call before the model is saved. A new model has null for every old value.
     *
     * @return array<string, array{old: mixed, new: mixed}> By field. Empty when nothing changes.
     */
    public static function of(Model $model): array
    {
        $changes = [];

        foreach (array_keys($model->getDirty()) as $field) {
            $changes[$field] = ['old' => $model->getOriginal($field), 'new' => $model->getAttribute($field)];
        }

        return $changes;
    }
}
