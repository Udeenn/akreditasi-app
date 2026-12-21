@php
    $gaMeasurementId = \App\Http\Middleware\SecurityHeaders::activeGaMeasurementId();
@endphp

@if ($gaMeasurementId)
    {{-- Google Analytics 4 (GA4) --}}
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ urlencode($gaMeasurementId) }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', @json($gaMeasurementId));
    </script>
@endif
