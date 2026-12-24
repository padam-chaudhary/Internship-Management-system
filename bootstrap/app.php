<?php

use App\Exceptions\ImsException;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Responses\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

/** True for every request that should get JSON (docs/error-handling.md §10). */
$wantsJson = fn (Request $request): bool => $request->expectsJson()
    || $request->is('api/*', 'admin/api/*', 'faculty/api/*', 'mentor/api/*');

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            // Sanctum token abilities — `ability:job-portal:sync` (docs/architecture.md §18)
            'abilities' => \Laravel\Sanctum\Http\Middleware\CheckAbilities::class,
            'ability' => \Laravel\Sanctum\Http\Middleware\CheckForAnyAbility::class,
            'job-portal.access' => \App\Http\Middleware\EnsureJobPortalAccess::class,
            'reject-integration-token' => \App\Http\Middleware\RejectIntegrationToken::class,
        ]);

        // Security headers on every response, web and API.
        $middleware->append(SecurityHeaders::class);

        // /api/* is token/stateless; the in-app Blade fetch() calls keep using the session.
        $middleware->statefulApi();
    })
    ->withExceptions(function (Exceptions $exceptions) use ($wantsJson) {
        // Never flash or log secrets (docs/security.md §4).
        $exceptions->dontFlash([
            'current_password', 'password', 'password_confirmation',
            'token', '_token', 'api_token', 'plainTextToken',
        ]);

        $exceptions->shouldRenderJsonWhen(fn (Request $request, Throwable $e) => $wantsJson($request));

        // --- Domain exceptions -------------------------------------------------
        $exceptions->render(function (ImsException $e, Request $request) use ($wantsJson) {
            if ($wantsJson($request)) {
                return ApiResponse::error($e->getMessage(), $e->status(), $e->errors());
            }

            // Normal web request: send the user back with a readable message.
            if (! $request->isMethod('GET') && url()->previous() !== $request->fullUrl()) {
                return back()->withInput()->with('error', $e->getMessage());
            }

            abort($e->status(), $e->getMessage());
        });

        // --- Validation (422) --------------------------------------------------
        $exceptions->render(function (ValidationException $e, Request $request) use ($wantsJson) {
            if ($wantsJson($request)) {
                return ApiResponse::error('The given data was invalid.', 422, $e->errors());
            }
        });

        // --- Authentication (401) ---------------------------------------------
        $exceptions->render(function (AuthenticationException $e, Request $request) use ($wantsJson) {
            if ($wantsJson($request)) {
                return ApiResponse::error('Authentication required.', 401);
            }
        });

        // --- 403 / 404 / 409 / 419 / 429 / 5xx (HTTP-level) -------------------
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) use ($wantsJson) {
            if (! $wantsJson($request)) {
                return null; // fall through to the Blade error views
            }

            $status = $e->getStatusCode();

            $message = match (true) {
                // Policy denials: no hint about *why* or whether the resource exists.
                $status === 403 && in_array($e->getMessage(), ['', 'This action is unauthorized.'], true)
                    => 'You are not authorized to perform this action.',
                $status === 404 && in_array($e->getMessage(), ['', 'Not Found'], true)
                    => 'Resource not found.',
                $status === 419 => 'Your session has expired. Please refresh the page.',
                $status === 429 || $e instanceof TooManyRequestsHttpException
                    => 'Too many requests. Please slow down.',
                $status >= 500 && ! config('app.debug') => 'Server error. Please try again later.',
                default => $e->getMessage() !== '' ? $e->getMessage() : 'An error occurred.',
            };

            $response = ApiResponse::error($message, $status);

            foreach ($e->getHeaders() as $name => $value) {
                $response->headers->set($name, $value);
            }

            return $response;
        });

        // --- Anything else (500) ----------------------------------------------
        $exceptions->render(function (Throwable $e, Request $request) use ($wantsJson) {
            if ($wantsJson($request) && ! config('app.debug')
                && ! $e instanceof HttpExceptionInterface
                && ! $e instanceof ValidationException
                && ! $e instanceof AuthenticationException) {
                return ApiResponse::error('Server error. Please try again later.', 500);
            }
        });
    })->create();
