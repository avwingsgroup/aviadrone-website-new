<div>
    @if ($sent)
        <div class="bg-white p-8 sm:p-12" role="status" aria-live="polite">
            <span class="grid size-14 place-items-center rounded-full bg-emerald-50 text-emerald-700" aria-hidden="true"><x-lucide-circle-check class="size-7" /></span>
            <h3 class="heading-display mt-6 text-[1.125rem] text-navy-900 sm:text-[1.35rem]">{{ __('site.contact.success_title') }}</h3>
            <p class="mt-4 max-w-xl text-lg leading-relaxed text-ink-soft">{{ __('site.contact.success_body') }}</p>
            <button type="button" wire:click="sendAnother" class="btn-outline mt-8">{{ __('site.contact.send_another') }}</button>
        </div>
    @else
        <form wire:submit="submit" novalidate class="relative bg-white p-6 sm:p-10" aria-describedby="form-hint">
            <p id="form-hint" class="font-mono text-[0.68rem] uppercase tracking-[0.16em] text-ink-soft">{{ __('site.contact.required_hint') }}</p>

            @error('form')
                <div class="mt-6 flex items-start gap-3 border-l-2 border-rose-600 bg-rose-50 p-4 text-sm text-rose-800" role="alert">
                    <x-lucide-triangle-alert class="mt-0.5 size-4 shrink-0" aria-hidden="true" />{{ $message }}
                </div>
            @enderror

            <div class="mt-8 grid gap-x-8 gap-y-7 sm:grid-cols-2">
                @foreach ([
                    ['name', 'text', true, 'name'],
                    ['organization', 'text', false, 'organization'],
                    ['email', 'email', true, 'email'],
                    ['phone', 'tel', false, 'tel'],
                ] as [$field, $type, $required, $autocomplete])
                    <div>
                        <label for="contact-{{ $field }}" class="form-label">
                            {{ __("site.contact.$field") }}@if ($required)<span class="text-rose-600" aria-hidden="true"> *</span>@else <span class="normal-case tracking-normal opacity-70">({{ __('site.contact.optional') }})</span>@endif
                        </label>
                        <input id="contact-{{ $field }}" type="{{ $type }}" wire:model="{{ $field }}" autocomplete="{{ $autocomplete }}"
                               @if ($required) required aria-required="true" @endif
                               maxlength="{{ $field === 'email' ? 190 : ($field === 'phone' ? 40 : 160) }}"
                               @error($field) aria-invalid="true" aria-describedby="contact-{{ $field }}-error" @enderror
                               @class(['form-input', 'border-rose-500' => $errors->has($field)])>
                        @error($field)<p id="contact-{{ $field }}-error" class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror
                    </div>
                @endforeach

                <div>
                    <label for="contact-country" class="form-label">{{ __('site.contact.country') }} <span class="normal-case tracking-normal opacity-70">({{ __('site.contact.optional') }})</span></label>
                    <select id="contact-country" wire:model="country" autocomplete="country" @error('country') aria-invalid="true" aria-describedby="contact-country-error" @enderror class="form-input">
                        <option value="">{{ __('site.contact.select_country') }}</option>
                        @foreach ($countries as $code => $countryName)
                            <option value="{{ $code }}">{{ $countryName }}</option>
                        @endforeach
                    </select>
                    @error('country')<p id="contact-country-error" class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="contact-service" class="form-label">{{ __('site.contact.service') }} <span class="normal-case tracking-normal opacity-70">({{ __('site.contact.optional') }})</span></label>
                    <select id="contact-service" wire:model="service" @error('service') aria-invalid="true" aria-describedby="contact-service-error" @enderror class="form-input">
                        <option value="">{{ __('site.contact.select_service') }}</option>
                        @foreach ($services as $item)
                            <option value="{{ $item->slug }}">{{ $item->t('title') }}</option>
                        @endforeach
                        <option value="other">{{ __('site.contact.other_service') }}</option>
                    </select>
                    @error('service')<p id="contact-service-error" class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="contact-subject" class="form-label">{{ __('site.contact.subject') }}<span class="text-rose-600" aria-hidden="true"> *</span></label>
                    <input id="contact-subject" type="text" wire:model="subject" required aria-required="true" maxlength="160"
                           @error('subject') aria-invalid="true" aria-describedby="contact-subject-error" @enderror
                           @class(['form-input', 'border-rose-500' => $errors->has('subject')])>
                    @error('subject')<p id="contact-subject-error" class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="contact-message" class="form-label">{{ __('site.contact.message') }}<span class="text-rose-600" aria-hidden="true"> *</span></label>
                    <textarea id="contact-message" wire:model="message" rows="6" required aria-required="true" maxlength="5000"
                              @error('message') aria-invalid="true" aria-describedby="contact-message-error" @enderror
                              @class(['form-input resize-y', 'border-rose-500' => $errors->has('message')])></textarea>
                    @error('message')<p id="contact-message-error" class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>

                {{-- Honeypot --}}
                <div class="absolute -left-[9999px] h-px w-px overflow-hidden" aria-hidden="true">
                    <label for="contact-website">Website</label>
                    <input id="contact-website" type="text" wire:model="website" tabindex="-1" autocomplete="off">
                </div>
            </div>

            <p class="mt-8 text-sm leading-relaxed text-ink-soft">
                {!! __('site.contact.consent', ['privacy' => '<a href="'.e(lroute('privacy')).'" class="underline underline-offset-2 hover:text-navy-700">'.e(__('site.contact.privacy_link')).'</a>']) !!}
            </p>

            <button type="submit" class="btn-primary mt-8 w-full sm:w-auto" wire:loading.attr="disabled" wire:target="submit">
                <span wire:loading.remove wire:target="submit" class="inline-flex items-center gap-2.5">{{ __('site.contact.submit') }} <x-lucide-send class="size-4" aria-hidden="true" /></span>
                <span wire:loading wire:target="submit" class="inline-flex items-center gap-2.5"><x-lucide-loader-circle class="size-4 animate-spin" aria-hidden="true" /> {{ __('site.contact.sending') }}</span>
            </button>
        </form>
    @endif
</div>
