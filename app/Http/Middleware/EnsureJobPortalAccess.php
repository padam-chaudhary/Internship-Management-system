<?php

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class EnsureJobPortalAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();

        $isAdmin = $user?->hasRole('admin');
        $isIntegration = $token instanceof PersonalAccessToken && $token->can('job-portal:sync');

        if (! $isAdmin && ! $isIntegration) {
            return ApiResponse::error('You are not authorized to perform this action.', 403);
        }

        return $next($request);
    }
}