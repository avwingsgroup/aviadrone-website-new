<x-layouts.app>
    <x-page-header :title="$service->t('title')" :intro="$service->t('summary')" :eyebrow="__('site.labels.service').' '.str_pad($service->sort_order + 1, 2, '0', STR_PAD_LEFT)" :image="$service->image" />

    <section class="bg-mist-100 py-20 lg:py-28">
        <div class="container-site grid gap-14 lg:grid-cols-12 lg:gap-16">
            <div class="lg:col-span-8">
                <div class="prose-site text-lg" data-reveal>
                    @foreach (preg_split('/\n\s*\n/', $service->t('description')) as $paragraph)
                        <p>{{ $paragraph }}</p>
                    @endforeach
                </div>

                @if ($service->image)
                    <figure class="hud-frame mt-12 text-navy-700" data-reveal>
                        <x-img :name="$service->image" :alt="$service->t('title')" sizes="(min-width: 1024px) 60vw, 100vw" class="block aspect-[16/9] overflow-hidden" img-class="h-full w-full object-cover" />
                    </figure>
                @endif

                @if ($applications = (array) $service->t('applications'))
                    <div class="mt-16">
                        <h2 class="heading-display text-[1.35rem] text-navy-900" data-reveal>{{ __('site.labels.applications') }}</h2>
                        <ol class="mt-8 grid gap-px bg-navy-900/10 sm:grid-cols-2">
                            @foreach ($applications as $application)
                                <li class="flex gap-5 bg-mist-100 p-6" data-reveal data-reveal-delay="{{ ($loop->index % 2) * 80 }}">
                                    <span class="font-mono text-xs tabular-nums text-signal-600">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                    <span class="leading-snug text-ink">{{ $application }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                @endif

                @if ($service->t('industry_relevance'))
                    <div class="mt-16 border-l-2 border-navy-700 bg-white p-8 sm:p-10" data-reveal>
                        <h2 class="eyebrow text-signal-600">{{ __('site.labels.industry_relevance') }}</h2>
                        <p class="mt-4 text-lg leading-relaxed text-ink-soft">{{ $service->t('industry_relevance') }}</p>
                        <a href="{{ lroute('industries') }}" class="link-arrow mt-6">{{ __('site.actions.view_all_industries') }} <x-lucide-arrow-right class="size-4" aria-hidden="true" /></a>
                    </div>
                @endif
            </div>

            {{-- Consultation aside --}}
            <aside class="lg:col-span-4">
                <div class="sticky top-28 space-y-4">
                    <div class="bg-navy-900 bg-topo p-8 text-white">
                        <span class="grid size-12 place-items-center bg-white text-navy-800" aria-hidden="true">@svg('lucide-'.$service->icon, 'size-6')</span>
                        <h2 class="mt-6 font-display text-3xl font-light uppercase leading-tight tracking-[0.04em]">{{ cms('contact.form.title') }}</h2>
                        <p class="mt-3 leading-relaxed text-white/70">{{ cms('cta.body') }}</p>
                        <a href="{{ lroute('contact') }}?service={{ $service->slug }}" class="btn-light mt-8 w-full">{{ __('site.actions.request_consultation') }}</a>
                    </div>
                    @php($primary = content()->offices()->first())
                    @if ($primary)
                        <div class="bg-white p-6">
                            <p class="eyebrow text-ink-soft">{{ __('site.contact.direct') }}</p>
                            <ul class="mt-4 space-y-3 text-[0.95rem]">
                                @if ($phone = $primary->phones[0] ?? null)
                                    <li><a href="{{ tel_href($phone) }}" class="flex items-center gap-3 text-navy-800 hover:text-signal-600"><x-lucide-phone class="size-4" aria-hidden="true" />{{ $phone }}</a></li>
                                @endif
                                <li><a href="mailto:{{ setting('primary_email', 'info@aviadrones.com') }}" class="flex items-center gap-3 text-navy-800 hover:text-signal-600"><x-lucide-mail class="size-4" aria-hidden="true" />{{ setting('primary_email', 'info@aviadrones.com') }}</a></li>
                                @if ($wa = setting('whatsapp'))
                                    <li><a href="https://wa.me/{{ preg_replace('/\D+/', '', $wa) }}" target="_blank" rel="noopener" class="flex items-center gap-3 text-navy-800 hover:text-signal-600"><x-lucide-message-circle class="size-4" aria-hidden="true" />{{ __('site.actions.chat_whatsapp') }}</a></li>
                                @endif
                            </ul>
                        </div>
                    @endif
                </div>
            </aside>
        </div>
    </section>

    {{-- Other services --}}
    <section class="border-t border-navy-900/10 bg-mist-200 py-20 lg:py-28" aria-labelledby="related-title">
        <div class="container-site">
            <div class="flex items-end justify-between gap-6">
                <h2 id="related-title" class="heading-display text-[1.35rem] text-navy-900 sm:text-[1.8rem]" data-reveal>{{ __('site.labels.related_services') }}</h2>
                <a href="{{ lroute('services.index') }}" class="link-arrow hidden sm:inline-flex">{{ __('site.actions.view_all_services') }} <x-lucide-arrow-right class="size-4" aria-hidden="true" /></a>
            </div>
            <x-sections.services-grid :services="$others->take(3)" class="mt-12" />
        </div>
    </section>

    <x-cta-band />
</x-layouts.app>
