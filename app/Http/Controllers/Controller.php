<?php

namespace App\Http\Controllers;

use App\Services\EventDetails;
use Illuminate\Http\RedirectResponse;

abstract class Controller
{
    /** Like redirect()->route(), but stays with the party this request is about. */
    protected function toRoute(string $name, mixed $parameters = []): RedirectResponse
    {
        return redirect(app(EventDetails::class)->route($name, $parameters));
    }
}
