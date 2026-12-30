<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\App;

class LocalizationController extends Controller
{
    public function index(string $locale): RedirectResponse
    {
        // Apply the locale to the current request.
        App::setlocale($locale);
        // Persist the locale so subsequent requests use it too.
        session()->put('locale', $locale);

        // The previous URL comes from the Referer header, so never follow it to another host.
        $previous = url()->previous();

        return parse_url($previous, PHP_URL_HOST) === request()->getHost()
            ? redirect()->to($previous)
            : redirect()->route('home');
    }
}
