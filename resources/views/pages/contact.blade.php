@php
    $offices = content()->offices();
    $pins = $offices->filter(fn ($o) => $o->latitude && $o->longitude)->map(fn ($o) => [
        'name' => $o->t('name'),
        'city' => $o->city.', '.$o->countryName(),
        'address' => $o->t('address'),
        'lat' => (float) $o->latitude,
        'lng' => (float) $o->longitude,
    ])->values();
@endphp
<x-layouts.app>
    <x-page-header :title="cms('header.contact.title')" :intro="cms('header.contact.intro')" :eyebrow="__('site.nav.contact')" />

    <section class="bg-mist-200 py-20 lg:py-28">
        <div class="container-site grid gap-12 lg:grid-cols-12 lg:gap-16">
            {{-- Form --}}
            <div class="lg:col-span-7">
                <x-section-heading :title="cms('contact.form.title')" :intro="cms('contact.form.intro')" />
                <div class="mt-10">
                    <livewire:contact-form :preselect="request()->query('service')" />
                </div>
            </div>

            {{-- Offices --}}
            <div class="lg:col-span-5">
                <x-section-heading :title="cms('contact.offices.title')" :intro="cms('contact.offices.intro')" />
                <div class="mt-10 space-y-4">
                    @foreach ($offices as $office)
                        <article class="hud-frame bg-white p-7 text-navy-700 sm:p-8" data-reveal data-reveal-delay="{{ $loop->index * 100 }}" aria-labelledby="office-{{ $office->id }}">
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <p class="font-mono text-[0.68rem] uppercase tracking-[0.2em] text-ink-soft">{{ $office->countryName() }}</p>
                                    <h3 id="office-{{ $office->id }}" class="mt-1 font-display text-2xl font-normal uppercase tracking-[0.06em] text-navy-900">{{ $office->city }}</h3>
                                </div>
                                <span class="font-mono text-xs text-ink-soft">{{ $office->country_code }}</span>
                            </div>
                            @if ($office->needs_review && show_review_flags())
                                <div class="mt-3 flex items-start gap-2 bg-beacon/15 p-3 text-xs leading-relaxed text-navy-900">
                                    <x-review-badge :label="__('site.labels.needs_confirmation')" />
                                    <span>{{ $office->review_note }}</span>
                                </div>
                            @endif

                            <dl class="mt-6 space-y-5 text-[0.95rem]">
                                @if ($office->t('address'))
                                    <div class="flex gap-4">
                                        <dt><x-lucide-map-pin class="mt-0.5 size-5 text-navy-500" aria-hidden="true" /><span class="sr-only">{{ __('site.labels.address') }}</span></dt>
                                        <dd class="leading-relaxed text-ink">{{ $office->t('address') }}</dd>
                                    </div>
                                @endif
                                @if ($office->phones)
                                    <div class="flex gap-4">
                                        <dt><x-lucide-phone class="mt-0.5 size-5 text-navy-500" aria-hidden="true" /><span class="sr-only">{{ __('site.labels.phones') }}</span></dt>
                                        <dd>
                                            <ul class="space-y-1">
                                                @foreach ($office->phones as $phone)
                                                    <li><a href="{{ tel_href($phone) }}" class="font-medium text-navy-800 hover:text-signal-600">{{ $phone }}</a></li>
                                                @endforeach
                                            </ul>
                                        </dd>
                                    </div>
                                @endif
                                @if ($office->emails)
                                    <div class="flex gap-4">
                                        <dt><x-lucide-mail class="mt-0.5 size-5 text-navy-500" aria-hidden="true" /><span class="sr-only">{{ __('site.labels.email') }}</span></dt>
                                        <dd>
                                            <ul class="space-y-1">
                                                @foreach ($office->emails as $email)
                                                    <li><a href="mailto:{{ $email }}" class="break-all font-medium text-navy-800 hover:text-signal-600">{{ $email }}</a></li>
                                                @endforeach
                                            </ul>
                                        </dd>
                                    </div>
                                @endif
                            </dl>

                            <div class="mt-7 flex flex-wrap gap-2">
                                @if ($phone = $office->phones[0] ?? null)
                                    <a href="{{ tel_href($phone) }}" class="inline-flex min-h-11 items-center gap-2 bg-navy-700 px-4 text-sm font-medium text-white hover:bg-navy-900"><x-lucide-phone-call class="size-4" aria-hidden="true" />{{ __('site.actions.call') }}</a>
                                @endif
                                @if ($wa = $office->whatsappNumber())
                                    <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center gap-2 border border-navy-900/15 px-4 text-sm font-medium text-navy-800 hover:border-navy-700"><x-lucide-message-circle class="size-4" aria-hidden="true" />{{ __('site.actions.whatsapp') }}</a>
                                @endif
                                @if ($email = $office->emails[0] ?? setting('primary_email'))
                                    <a href="mailto:{{ $email }}" class="inline-flex min-h-11 items-center gap-2 border border-navy-900/15 px-4 text-sm font-medium text-navy-800 hover:border-navy-700"><x-lucide-mail class="size-4" aria-hidden="true" />{{ __('site.actions.email') }}</a>
                                @endif
                                @if ($office->latitude)
                                    <a href="https://www.openstreetmap.org/?mlat={{ $office->latitude }}&mlon={{ $office->longitude }}#map=15/{{ $office->latitude }}/{{ $office->longitude }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center gap-2 px-2 text-sm font-medium text-navy-700 hover:text-signal-600"><x-lucide-map class="size-4" aria-hidden="true" />{{ __('site.contact.open_in_maps') }}</a>
                                @endif
                            </div>
                        </article>
                    @endforeach

                    <div class="bg-navy-900 p-7 text-white sm:p-8">
                        <p class="eyebrow text-signal-300">{{ __('site.labels.website') }}</p>
                        <p class="mt-3 font-display text-2xl uppercase tracking-[0.06em]">aviadrones.com</p>
                        <ul class="mt-4 space-y-1 text-white/75">
                            @foreach (array_filter([setting('primary_email'), setting('secondary_email')]) as $email)
                                <li><a href="mailto:{{ $email }}" class="hover:text-white">{{ $email }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Map --}}
    @if ($pins->isNotEmpty())
        <section class="relative bg-navy-950" aria-labelledby="map-title">
            <h2 id="map-title" class="sr-only">{{ __('site.contact.map_title') }}</h2>
            <div x-data="officeMap(@js($pins), @js(config('site.map')))" class="relative h-[28rem] lg:h-[34rem]">
                <div x-ref="canvas" class="absolute inset-0 z-0" role="region" aria-label="{{ __('site.contact.map_title') }}"></div>
                <div x-show="! loaded && ! failed" class="absolute inset-0 grid place-items-center bg-navy-950 bg-topo font-mono text-xs uppercase tracking-[0.2em] text-white/60">{{ __('site.contact.map_loading') }}</div>
                <div x-cloak x-show="failed" class="absolute inset-0 grid place-items-center bg-navy-950 text-white/70">{{ __('site.contact.map_failed') }}</div>
            </div>
        </section>
    @endif
</x-layouts.app>
