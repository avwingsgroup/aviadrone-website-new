<?php

namespace App\Livewire\Admin;

use App\Models\Setting;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Site settings')]
class Settings extends Component
{
    /** @var array<string, string> */
    public array $values = [];

    public function mount(): void
    {
        Gate::authorize('admin');

        $stored = Setting::pluck('value', 'key');
        foreach (array_keys(Setting::FIELDS) as $key) {
            $this->values[$key] = (string) ($stored[$key] ?? '');
        }
    }

    public function save(): void
    {
        Gate::authorize('admin');

        $rules = [];
        foreach (Setting::FIELDS as $key => $field) {
            $rules["values.{$key}"] = match ($field['type']) {
                'email' => ['nullable', 'email', 'max:190'],
                'url' => ['nullable', 'url:https', 'max:255'],
                default => ['nullable', 'string', 'max:255'],
            };
        }
        $rules['values.company_name'] = ['required', 'string', 'max:120'];
        $rules['values.inquiry_email'] = ['required', 'string', 'max:500', function ($attribute, $value, $fail) {
            foreach (array_filter(array_map('trim', explode(',', (string) $value))) as $email) {
                if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $fail("“{$email}” is not a valid email address.");
                }
            }
        }];
        $rules['values.whatsapp'] = ['nullable', 'regex:/^\+?[0-9 ()\-.]{6,25}$/'];
        $rules['values.google_analytics_id'] = ['nullable', 'regex:/^G-[A-Z0-9]{4,20}$/'];
        $rules['values.google_site_verification'] = ['nullable', 'string', 'max:120', 'regex:/^[A-Za-z0-9_\-]+$/'];

        $this->validate($rules, [
            'values.google_analytics_id.regex' => 'Use the GA4 measurement ID, which looks like G-XXXXXXXXXX.',
            'values.google_site_verification.regex' => 'Paste only the token from the content="…" part of the meta tag.',
        ], collect(Setting::FIELDS)->mapWithKeys(fn ($f, $k) => ["values.{$k}" => mb_strtolower($f['label'])])->all());

        foreach ($this->values as $key => $value) {
            if (array_key_exists($key, Setting::FIELDS)) {
                Setting::updateOrCreate(['key' => $key], ['value' => trim($value) ?: null]);
            }
        }

        $this->dispatch('notify', message: 'Settings saved.');
    }

    public function render()
    {
        return view('livewire.admin.settings', [
            'groups' => [
                'Company' => ['company_name', 'legal_name', 'primary_email', 'secondary_email'],
                'Inquiries' => ['inquiry_email', 'whatsapp'],
                'Social profiles' => ['linkedin_url', 'x_url', 'facebook_url', 'instagram_url', 'youtube_url'],
                'Google' => ['google_analytics_id', 'google_site_verification'],
            ],
        ]);
    }
}
