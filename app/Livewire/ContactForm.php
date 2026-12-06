<?php

namespace App\Livewire;

use App\Services\InquiryService;
use App\Support\Countries;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Public inquiry form. Protected by a honeypot field, a minimum fill time and
 * per-IP rate limiting; validated server-side; stored before any email is sent.
 */
class ContactForm extends Component
{
    #[Locked]
    public string $locale = 'en';

    #[Locked]
    public int $renderedAt = 0;

    public string $name = '';

    public string $organization = '';

    public string $email = '';

    public string $phone = '';

    public string $country = '';

    public string $service = '';

    public string $subject = '';

    public string $message = '';

    /** Honeypot: hidden from people, filled in by naive bots. */
    public string $website = '';

    public bool $sent = false;

    private const FIELDS = ['name', 'organization', 'email', 'phone', 'country', 'service', 'subject', 'message', 'website'];

    public function mount(?string $preselect = null): void
    {
        $this->locale = app()->getLocale();
        $this->renderedAt = now()->timestamp;

        if ($preselect && content()->service($preselect)) {
            $this->service = $preselect;
        }
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'organization' => ['nullable', 'string', 'max:160'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+().\s\/-]{6,40}$/'],
            'country' => ['nullable', Rule::in(Countries::codes())],
            'service' => ['nullable', Rule::in([...content()->services()->pluck('slug')->all(), 'other'])],
            'subject' => ['required', 'string', 'min:3', 'max:160'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return collect(self::FIELDS)
            ->reject(fn ($field) => $field === 'website')
            ->mapWithKeys(fn ($field) => [$field => mb_strtolower(__("site.contact.$field"))])
            ->all();
    }

    public function submit(InquiryService $inquiries): void
    {
        app()->setLocale($this->locale);
        $this->resetErrorBag();

        // Honeypot filled: behave as if it worked, store nothing.
        if (filled($this->website)) {
            $this->finish();

            return;
        }

        if (now()->timestamp - $this->renderedAt < config('site.inquiry.min_fill_seconds')) {
            $this->addError('form', __('site.contact.error_spam'));

            return;
        }

        $key = 'inquiry:'.sha1((string) request()->ip());

        if (RateLimiter::tooManyAttempts($key, config('site.inquiry.max_attempts'))) {
            $this->addError('form', __('site.contact.error_rate', [
                'minutes' => max(1, (int) ceil(RateLimiter::availableIn($key) / 60)),
            ]));

            return;
        }

        $data = $this->validate();
        RateLimiter::hit($key, config('site.inquiry.decay_seconds'));

        $data = array_map(fn ($value) => is_string($value) ? trim(strip_tags($value)) : $value, $data);
        $data = array_map(fn ($value) => $value === '' ? null : $value, $data);
        $data['service'] = $this->serviceLabel($data['service'] ?? null);

        $inquiries->submit($data, $this->locale, request()->ip(), request()->userAgent());

        $this->finish();
    }

    public function sendAnother(): void
    {
        $this->sent = false;
        $this->renderedAt = now()->timestamp;
    }

    private function finish(): void
    {
        $this->reset(self::FIELDS);
        $this->sent = true;
    }

    /** Stored in English so the team sees consistent service names. */
    private function serviceLabel(?string $slug): ?string
    {
        if (! $slug) {
            return null;
        }

        if ($slug === 'other') {
            return __('site.contact.other_service', [], 'en');
        }

        return content()->service($slug)?->t('title', 'en') ?? $slug;
    }

    public function render(): View
    {
        app()->setLocale($this->locale);

        return view('livewire.contact-form', [
            'countries' => Countries::options($this->locale),
            'services' => content()->services(),
        ]);
    }
}
