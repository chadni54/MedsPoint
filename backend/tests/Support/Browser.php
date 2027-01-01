<?php

namespace Tests\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * One browser on the website, with its own cookies. Each request starts with a clean
 * guard and session, as it does in production, so two browsers never share state.
 */
class Browser
{
    /** @var array<string, string> */
    private array $cookies = [];

    public function __construct(
        private readonly TestCase $test,
        private readonly string $ip = '10.0.0.1',
        private readonly ?string $origin = 'http://localhost:5174',
    ) {}

    public function get(string $uri): TestResponse
    {
        return $this->send('GET', $uri);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $server
     */
    public function post(string $uri, array $data = [], array $server = []): TestResponse
    {
        return $this->send('POST', $uri, $data, $server);
    }

    /** @param array<string, mixed> $data */
    public function patch(string $uri, array $data = []): TestResponse
    {
        return $this->send('PATCH', $uri, $data);
    }

    /** @param array<string, mixed> $data */
    public function put(string $uri, array $data = []): TestResponse
    {
        return $this->send('PUT', $uri, $data);
    }

    public function delete(string $uri): TestResponse
    {
        return $this->send('DELETE', $uri);
    }

    /** Sends a file, as a form with a file field does. */
    public function upload(string $uri, UploadedFile $file): TestResponse
    {
        return $this->send('POST', $uri, server: ['CONTENT_TYPE' => 'multipart/form-data'], files: ['file' => $file]);
    }

    public function login(string $email, string $password = 'correct-horse', bool $remember = false): TestResponse
    {
        return $this->post('/api/v1/auth/login', compact('email', 'password', 'remember'));
    }

    public function cookie(string $name): ?string
    {
        return $this->cookies[$name] ?? null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $server
     * @param  array<string, UploadedFile>  $files
     */
    private function send(string $method, string $uri, array $data = [], array $server = [], array $files = []): TestResponse
    {
        app('auth')->forgetGuards();
        app('session')->forgetDrivers();
        app()->forgetInstance('session.store');
        app()->forgetInstance('auth.driver');

        $response = $this->test->call($method, $uri, [], $this->cookies, $files, array_filter([
            'HTTP_ACCEPT' => 'application/json',
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ORIGIN' => $this->origin,
            'REMOTE_ADDR' => $this->ip,
            ...$server,
        ]), $data === [] ? null : json_encode($data));

        foreach ($response->headers->getCookies() as $cookie) {
            $this->cookies[$cookie->getName()] = $cookie->getValue();
        }

        return $response;
    }
}
