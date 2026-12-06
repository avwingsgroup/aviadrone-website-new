<?php

use App\Support\Content;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;

if (! function_exists('content')) {
    function content(): Content
    {
        return app(Content::class);
    }
}

if (! function_exists('cms')) {
    /**
     * Editable page copy for the current locale (falls back to English).
     */
    function cms(string $key, string $default = ''): string
    {
        $block = content()->block($key);

        return $block ? (string) $block->t('value') : $default;
    }
}

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return content()->setting($key, $default);
    }
}

if (! function_exists('locales')) {
    /** @return array<string, array{name: string, native: string, hreflang: string, og: string, flag: string}> */
    function locales(): array
    {
        return config('site.locales');
    }
}

if (! function_exists('lroute')) {
    /**
     * Localized route URL. Defaults to the active locale.
     */
    function lroute(string $name, array $parameters = [], ?string $locale = null, bool $absolute = true): string
    {
        return route($name, ['locale' => $locale ?? app()->getLocale(), ...$parameters], $absolute);
    }
}

if (! function_exists('switch_locale_url')) {
    /**
     * The current page's URL in another locale.
     */
    function switch_locale_url(string $locale): string
    {
        $route = Route::current();

        if (! $route || ! $route->getName() || ! in_array('locale', $route->parameterNames(), true)) {
            return route('home', ['locale' => $locale]);
        }

        $parameters = array_map(
            fn ($value) => $value instanceof Model ? $value->getRouteKey() : $value,
            Arr::except($route->parameters(), ['locale'])
        );

        return route($route->getName(), ['locale' => $locale, ...$parameters]);
    }
}

if (! function_exists('tel_href')) {
    /** "tel:" link that keeps the number's digits exactly as supplied. */
    function tel_href(string $number): string
    {
        return 'tel:'.preg_replace('/[^\d+]/', '', $number);
    }
}

if (! function_exists('show_review_flags')) {
    function show_review_flags(): bool
    {
        return config('site.show_review_flags') || auth()->check();
    }
}
