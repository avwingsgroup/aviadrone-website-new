<div class="space-y-5">
    <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Collection">
        @foreach (\App\Livewire\Admin\MediaLibrary::COLLECTIONS as $key => $label)
            <button type="button" wire:click="$set('collection', '{{ $key }}')"
                    @class(['rounded-full border px-3 py-1 text-xs font-semibold transition',
                        'border-navy-700 bg-navy-700 text-white' => $collection === $key,
                        'border-slate-300 bg-white text-slate-600 hover:border-slate-400' => $collection !== $key])>
                {{ $label }} ({{ $counts[$key] ?? 0 }})
            </button>
        @endforeach
    </div>

    <form wire:submit="save" class="a-card p-5" novalidate>
        <h2 class="font-semibold text-slate-900">Upload an image</h2>
        <p class="mt-0.5 text-sm text-slate-500">
            JPG, PNG or WebP up to 12 MB. AVIF and WebP versions in several sizes are generated automatically.
            @if ($collection === 'gallery') Gallery images appear on the Operational Experience page. @else Library images can be chosen for services, industries, technology, experience and SEO. @endif
            Only upload photos you own or are licensed to use.
        </p>

        <div class="mt-4 grid gap-4 md:grid-cols-[14rem_1fr]">
            <label for="upload" class="relative grid aspect-[4/3] cursor-pointer place-items-center overflow-hidden rounded-lg border-2 border-dashed border-slate-300 bg-slate-50 text-center text-sm text-slate-500 hover:border-navy-500">
                @if ($upload && ! $errors->has('upload'))
                    <img src="{{ $upload->temporaryUrl() }}" alt="" class="absolute inset-0 h-full w-full object-cover">
                @else
                    <span class="p-4">@svg('lucide-image-up', 'mx-auto mb-2 size-8 text-slate-400') Choose image</span>
                @endif
                <span wire:loading.flex wire:target="upload" class="absolute inset-0 items-center justify-center bg-white/80 text-xs font-semibold">Uploading…</span>
                <input id="upload" type="file" wire:model="upload" accept="image/jpeg,image/png,image/webp" class="sr-only">
            </label>

            <div class="space-y-4">
                @error('upload') <p class="a-error !mt-0">{{ $message }}</p> @enderror
                <div>
                    <label for="uploadAlt" class="a-label">Alt text (English) <span class="text-rose-500">*</span></label>
                    <input id="uploadAlt" type="text" wire:model="uploadAlt" class="a-input" placeholder="Describe what the image shows">
                    @error('uploadAlt') <p class="a-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="uploadCaption" class="a-label">Caption (English)</label>
                    <input id="uploadCaption" type="text" wire:model="uploadCaption" class="a-input">
                    @error('uploadCaption') <p class="a-error">{{ $message }}</p> @enderror
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" wire:model="uploadTransparent" class="rounded border-slate-300 text-navy-700">
                    Keep transparency (PNG cut-out, e.g. a platform on a transparent background)
                </label>
                <button type="submit" class="a-btn-primary" wire:loading.attr="disabled" wire:target="save,upload">
                    <span wire:loading.remove wire:target="save">@svg('lucide-upload', 'inline size-4') Upload</span>
                    <span wire:loading wire:target="save">Processing…</span>
                </button>
            </div>
        </div>
    </form>

    @if ($items->isEmpty())
        <p class="a-card px-5 py-12 text-center text-sm text-slate-500">No images in this collection yet.</p>
    @else
        <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
            @foreach ($items as $item)
                @php($name = pathinfo($item->path, PATHINFO_FILENAME))
                <li wire:key="media-{{ $item->id }}" @class(['a-card overflow-hidden', 'opacity-60' => ! $item->is_active])>
                    <div class="relative aspect-[4/3] bg-slate-100">
                        <x-img :name="$name" :alt="$item->t('alt', 'en')" sizes="320px" class="block h-full w-full" img-class="h-full w-full object-cover" />
                        @if (! $item->is_active) <span class="absolute left-2 top-2 rounded bg-slate-900/80 px-2 py-0.5 text-[11px] font-semibold text-white">Hidden</span> @endif
                    </div>

                    @if ($edit === $item->id)
                        <form wire:submit="update" class="space-y-3 p-4" x-data="{ lang: 'en' }" novalidate>
                            @include('livewire.admin.partials.locale-tabs')
                            @include('livewire.admin.partials.field', ['name' => 'alt', 'f' => ['label' => 'Alt text', 'translatable' => true, 'required' => true]])
                            @include('livewire.admin.partials.field', ['name' => 'caption', 'f' => ['label' => 'Caption', 'translatable' => true]])
                            <div class="flex justify-end gap-2">
                                <button type="button" wire:click="cancel" class="a-btn-secondary !px-3 !py-1.5">Cancel</button>
                                <button type="submit" class="a-btn-primary !px-3 !py-1.5">Save</button>
                            </div>
                        </form>
                    @else
                        <div class="space-y-1 p-4">
                            <p class="line-clamp-1 text-sm font-semibold text-slate-900">{{ $item->t('caption', 'en') ?: $item->t('alt', 'en') }}</p>
                            <p class="line-clamp-2 text-xs text-slate-500">{{ $item->t('alt', 'en') }}</p>
                            <p class="font-mono text-[11px] text-slate-400">{{ $name }} · {{ $item->width }}×{{ $item->height }}</p>
                        </div>
                        <div class="flex items-center gap-1 border-t border-slate-100 px-2 py-1.5">
                            <button type="button" wire:click="move({{ $item->id }}, -1)" @disabled($loop->first) class="rounded p-1.5 text-slate-400 hover:bg-slate-100 disabled:invisible" aria-label="Move earlier">@svg('lucide-arrow-left', 'size-4')</button>
                            <button type="button" wire:click="move({{ $item->id }}, 1)" @disabled($loop->last) class="rounded p-1.5 text-slate-400 hover:bg-slate-100 disabled:invisible" aria-label="Move later">@svg('lucide-arrow-right', 'size-4')</button>
                            <span class="flex-1"></span>
                            <button type="button" wire:click="toggle({{ $item->id }})" class="rounded p-1.5 text-slate-400 hover:bg-slate-100" title="{{ $item->is_active ? 'Hide' : 'Show' }}">@svg($item->is_active ? 'lucide-eye' : 'lucide-eye-off', 'size-4')</button>
                            <button type="button" wire:click="startEdit({{ $item->id }})" class="rounded p-1.5 text-slate-400 hover:bg-slate-100" title="Edit text">@svg('lucide-pencil', 'size-4')</button>
                            @can('admin')
                                <button type="button" wire:click="delete({{ $item->id }})" wire:confirm="Remove this image?" class="rounded p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600" title="Delete">@svg('lucide-trash-2', 'size-4')</button>
                            @endcan
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</div>
