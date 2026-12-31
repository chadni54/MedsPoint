<?php

namespace App\Shared\Exceptions;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;

/**
 * Logs a database error without its values. Laravel's own message contains the bound values,
 * and MySQL repeats a duplicate one, so patient details would be written to the log.
 */
class QueryExceptionReporter
{
    /** Returning false stops Laravel from logging the exception a second time. */
    public function __invoke(QueryException $e): bool
    {
        Log::error('Database error', [
            'exception' => $e::class,
            'sql_state' => $e->getCode(),
            'driver_code' => $e->errorInfo[1] ?? null,
            'sql' => $e->getSql(),
            'connection' => $e->getConnectionName(),
            // Files and lines only: a full trace can contain arguments.
            'trace' => array_map(
                fn (array $frame) => ($frame['file'] ?? '').':'.($frame['line'] ?? ''),
                array_slice($e->getTrace(), 0, 30),
            ),
        ]);

        return false;
    }
}
