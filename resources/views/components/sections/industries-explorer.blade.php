{{-- Interactive industry explorer (tabs on desktop, stacked on mobile). --}}
@php($industries = content()->industries())
<div x-data="{ active: 0 }" class="grid gap-10 lg:grid-cols-12 lg:gap-16">
    <div class="lg:col-span-5">
        <div role="tablist" aria-orientation="vertical" aria-label="{{ __('site.nav.industries') }}" class="hidden border-t border-white/10 lg:block"
             @keydown.arrow-down.prevent="active = (active + 1) % {{ $industries->count() }}; $nextTick(() => $el.querySelectorAll('[role=tab]')[active].focus())"
             @keydown.arrow-up.prevent="active = (active + {{ $industries->count() - 1 }}) % {{ $industries->count() }}; $nextTick(() => $el.querySelectorAll('[role=tab]')[active].focus())">
            @foreach ($industries as $industry)
                <button type="button" role="tab" id="industry-tab-{{ $industry->slug }}" aria-controls="industry-panel-{{ $industry->slug }}"
                        :aria-selected="active === {{ $loop->index }}" :tabindex="active === {{ $loop->index }} ? 0 : -1"
                        @click="active = {{ $loop->index }}" @mouseenter="active = {{ $loop->index }}"
                        class="group flex w-full items-center gap-5 border-b border-white/10 py-5 text-left transition-colors"
                        :class="active === {{ $loop->index }} ? 'text-white' : 'text-white/45 hover:text-white/80'">
                    <span class="font-mono text-xs tabular-nums tracking-[0.2em]" aria-hidden="true">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                    <span class="flex-1 font-display text-2xl font-light uppercase tracking-[0.06em] xl:text-3xl">{{ $industry->t('title') }}</span>
                    <x-lucide-arrow-right class="size-5 transition-all duration-500" ::class="active === {{ $loop->index }} ? 'translate-x-0 opacity-100' : '-translate-x-3 opacity-0'" aria-hidden="true" />
                </button>
            @endforeach
        </div>
    </div>

    <div class="lg:col-span-7">
        @foreach ($industries as $industry)
            <article id="industry-panel-{{ $industry->slug }}" role="tabpanel" aria-labelledby="industry-tab-{{ $industry->slug }}"
                     class="lg:[&:not(.is-active)]:hidden {{ $loop->first ? 'is-active' : '' }} mb-10 lg:mb-0"
                     :class="{ 'is-active': active === {{ $loop->index }} }">
                <div class="relative aspect-[16/9] overflow-hidden bg-navy-900">
                    @if ($industry->image)
                        <x-img :name="$industry->image" :alt="$industry->t('title')" sizes="(min-width: 1024px) 55vw, 100vw" class="block h-full w-full" img-class="h-full w-full object-cover" />
                    @else
                        <div class="h-full w-full bg-navy-800 bg-topo" aria-hidden="true"></div>
                    @endif
                    <div class="absolute inset-0 bg-gradient-to-t from-navy-950 via-navy-950/20 to-transparent" aria-hidden="true"></div>
                    <div class="absolute bottom-0 left-0 p-6 sm:p-8">
                        <span class="grid size-12 place-items-center bg-white text-navy-800" aria-hidden="true">@svg('lucide-'.$industry->icon, 'size-6')</span>
                        <h3 class="mt-4 font-display text-3xl font-light uppercase tracking-[0.06em] text-white lg:hidden">{{ $industry->t('title') }}</h3>
                    </div>
                </div>
                <p class="mt-6 text-lg leading-relaxed text-white/80">{{ $industry->t('summary') }}</p>
                <ul class="mt-6 grid gap-x-8 gap-y-3 sm:grid-cols-2" role="list">
                    @foreach (array_slice((array) $industry->t('applications'), 0, 6) as $application)
                        <li class="flex gap-3 text-[0.95rem] leading-snug text-white/70">
                            <span class="mt-2 size-1.5 shrink-0 bg-signal-400" aria-hidden="true"></span>{{ $application }}
                        </li>
                    @endforeach
                </ul>
                <a href="{{ lroute('industries') }}#{{ $industry->slug }}" class="mt-8 inline-flex items-center gap-2 font-display text-sm font-medium uppercase tracking-[0.16em] text-signal-300 hover:text-white">
                    {{ __('site.actions.learn_more') }} <span class="sr-only">— {{ $industry->t('title') }}</span>
                    <x-lucide-arrow-right class="size-4" aria-hidden="true" />
                </a>
            </article>
        @endforeach
    </div>
</div>
