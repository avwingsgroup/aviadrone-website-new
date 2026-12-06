<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleRedirectController extends Controller
{
    /**
     * "/" → the visitor's preferred language (temporary: varies per visitor).
     */
    public function root(Request $request): RedirectResponse
    {
        return redirect()->to('/'.SetLocale::preferred($request), 302)
            ->header('Vary', 'Accept-Language, Cookie');
    }

    /**
     * Un-prefixed legacy paths such as /about or /services/x → /en/about (permanent).
     */
    public function legacy(Request $request, string $path): RedirectResponse
    {
        $query = $request->getQueryString();

        return redirect()->to('/'.config('site.default_locale').'/'.$path.($query ? '?'.$query : ''), 301);
    }
}
