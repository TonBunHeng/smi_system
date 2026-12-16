<?php

namespace App\Support;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Every error from /api/* has the same JSON shape, so the mobile app can show it:
 * {"message": "...", "code": "forbidden", "errors": {"field": ["..."]}}.
 * `errors` is present only for validation failures. Stack traces and file paths are never sent.
 */
class ApiErrors
{
    private const CODES = [
        400 => 'bad_request', 401 => 'unauthenticated', 403 => 'forbidden', 404 => 'not_found', 405 => 'method_not_allowed',
        409 => 'conflict', 413 => 'too_large', 419 => 'expired', 422 => 'validation_failed', 429 => 'too_many_requests',
    ];

    public static function render(Throwable $e): JsonResponse
    {
        if ($e instanceof ValidationException) {
            return self::json(422, $e->getMessage(), ['errors' => $e->errors()]);
        }
        if ($e instanceof AuthenticationException) {
            return self::json(401, __('Your session has ended. Sign in again.'));
        }
        if ($e instanceof AuthorizationException) {
            return self::json(403, $e->getMessage() !== 'This action is unauthorized.' ? $e->getMessage() : '');
        }
        if ($e instanceof ModelNotFoundException) {
            return self::json(404, '');
        }
        if ($e instanceof ThrottleRequestsException) {
            return self::json(429, '', [], $e->getHeaders());
        }
        if ($e instanceof HttpExceptionInterface) {
            // Messages from abort() are written for users; the framework's own defaults are replaced below.
            $message = str_starts_with($e->getMessage(), 'The route ') || str_starts_with($e->getMessage(), 'No query results') ? '' : $e->getMessage();

            return self::json($e->getStatusCode(), $message, [], $e->getHeaders());
        }

        return self::json(500, '');
    }

    private static function json(int $status, string $message, array $extra = [], array $headers = []): JsonResponse
    {
        $message = trim($message) !== '' ? $message : self::fallback($status);
        $code = self::CODES[$status] ?? ($status >= 500 ? 'server_error' : 'error');

        return response()->json(['message' => $message, 'code' => $code] + $extra, $status, $headers);
    }

    private static function fallback(int $status): string
    {
        return match ($status) {
            401 => __('Your session has ended. Sign in again.'),
            403 => __('You do not have permission to do this.'),
            404 => __('This item was not found. It may have been removed.'),
            413 => __('The file is too large.'),
            422 => __('Check the information you entered.'),
            429 => __('Too many attempts. Wait a minute and try again.'),
            default => $status >= 500 ? __('Something went wrong on the server. Try again later.') : __('The request could not be completed.'),
        };
    }
}
