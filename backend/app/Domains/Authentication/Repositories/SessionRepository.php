<?php

namespace App\Domains\Authentication\Repositories;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class SessionRepository
{
    /** Signs the user out everywhere: browsers and API tokens. */
    public function endAll(User $user): void
    {
        DB::table(config('session.table'))->where('user_id', $user->id)->delete();
        $user->tokens()->delete();
    }

    /** Signs the user out everywhere except in the browser with this session. */
    public function endOthers(User $user, string $currentSessionId): void
    {
        DB::table(config('session.table'))
            ->where('user_id', $user->id)
            ->where('id', '!=', $currentSessionId)
            ->delete();
        $user->tokens()->delete();
    }
}
