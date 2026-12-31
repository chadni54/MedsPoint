<?php

namespace App\Shared\Exceptions;

use App\Shared\Helpers\ValidationFormatter;
use App\Shared\Responses\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class Handler
{
    public function render(Throwable $e, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*') && ! $request->expectsJson()) {
            return null;
        }

        if ($e instanceof ApiException) {
            return $e->render();
        }

        if ($e instanceof ValidationException) {
            return ApiResponse::validationError(ValidationFormatter::format($e->errors()));
        }

        if ($e instanceof AuthenticationException) {
            return ApiResponse::unauthorized();
        }

        if ($e instanceof AuthorizationException) {
            return ApiResponse::forbidden($e->getMessage() ?: 'Forbidden');
        }

        if ($e instanceof ModelNotFoundException || $e instanceof NotFoundHttpException) {
            return ApiResponse::notFound();
        }

        if ($e instanceof HttpExceptionInterface) {
            $response = ApiResponse::error($e->getMessage() ?: 'Unexpected Error', $e->getStatusCode());
            $response->headers->add($e->getHeaders());

            return $response;
        }

        $message = config('app.debug') ? ($e->getMessage() ?: 'Unexpected Error') : 'Unexpected Error';

        return ApiResponse::error($message, 500);
    }
}
