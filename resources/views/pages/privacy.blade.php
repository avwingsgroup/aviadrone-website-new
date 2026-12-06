<x-layouts.app>
    <x-page-header :title="__('site.privacy.title')" :intro="__('site.privacy.intro')" />

    <section class="bg-mist-100 py-20 lg:py-28">
        <div class="container-site">
            <div class="max-w-3xl space-y-12">
                @foreach (__('site.privacy.sections') as [$heading, $body])
                    <div>
                        <h2 class="heading-display text-[1.125rem] text-navy-900">{{ $heading }}</h2>
                        <p class="mt-4 text-lg leading-relaxed text-ink-soft">{{ $body }}</p>
                    </div>
                @endforeach
                <p class="border-t border-navy-900/10 pt-8 text-ink-soft">
                    {!! __('site.privacy.contact', ['email' => '<a href="mailto:'.e(setting('primary_email', 'info@aviadrones.com')).'" class="text-navy-700 underline">'.e(setting('primary_email', 'info@aviadrones.com')).'</a>']) !!}
                </p>
            </div>
        </div>
    </section>
</x-layouts.app>
