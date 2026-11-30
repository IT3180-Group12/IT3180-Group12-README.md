<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Saves the chosen language in the session, then sends the visitor back to the page they were on.
 * The route only accepts locales listed in SetLocale::SUPPORTED (others → 404).
 */
class LocaleController extends Controller
{
    public function __invoke(Request $request, string $locale): RedirectResponse
    {
        $request->session()->put('locale', $locale);

        return redirect()->back();
    }
}
