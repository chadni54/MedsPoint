<?php

namespace App\Domains\Authentication\Services;

use App\Shared\Support\NetworkAddress;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

/** AUTH-36: refuses a network address after too many failed sign ins. */
class AddressLimiter
{
    public const MESSAGE = 'Too many attempts. Please try again later.';

    /**
     * Counts this try as a failure before the password is checked, so that many requests
     * at once cannot get past the limit. A correct sign in takes it back with forgive().
     */
    public function reserve(string $ip): void
    {
        if (RateLimiter::tooManyAttempts($this->blockKey($ip), 1)) {
            $this->refuse($this->blockKey($ip));
        }

        if (RateLimiter::hit($this->key($ip), $this->seconds()) > $this->maximum()) {
            $this->refuse($this->key($ip));
        }
    }

    public function forgive(string $ip): void
    {
        RateLimiter::decrement($this->key($ip), $this->seconds());
    }

    /** The full wait starts at the last allowed failure, not at the first one. */
    public function failed(string $ip): void
    {
        if (RateLimiter::attempts($this->key($ip)) >= $this->maximum()) {
            RateLimiter::hit($this->blockKey($ip), $this->seconds());
            RateLimiter::clear($this->key($ip));
        }
    }

    private function refuse(string $key): never
    {
        throw new TooManyRequestsHttpException(RateLimiter::availableIn($key), self::MESSAGE);
    }

    private function maximum(): int
    {
        return config('authentication.sign_in.address_max_failures');
    }

    private function seconds(): int
    {
        return config('authentication.sign_in.address_minutes') * 60;
    }

    private function key(string $ip): string
    {
        return 'sign-in-failures:'.NetworkAddress::limitKey($ip);
    }

    private function blockKey(string $ip): string
    {
        return 'sign-in-refused:'.NetworkAddress::limitKey($ip);
    }
}
