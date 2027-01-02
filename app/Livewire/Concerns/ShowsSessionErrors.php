<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\ViewErrorBag;

/**
 * For pages whose forms post to Fortify: Livewire renders only its own error bag,
 * so the errors flashed by the redirect have to be copied into it.
 */
trait ShowsSessionErrors
{
    public function mountShowsSessionErrors(): void
    {
        $errors = session()->get('errors');

        if ($errors instanceof ViewErrorBag) {
            $this->setErrorBag($errors->getBag('default'));
        }
    }
}
