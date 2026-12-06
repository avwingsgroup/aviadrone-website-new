<x-mail::message>
# {{ __('site.mail.notification_intro') }}

<x-mail::table>
| | |
|:--|:--|
| **{{ __('site.contact.name') }}** | {{ $inquiry->name }} |
| **{{ __('site.contact.organization') }}** | {{ $inquiry->organization ?: '—' }} |
| **{{ __('site.contact.email') }}** | {{ $inquiry->email }} |
| **{{ __('site.contact.phone') }}** | {{ $inquiry->phone ?: '—' }} |
| **{{ __('site.contact.country') }}** | {{ $inquiry->countryName() ?: '—' }} |
| **{{ __('site.contact.service') }}** | {{ $inquiry->service ?: '—' }} |
| **{{ __('site.nav.language') }}** | {{ strtoupper($inquiry->locale) }} |
</x-mail::table>

**{{ __('site.contact.subject') }}:** {{ $inquiry->subject }}

{{ $inquiry->message }}

<x-mail::button :url="route('admin.inquiries', ['view' => $inquiry->id])">
{{ __('site.mail.view_in_admin') }}
</x-mail::button>
</x-mail::message>
