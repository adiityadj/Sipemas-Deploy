<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureVerifiedResidency
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->requiresResidencyReview()) {
            return to_route('residency.show');
        }

        return $next($request);
    }
}
