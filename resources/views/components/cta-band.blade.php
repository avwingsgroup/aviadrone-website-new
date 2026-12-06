@props(['title' => null, 'body' => null])
<section class="relative isolate overflow-hidden bg-navy-800 text-white">
    <div class="absolute inset-0 -z-10 bg-topo" aria-hidden="true"></div>
    <div class="container-site grid items-center gap-10 py-16 lg:grid-cols-12 lg:py-24">
        <div class="lg:col-span-7" data-reveal>
            <h2 class="heading-display text-balance text-[1.35rem] sm:text-[1.8rem] lg:text-[2.25rem]">{{ $title ?? cms('cta.title') }}</h2>
            <p class="mt-6 max-w-2xl text-lg leading-relaxed text-white/70">{{ $body ?? cms('cta.body') }}</p>
        </div>
        <div class="flex flex-col gap-3 sm:flex-row lg:col-span-5 lg:justify-end" data-reveal data-reveal-delay="120">
            <a href="{{ lroute('contact') }}" class="btn-light">
                {{ __('site.actions.request_consultation') }}
                <x-lucide-arrow-right class="size-4" aria-hidden="true" />
            </a>
            @php($wa = setting('whatsapp'))
            @if ($wa)
                <a href="https://wa.me/{{ preg_replace('/\D+/', '', $wa) }}" target="_blank" rel="noopener" class="btn-outline-light">
                    <x-lucide-message-circle class="size-4" aria-hidden="true" />
                    {{ __('site.actions.whatsapp') }}
                </a>
            @endif
        </div>
    </div>
</section>
