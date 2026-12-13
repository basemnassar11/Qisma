<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Resolve the locale: the user's setting, then the cookie (guests), then Arabic.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale($this->resolve($request));

        return $next($request);
    }

    private function resolve(Request $request): string
    {
        foreach ([$request->user()?->locale, $request->cookies->get('locale')] as $candidate) {
            if (is_string($candidate) && in_array($candidate, config('app.locales'), true)) {
                return $candidate;
            }
        }

        return 'ar';
    }
}
