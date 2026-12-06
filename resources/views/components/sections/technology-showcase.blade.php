@php
    $technologies = content()->technologies();
    $platforms = $technologies->where('category', 'platform');
    $systems = $technologies->where('category', '!=', 'platform');
@endphp
<div {{ $attributes }}>
    <h3 class="sr-only">{{ __('site.labels.platforms') }}</h3>
    <ul class="grid gap-px bg-navy-900/10 md:grid-cols-3" role="list">
        @foreach ($platforms as $platform)
            <li class="group relative flex flex-col bg-white p-6 sm:p-8" data-reveal data-reveal-delay="{{ $loop->index * 90 }}">
                <div class="flex h-44 items-center justify-center sm:h-52">
                    <x-img :name="$platform->image" :alt="$platform->t('title')" class="block" img-class="max-h-40 w-auto object-contain transition-transform duration-700 ease-flight group-hover:-translate-y-2 group-hover:scale-105 sm:max-h-48" />
                </div>
                <div class="mt-6 flex items-center gap-3 text-navy-600">
                    @svg('lucide-'.$platform->icon, 'size-5', ['aria-hidden' => 'true'])
                    <h4 class="font-display text-2xl font-normal uppercase tracking-[0.04em] text-navy-900">{{ $platform->t('title') }}</h4>
                </div>
                <p class="mt-3 leading-relaxed text-ink-soft">{{ $platform->t('description') }}</p>
                @if ($specs = (array) $platform->t('specs'))
                    <ul class="mt-5 flex flex-wrap gap-2" aria-label="{{ __('site.labels.key_points') }}">
                        @foreach ($specs as $spec)
                            <li class="border border-navy-900/15 px-2.5 py-1 font-mono text-[0.68rem] uppercase tracking-[0.08em] text-ink-soft">{{ $spec }}</li>
                        @endforeach
                    </ul>
                @endif
            </li>
        @endforeach
    </ul>

    <h3 class="sr-only">{{ __('site.labels.systems') }}</h3>
    <ul class="mt-px grid gap-px bg-navy-900/10 sm:grid-cols-2 lg:grid-cols-4" role="list">
        @foreach ($systems as $system)
            <li class="bg-mist-100 p-6 sm:p-8" data-reveal data-reveal-delay="{{ $loop->index * 80 }}">
                @svg('lucide-'.$system->icon, 'size-7 text-navy-600', ['aria-hidden' => 'true'])
                <h4 class="mt-5 font-display text-xl font-medium uppercase leading-tight tracking-[0.06em] text-navy-900">{{ $system->t('title') }}</h4>
                <p class="mt-3 text-[0.95rem] leading-relaxed text-ink-soft">{{ $system->t('description') }}</p>
                @if ($specs = (array) $system->t('specs'))
                    <ul class="mt-4 space-y-1.5 text-sm text-ink-soft" aria-label="{{ __('site.labels.key_points') }}">
                        @foreach ($specs as $spec)
                            <li class="flex items-center gap-2"><span class="size-1 bg-navy-500" aria-hidden="true"></span>{{ $spec }}</li>
                        @endforeach
                    </ul>
                @endif
            </li>
        @endforeach
    </ul>
</div>
