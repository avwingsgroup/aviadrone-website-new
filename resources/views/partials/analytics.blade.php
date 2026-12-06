@php($gaId = setting('google_analytics_id'))
@if ($gaId && preg_match('/^G-[A-Z0-9]+$/', $gaId) && app()->environment('production'))
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $gaId }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', '{{ $gaId }}', { anonymize_ip: true });
    </script>
@endif
