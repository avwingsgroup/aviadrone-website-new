@props([
    'title',
    'intro' => null,
    'eyebrow' => null,
    'image' => null,
])
@php($seo = app(\App\Services\Seo::class))
<section class="relative isolate overflow-hidden bg-navy-950 pb-16 pt-36 text-white sm:pb-20 sm:pt-44 lg:pb-24">
    <div class="absolute inset-0 -z-10 bg-topo" aria-hidden="true"></div>
    <div class="absolute inset-0 -z-10 bg-grid-hud [mask-image:linear-gradient(to_bottom,black,transparent)]" aria-hidden="true"></div>
    @if ($image)
        <div class="absolute inset-y-0 right-0 -z-10 hidden w-1/2 lg:block" aria-hidden="true">
            <x-img :name="$image" sizes="50vw" :priority="true" class="block h-full w-full" img-class="h-full w-full object-cover opacity-40 mix-blend-luminosity" />
            <div class="absolute inset-0 bg-gradient-to-r from-navy-950 via-navy-950/70 to-transparent"></div>
        </div>
    @endif

    <div class="container-site">
        @if (count($seo->breadcrumbs) > 1)
            <nav aria-label="{{ __('site.nav.breadcrumb') }}" class="mb-8">
                <ol class="flex flex-wrap items-center gap-2 font-mono text-[0.7rem] uppercase tracking-[0.18em] text-white/50">
                    @foreach ($seo->breadcrumbs as $crumb)
                        <li class="flex items-center gap-2">
                            @if (! $loop->last)
                                <a href="{{ $crumb['url'] }}" class="transition-colors hover:text-white">{{ $crumb['name'] }}</a>
                                <x-lucide-chevron-right class="size-3" aria-hidden="true" />
                            @else
                                <span aria-current="page" class="text-white/80">{{ $crumb['name'] }}</span>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </nav>
        @endif

        <div class="max-w-4xl">
            @if ($eyebrow)
                <p class="eyebrow text-signal-300">{{ $eyebrow }}</p>
            @endif
            <h1 class="heading-display mt-4 text-balance text-4xl sm:text-6xl lg:text-7xl">{{ $title }}</h1>
            @if ($intro)
                <p class="mt-6 max-w-2xl text-lg leading-relaxed text-white/70 sm:text-xl">{{ $intro }}</p>
            @endif
            {{ $slot }}
        </div>
    </div>

    {{-- coordinate rule --}}
    <div class="container-site mt-14" aria-hidden="true">
        <div class="flex items-center gap-4 font-mono text-[0.65rem] uppercase tracking-[0.2em] text-white/35">
            <span>04°49′N 007°02′E</span>
            <span class="h-px flex-1 bg-gradient-to-r from-white/25 via-white/10 to-transparent"></span>
            <span>04°03′N 009°42′E</span>
        </div>
    </div>
</section>
