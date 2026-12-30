<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $session = $request->session();

        // Migrate the previous session key without overriding a newer preference.
        if ($session->has('idioma')) {
            if (! $session->has('locale')) {
                $session->put('locale', $session->get('idioma'));
            }
            $session->forget('idioma');
        }

        $locale = $session->get('locale', config('app.locale'));

        // Reject unsupported session locales and use the application's current locale.
        if (! is_string($locale) || ! in_array($locale, ['ca', 'en', 'es'], true)) {
            $locale = App::getLocale();
        }

        App::setLocale($locale);

        return $next($request);
    }
}
