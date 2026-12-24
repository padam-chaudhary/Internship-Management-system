<?php

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class RejectIntegrationToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->user()?->currentAccessToken();

        if ($token instanceof PersonalAccessToken
            && in_array('job-portal:sync', $token->abilities ?? [], true)) {
            return ApiResponse::error('Integration tokens cannot access this endpoint.', 403);
        }

        return $next($request);
    }
}