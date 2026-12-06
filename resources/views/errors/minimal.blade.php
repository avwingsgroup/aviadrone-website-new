@php
    $segment = request()->segment(1);
    $locale = is_string($segment) && array_key_exists($segment, config('site.locales')) ? $segment : 'en';
    app()->setLocale($locale);
    $code = (string) ($code ?? (isset($exception) && method_exists($exception, 'getStatusCode') ? $exception->getStatusCode() : 500));
    if (! \Illuminate\Support\Facades\Lang::has("site.errors.{$code}_title")) {
        $code = '500';
    }
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __("site.errors.{$code}_title") }} | Aviadrones & Energy</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #031423; color: #fff; font-family: 'DM Sans', system-ui, sans-serif; }
        main { max-width: 36rem; padding: 2rem; }
        p.code { letter-spacing: .3em; color: #9dbdf5; font-size: .85rem; }
        h1 { font-weight: 300; text-transform: uppercase; letter-spacing: .04em; font-size: 3rem; margin: .5rem 0 1rem; }
        a { color: #fff; }
    </style>
</head>
<body>
    <main>
        <img src="/images/brand/logo-white.png" alt="Aviadrones & Energy" width="160" height="55">
        <p class="code">ERR {{ $code }}</p>
        <h1>{{ __("site.errors.{$code}_title") }}</h1>
        <p>{{ __("site.errors.{$code}_body") }}</p>
        <p><a href="/">aviadrones.com</a></p>
    </main>
</body>
</html>
