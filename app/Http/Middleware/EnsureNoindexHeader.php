<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureNoindexHeader
{
    /**
     * Attach `X-Robots-Tag: noindex, nofollow` to private and authentication routes,
     * including early middleware redirects (such as guest requests to `/admin`).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (
            ! $response->headers->has('X-Robots-Tag')
            && $request->is('admin', 'admin/*', 'settings', 'settings/*', 'login', 'two-factor-challenge', 'user/*')
        ) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
