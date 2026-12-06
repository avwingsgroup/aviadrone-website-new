@php
    $segment = request()->segment(1);
    if (is_string($segment) && array_key_exists($segment, config('site.locales'))) {
        app()->setLocale($segment);
    }
    app(\App\Services\Seo::class)->set(__("site.errors.{$code}_title"))->noindex = true;
@endphp
<x-layouts.app>
    <section class="relative isolate flex min-h-[80vh] items-center overflow-hidden bg-navy-950 pt-20 text-white">
        <div class="absolute inset-0 -z-10 bg-topo" aria-hidden="true"></div>
        <div class="absolute inset-0 -z-10 bg-grid-hud [mask-image:radial-gradient(ellipse_at_center,black,transparent_70%)]" aria-hidden="true"></div>
        <div class="container-site py-20">
            <p class="font-mono text-sm tracking-[0.3em] text-signal-300">ERR {{ $code }} · SIGNAL LOST</p>
            <h1 class="heading-display mt-6 text-6xl sm:text-7xl lg:text-8xl">{{ __("site.errors.{$code}_title") }}</h1>
            <p class="mt-6 max-w-xl text-lg text-white/70">{{ __("site.errors.{$code}_body") }}</p>
            <div class="mt-10 flex flex-wrap gap-3">
                <a href="{{ lroute('home') }}" class="btn-light">{{ __('site.actions.back_home') }}</a>
                <a href="{{ lroute('contact') }}" class="btn-outline-light">{{ __('site.actions.contact_us') }}</a>
            </div>
        </div>
    </section>
</x-layouts.app>
