<div class="space-y-4">
    <p class="max-w-3xl text-sm text-slate-600">
        Search titles and descriptions for each page, in every language. Service pages have their own SEO fields under
        <a href="{{ route('admin.services') }}" wire:navigate class="font-medium text-navy-600 hover:underline">Services</a>.
        Canonical URLs, hreflang alternates, the XML sitemap and structured data are generated automatically.
    </p>

    <div class="a-card divide-y divide-slate-100">
        @foreach (\App\Livewire\Admin\SeoManager::PAGES as $key => [$label, $route])
            @php($meta = $metas[$key] ?? null)
            <div wire:key="seo-{{ $key }}">
                @if ($edit === $key)
                    <form wire:submit="save" class="space-y-4 bg-slate-50/50 p-5" x-data="{ lang: 'en' }" novalidate>
                        <p class="font-semibold text-slate-900">{{ $label }}</p>
                        @include('livewire.admin.partials.locale-tabs')

                        @foreach (array_keys(locales()) as $code)
                            <div x-show="lang === '{{ $code }}'" @if (! $loop->first) x-cloak @endif class="space-y-4"
                                 x-data="{ get t() { return $wire.form.title['{{ $code }}'] || $wire.form.title.en || '' }, get d() { return $wire.form.description['{{ $code }}'] || $wire.form.description.en || '' } }">
                                <div>
                                    <label for="seo-title-{{ $code }}" class="a-label flex justify-between">
                                        <span>Title ({{ strtoupper($code) }})@if ($code === 'en') <span class="text-rose-500">*</span>@endif</span>
                                        <span class="font-normal normal-case" :class="($wire.form.title['{{ $code }}'] || '').length > 65 ? 'text-amber-600' : 'text-slate-400'" x-text="($wire.form.title['{{ $code }}'] || '').length + ' / 60'"></span>
                                    </label>
                                    <input id="seo-title-{{ $code }}" type="text" lang="{{ $code }}" wire:model="form.title.{{ $code }}" class="a-input">
                                    @error("form.title.{$code}") <p class="a-error">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="seo-desc-{{ $code }}" class="a-label flex justify-between">
                                        <span>Description ({{ strtoupper($code) }})@if ($code === 'en') <span class="text-rose-500">*</span>@endif</span>
                                        <span class="font-normal normal-case" :class="($wire.form.description['{{ $code }}'] || '').length > 165 ? 'text-amber-600' : 'text-slate-400'" x-text="($wire.form.description['{{ $code }}'] || '').length + ' / 160'"></span>
                                    </label>
                                    <textarea id="seo-desc-{{ $code }}" rows="3" lang="{{ $code }}" wire:model="form.description.{{ $code }}" class="a-input"></textarea>
                                    @error("form.description.{$code}") <p class="a-error">{{ $message }}</p> @enderror
                                </div>
                                <div class="rounded-lg border border-slate-200 bg-white p-4" aria-label="Search result preview">
                                    <p class="text-xs text-slate-500">Search preview</p>
                                    <p class="mt-1 truncate text-xs text-emerald-800">{{ route($route, ['locale' => $code]) }}</p>
                                    <p class="truncate text-lg text-[#1a0dab]" x-text="t.includes('Aviadrones') ? t : t + @js(' | '.config('site.title_suffix'))"></p>
                                    <p class="line-clamp-2 text-sm text-slate-600" x-text="d"></p>
                                </div>
                            </div>
                        @endforeach

                        <div class="grid gap-4 sm:grid-cols-2">
                            @include('livewire.admin.partials.field', ['name' => 'og_image', 'f' => ['label' => 'Social sharing image', 'type' => 'image', 'hint' => 'Optional. Defaults to the page image. Landscape images around 1200×630 work best.']])
                            @include('livewire.admin.partials.field', ['name' => 'noindex', 'f' => ['label' => 'Hide from search engines (noindex)', 'type' => 'checkbox', 'hint' => 'Also removes the page from the XML sitemap.']])
                        </div>

                        <div class="flex justify-end gap-2">
                            <button type="button" wire:click="cancel" class="a-btn-secondary">Cancel</button>
                            <button type="submit" class="a-btn-primary" wire:loading.attr="disabled" wire:target="save">Save</button>
                        </div>
                    </form>
                @else
                    <button type="button" wire:click="startEdit('{{ $key }}')" class="group flex w-full items-start gap-4 p-4 text-left hover:bg-slate-50">
                        <span class="w-40 shrink-0 text-sm font-semibold text-slate-900">{{ $label }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm text-[#1a0dab]">{{ $meta?->t('title', 'en') ?: 'Not set' }}</span>
                            <span class="line-clamp-2 block text-xs text-slate-500">{{ $meta?->t('description', 'en') }}</span>
                        </span>
                        @if ($meta?->noindex)
                            <span class="shrink-0 rounded-full bg-slate-200 px-2 py-0.5 text-[11px] font-semibold text-slate-700">noindex</span>
                        @endif
                        @svg('lucide-pencil', 'mt-0.5 size-4 shrink-0 text-slate-300 group-hover:text-navy-600')
                    </button>
                @endif
            </div>
        @endforeach
    </div>
</div>
