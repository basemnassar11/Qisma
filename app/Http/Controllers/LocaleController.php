<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocaleController extends Controller
{
    /**
     * Persist the chosen locale on the user (if signed in) and in a cookie (guests, logged-out visits).
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $locale = $request->validate([
            'locale' => ['required', Rule::in(config('app.locales'))],
        ])['locale'];

        $request->user()?->forceFill(['locale' => $locale])->save();

        return back()->withCookie(cookie('locale', $locale, 60 * 24 * 365));
    }
}
