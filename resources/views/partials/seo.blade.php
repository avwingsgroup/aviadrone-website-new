@php
    /** @var \App\Services\Seo $seo */
    $seo ??= app(\App\Services\Seo::class);
    $locale = app()->getLocale();
    $alternates = $seo->alternates();
@endphp
<title>{{ $seo->fullTitle() }}</title>
@if ($seo->description)
<meta name="description" content="{{ $seo->description }}">
@endif
<meta name="robots" content="{{ $seo->noindex ? 'noindex, nofollow' : 'index, follow, max-image-preview:large' }}">
<link rel="canonical" href="{{ $seo->canonical() }}">
@foreach ($alternates as $code => $url)
<link rel="alternate" hreflang="{{ locales()[$code]['hreflang'] }}" href="{{ $url }}">
@endforeach
@if ($alternates)
<link rel="alternate" hreflang="x-default" href="{{ $alternates[config('site.default_locale')] }}">
@endif

<meta property="og:type" content="{{ $seo->type }}">
<meta property="og:site_name" content="{{ $seo->brand() }}">
<meta property="og:title" content="{{ $seo->fullTitle() }}">
@if ($seo->description)
<meta property="og:description" content="{{ $seo->description }}">
@endif
<meta property="og:url" content="{{ $seo->canonical() }}">
<meta property="og:image" content="{{ $seo->ogImage() }}">
<meta property="og:locale" content="{{ locales()[$locale]['og'] ?? 'en_GB' }}">
@foreach (locales() as $code => $meta)
@if ($code !== $locale)
<meta property="og:locale:alternate" content="{{ $meta['og'] }}">
@endif
@endforeach

<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $seo->fullTitle() }}">
@if ($seo->description)
<meta name="twitter:description" content="{{ $seo->description }}">
@endif
<meta name="twitter:image" content="{{ $seo->ogImage() }}">

@if ($verification = setting('google_site_verification'))
<meta name="google-site-verification" content="{{ $verification }}">
@endif

@foreach ($seo->jsonLd() as $schema)
<script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endforeach
