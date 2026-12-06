<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the {locale} URL prefix: sets the app locale, makes it the default
 * for route() calls and remembers it in a cookie for the next visit to "/".
 */
class SetLocale
{
    public const COOKIE = 'site_locale';

    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();
        $locale = $route?->parameter('locale');

        if (! is_string($locale) || ! array_key_exists($locale, config('site.locales'))) {
            abort(404);
        }

        App::setLocale($locale);
        Carbon::setLocale($locale);
        URL::defaults(['locale' => $locale]);
        $route->forgetParameter('locale');

        $response = $next($request);

        $response->headers->set('Content-Language', $locale);

        if ($request->cookie(self::COOKIE) !== $locale) {
            $response->headers->setCookie(cookie()->forever(self::COOKIE, $locale, httpOnly: true));
        }

        return $response;
    }

    /**
     * Best locale for a visitor without a prefix: cookie, then browser, then default.
     */
    public static function preferred(Request $request): string
    {
        $supported = array_keys(config('site.locales'));
        $cookie = $request->cookie(self::COOKIE);

        if (is_string($cookie) && in_array($cookie, $supported, true)) {
            return $cookie;
        }

        $browser = $request->getPreferredLanguage($supported);

        return in_array($browser, $supported, true) ? $browser : config('site.default_locale');
    }
}
