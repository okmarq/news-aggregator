<?php

namespace App\Exceptions;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    public function register(): void
    {
        // Keep default reporting behavior.
    }

    /**
     * Force JSON for all HTTP responses (success + error).
     */
    protected function shouldReturnJson($request, Throwable $e): bool
    {
        return true;
    }

    protected function invalidJson($request, ValidationException $exception)
    {
        return response()->json([
            'error' => [
                'type' => 'validation_error',
                'message' => $exception->getMessage() ?: 'The given data was invalid.',
                'code' => $exception->status,
                'details' => [
                    'errors' => $exception->errors(),
                ],
            ],
        ], $exception->status);
    }

    protected function unauthenticated($request, AuthenticationException $exception)
    {
        return response()->json([
            'error' => [
                'type' => 'unauthenticated',
                'message' => 'Unauthenticated.',
                'code' => 401,
            ],
        ], 401);
    }

    public function render($request, Throwable $e)
    {
        if ($e instanceof ValidationException) {
            return $this->invalidJson($request, $e);
        }

        if ($e instanceof AuthenticationException) {
            return $this->unauthenticated($request, $e);
        }

        if ($e instanceof AuthorizationException) {
            return response()->json([
                'error' => [
                    'type' => 'forbidden',
                    'message' => $e->getMessage() ?: 'Forbidden.',
                    'code' => 403,
                ],
            ], 403);
        }

        if ($e instanceof ModelNotFoundException) {
            return response()->json([
                'error' => [
                    'type' => 'not_found',
                    'message' => 'Resource not found.',
                    'code' => 404,
                ],
            ], 404);
        }

        if ($e instanceof NotFoundHttpException) {
            return response()->json([
                'error' => [
                    'type' => 'not_found',
                    'message' => 'Endpoint not found.',
                    'code' => 404,
                ],
            ], 404);
        }

        if ($e instanceof MethodNotAllowedHttpException) {
            return response()->json([
                'error' => [
                    'type' => 'method_not_allowed',
                    'message' => 'Method not allowed.',
                    'code' => 405,
                ],
            ], 405);
        }

        if ($e instanceof ThrottleRequestsException) {
            $retryAfter = method_exists($e, 'getHeaders') ? ($e->getHeaders()['Retry-After'] ?? null) : null;

            return response()->json([
                'error' => [
                    'type' => 'rate_limited',
                    'message' => 'Too many requests.',
                    'code' => 429,
                    'details' => array_filter([
                        'retry_after' => $retryAfter !== null ? (int) $retryAfter : null,
                    ], fn ($v) => $v !== null),
                ],
            ], 429, array_filter([
                'Retry-After' => $retryAfter,
            ], fn ($v) => $v !== null));
        }

        if ($e instanceof HttpExceptionInterface) {
            $status = $e->getStatusCode();

            return response()->json([
                'error' => [
                    'type' => 'http_error',
                    'message' => $e->getMessage() ?: 'Request failed.',
                    'code' => $status,
                ],
            ], $status, $e->getHeaders());
        }

        $payload = [
            'error' => [
                'type' => 'server_error',
                'message' => config('app.debug') ? $e->getMessage() : 'Internal server error.',
                'code' => 500,
            ],
        ];

        if (config('app.debug')) {
            $payload['error']['details'] = [
                'exception' => get_class($e),
                'trace' => collect($e->getTrace())->take(5)->all(),
            ];
        }

        return response()->json($payload, 500);
    }
}
