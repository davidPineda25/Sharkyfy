<?php

namespace App\Http\Middleware;

use App\Http\SessionCookie;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Hands the token of the session cookie to Sanctum, which looks for it in the Authorization header. */
class ReadSessionCookie
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->cookie(SessionCookie::NAME);
        if (is_string($token) && ! $request->bearerToken()) {
            $request->headers->set('Authorization', "Bearer {$token}");
        }

        return $next($request);
    }
}
