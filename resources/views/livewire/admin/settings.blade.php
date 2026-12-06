<form wire:submit="save" class="max-w-4xl space-y-6" novalidate>
    @php($hints = [
        'inquiry_email' => 'Contact form notifications are sent here. Separate several addresses with commas.',
        'whatsapp' => 'Used for the WhatsApp button in the call-to-action band. Leave empty to hide it.',
        'linkedin_url' => 'Social links appear in the footer only when filled in.',
        'google_analytics_id' => 'Tracking is only output in the production environment.',
        'google_site_verification' => 'From Search Console › Settings › Ownership verification › HTML tag.',
    ])
    @foreach ($groups as $heading => $keys)
        <section class="a-card" aria-labelledby="g-{{ $loop->index }}">
            <h2 id="g-{{ $loop->index }}" class="border-b border-slate-200 px-5 py-4 font-semibold text-slate-900">{{ $heading }}</h2>
            <div class="grid gap-5 p-5 sm:grid-cols-2">
                @foreach ($keys as $key)
                    @php($field = \App\Models\Setting::FIELDS[$key])
                    <div @class(['sm:col-span-2' => $key === 'inquiry_email'])>
                        <label for="s-{{ $key }}" class="a-label">{{ $field['label'] }}</label>
                        <input id="s-{{ $key }}" type="{{ $field['type'] === 'url' ? 'url' : ($field['type'] === 'email' ? 'email' : 'text') }}"
                               wire:model="values.{{ $key }}" class="a-input" @if ($field['type'] === 'url') placeholder="https://" @endif
                               @error("values.$key") aria-invalid="true" @enderror>
                        @error("values.$key") <p class="a-error">{{ $message }}</p> @enderror
                        @isset($hints[$key]) <p class="mt-1 text-xs text-slate-500">{{ $hints[$key] }}</p> @endisset
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach

    <div class="flex justify-end">
        <button type="submit" class="a-btn-primary" wire:loading.attr="disabled" wire:target="save">@svg('lucide-save', 'size-4') Save settings</button>
    </div>
</form>
