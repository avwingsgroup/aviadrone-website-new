{{-- Five-stage operational model as an animated flight path. --}}
@props(['dark' => false])
@php($stages = content()->features('process'))
<div x-data="processFlow({{ $stages->count() }})" {{ $attributes->class(['relative']) }}>
    {{-- Waypoint track --}}
    <ol class="relative grid gap-6 md:grid-cols-5 md:gap-0" role="tablist" aria-label="{{ __('site.nav.operational_model') }}">
        {{-- dashed flight path behind the waypoints (desktop) --}}
        <svg class="pointer-events-none absolute left-[10%] right-[10%] top-10 hidden h-6 w-[80%] md:block" viewBox="0 0 800 24" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0 12 C 100 -6, 100 30, 200 12 S 300 -6, 400 12 S 500 30, 600 12 S 700 -6, 800 12" fill="none"
                  @class(['animate-dash', 'stroke-white/20' => $dark, 'stroke-navy-900/15' => ! $dark]) stroke-width="1.5" stroke-dasharray="6 8" vector-effect="non-scaling-stroke" />
        </svg>
        <div @class(['absolute left-[10%] top-[2.7rem] hidden h-0.5 md:block', 'bg-signal-400' => $dark, 'bg-navy-700' => ! $dark])
             :style="`width: ${Math.min(80, (active + progress) * 20)}%`" style="width: 0" aria-hidden="true"></div>

        @foreach ($stages as $stage)
            <li class="relative flex md:flex-col md:items-center md:text-center" role="presentation">
                <button type="button" role="tab" id="stage-tab-{{ $loop->index }}" aria-controls="stage-panel"
                        :aria-selected="active === {{ $loop->index }}" @click="select({{ $loop->index }})"
                        class="group flex items-center gap-5 text-left md:flex-col md:gap-4 md:text-center">
                    <span class="relative grid size-20 shrink-0 place-items-center rounded-full border-2 transition-all duration-500 ease-flight"
                          :class="active === {{ $loop->index }}
                                ? '{{ $dark ? 'border-signal-400 bg-signal-400 text-navy-950' : 'border-navy-700 bg-navy-700 text-white' }} scale-110'
                                : (active > {{ $loop->index }} ? '{{ $dark ? 'border-signal-400 text-signal-300 bg-navy-950' : 'border-navy-700 text-navy-700 bg-mist-100' }}' : '{{ $dark ? 'border-white/20 text-white/60 bg-navy-950' : 'border-navy-900/20 text-navy-900/60 bg-mist-100' }}')">
                        @svg('lucide-'.$stage->icon, 'size-7', ['aria-hidden' => 'true'])
                        <span class="absolute inset-0 rounded-full border-2 border-current opacity-0" :class="active === {{ $loop->index }} && auto && 'animate-pulse-ring'" aria-hidden="true"></span>
                    </span>
                    <span>
                        <span @class(['block font-mono text-[0.65rem] tracking-[0.2em]', 'text-white/50' => $dark, 'text-ink-soft' => ! $dark])>{{ __('site.labels.stage') }} {{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        <span @class(['mt-1 block font-display text-lg font-medium uppercase tracking-[0.1em]', 'text-white' => $dark, 'text-navy-900' => ! $dark])>{{ $stage->t('title') }}</span>
                    </span>
                </button>
            </li>
        @endforeach
    </ol>

    {{-- Active stage detail --}}
    <div id="stage-panel" role="tabpanel" :aria-labelledby="`stage-tab-${active}`" aria-live="polite"
         @class(['relative mt-12 grid gap-6 overflow-hidden p-8 sm:p-10 md:grid-cols-12', 'bg-white/5 text-white' => $dark, 'bg-white text-ink' => ! $dark])>
        @foreach ($stages as $stage)
            <div x-show="active === {{ $loop->index }}" @if (! $loop->first) x-cloak @endif
                 x-transition:enter="transition duration-500 ease-flight" x-transition:enter-start="opacity-0 translate-y-3" x-transition:enter-end="opacity-100 translate-y-0"
                 class="md:col-span-12 md:grid md:grid-cols-12 md:items-center md:gap-6">
                <span @class(['font-display text-7xl font-light leading-none md:col-span-2', 'text-signal-400' => $dark, 'text-navy-700' => ! $dark]) aria-hidden="true">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                <h3 @class(['mt-4 font-display text-3xl font-light uppercase tracking-[0.06em] md:col-span-4 md:mt-0', 'text-white' => $dark, 'text-navy-900' => ! $dark])>{{ $stage->t('title') }}</h3>
                <p @class(['mt-4 text-lg leading-relaxed md:col-span-6 md:mt-0', 'text-white/70' => $dark, 'text-ink-soft' => ! $dark])>{{ $stage->t('description') }}</p>
            </div>
        @endforeach
        <div class="absolute inset-x-0 bottom-0 h-0.5 bg-current opacity-10" aria-hidden="true"></div>
        <div @class(['absolute bottom-0 left-0 h-0.5', 'bg-signal-400' => $dark, 'bg-navy-700' => ! $dark]) :style="`width: ${progress * 100}%`" x-show="auto" aria-hidden="true"></div>
    </div>
</div>
