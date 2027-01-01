<?php

namespace Tests;

use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Refusals do not wait in tests, except where that is what is tested.
        config(['authentication.sign_in.refusal_milliseconds' => 0]);

        // Otherwise 2 of 100 requests also clean up old sessions, and tests that count queries fail.
        config(['session.lottery' => [0, 100]]);

        // Tests never call outside services. "leaked-password" stands for a leaked one.
        Http::preventStrayRequests();
        $this->app->extend(UncompromisedVerifier::class, fn () => new class implements UncompromisedVerifier
        {
            public function verify($data): bool
            {
                return $data['value'] !== 'leaked-password';
            }
        });
    }
}
