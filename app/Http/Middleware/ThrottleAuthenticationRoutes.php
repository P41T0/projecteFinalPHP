<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ThrottleAuthenticationRoutes
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();
        $routeName = $route instanceof Route ? (string) $route->getName() : '';
        $limits = [
            'register.store' => 5,
            'password.email' => 5,
            'password.update' => 5,
            'passkey.login-options' => 10,
            'passkey.login' => 10,
            'passkey.store' => 10,
        ];

        if (! isset($limits[$routeName])) {
            return $next($request);
        }

        $email = $request->input('email');
        $email = is_string($email) ? Str::lower($email) : '';
        $key = 'auth-route:'.$routeName.':'.($email !== '' ? $email.'|' : '').$request->ip();
        $limit = $limits[$routeName];

        if (RateLimiter::tooManyAttempts($key, $limit)) {
            throw new ThrottleRequestsException;
        }

        RateLimiter::hit($key, 60);

        return $next($request);
    }
}
