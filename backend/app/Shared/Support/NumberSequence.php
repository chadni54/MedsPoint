<?php

namespace App\Shared\Support;

use Illuminate\Support\Facades\DB;
use LogicException;

/** Gives out the numbers in codes such as PT-1001. */
class NumberSequence
{
    /**
     * Call inside a transaction. The update locks the row until the transaction ends, so two
     * people never get the same number, and a failed save gives its number back.
     */
    public static function next(string $name): int
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('NumberSequence::next() needs a transaction.');
        }

        if (DB::table('number_sequences')->where('name', $name)->increment('last_number') === 0) {
            throw new LogicException("There is no number sequence named {$name}.");
        }

        return (int) DB::table('number_sequences')->where('name', $name)->value('last_number');
    }
}
