<x-mail::message>
{{ __('site.mail.confirmation_greeting', ['name' => $inquiry->name]) }}

{{ __('site.mail.confirmation_body') }}

**{{ __('site.mail.confirmation_summary') }}**

<x-mail::panel>
**{{ __('site.contact.subject') }}:** {{ $inquiry->subject }}

{{ \Illuminate\Support\Str::limit($inquiry->message, 600) }}
</x-mail::panel>

{{ __('site.mail.confirmation_closing') }}<br>
{{ __('site.mail.confirmation_team') }}

<small>{{ __('site.mail.automated') }}</small>
</x-mail::message>
