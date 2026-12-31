<?php

namespace Tests\Feature\Authentication;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use ReflectionClass;
use Tests\Support\Browser;
use Tests\TestCase;

class SecretsStayOutOfLogsTest extends TestCase
{
    use RefreshDatabase;

    public function test_expected_refusals_are_not_logged_as_errors(): void
    {
        Event::fake([MessageLogged::class]);

        (new Browser($this))->login(User::factory()->create()->email, 'wrong')->assertUnauthorized();
        (new Browser($this))->post('/api/v1/auth/reset-password/check', ['token' => 'made-up'])->assertUnprocessable();

        Event::assertNotDispatched(MessageLogged::class);
    }

    /** PHP writes function arguments into stack traces, unless they are marked. */
    public function test_passwords_and_tokens_are_masked_in_stack_traces(): void
    {
        $checked = 0;

        foreach (File::allFiles(app_path('Domains/Authentication')) as $file) {
            $class = 'App\\Domains\\Authentication\\'.str_replace(['/', '\\', '.php'], ['\\', '\\', ''], $file->getRelativePathname());

            if ($file->getExtension() !== 'php' || ! class_exists($class)) {
                continue;
            }

            foreach ((new ReflectionClass($class))->getMethods() as $method) {
                if ($method->getDeclaringClass()->getName() !== $class) {
                    continue;
                }

                foreach ($method->getParameters() as $parameter) {
                    if (in_array($parameter->getName(), ['password', 'token', 'pin'], true) && (string) $parameter->getType() === 'string') {
                        $checked++;
                        $this->assertNotEmpty(
                            $parameter->getAttributes(\SensitiveParameter::class),
                            "{$class}::{$method->getName()}(\${$parameter->getName()}) needs #[\\SensitiveParameter].",
                        );
                    }
                }
            }
        }

        $this->assertGreaterThan(5, $checked);
    }
}
