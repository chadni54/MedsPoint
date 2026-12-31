<?php

namespace App\Domains\Authentication\Services;

use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Auth;

/** A staff member's browser session and its time limits (AUTH-07). */
class WebSession
{
    private const REMEMBER = 'auth.remember';

    private const SIGNED_IN_AT = 'auth.signed_in_at';

    private const LAST_USED_AT = 'auth.last_used_at';

    public function start(Session $session, User $user, bool $remember): void
    {
        $session->invalidate();
        Auth::guard('web')->login($user);
        $session->regenerateToken();
        $session->put([
            self::REMEMBER => $remember,
            self::SIGNED_IN_AT => now()->getTimestamp(),
            self::LAST_USED_AT => now()->getTimestamp(),
        ]);
    }

    public function isCurrent(Session $session): bool
    {
        if (! $session->has(self::SIGNED_IN_AT)) {
            return false;
        }

        [$since, $minutes] = $session->get(self::REMEMBER)
            ? [$session->get(self::SIGNED_IN_AT), config('authentication.session.remember_days') * 24 * 60]
            : [$session->get(self::LAST_USED_AT), config('authentication.session.idle_minutes')];

        return now()->getTimestamp() - $since < $minutes * 60;
    }

    public function touch(Session $session): void
    {
        $session->put(self::LAST_USED_AT, now()->getTimestamp());
    }

    /** Gives the session a new id, so that a copy of the old cookie stops working. */
    public function renew(Session $session): void
    {
        $session->regenerate(destroy: true);
    }

    public function end(Session $session): void
    {
        Auth::guard('web')->logoutCurrentDevice();
        $session->invalidate();
        $session->regenerateToken();
    }
}
