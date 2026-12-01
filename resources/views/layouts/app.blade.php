@php($rtl = app()->getLocale() === 'ar')
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', __('messages.tagline')) | {{ config('app.name', 'Rentify') }}</title>

    {{-- Bootstrap 5 from CDN: RTL build when Arabic is active (no Vite / npm build needed) --}}
    @if ($rtl)
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css">
    @else
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    @endif

    {{-- Template fonts: Maven Pro (English) + Cairo (Arabic) --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Maven+Pro:wght@400;500;700&display=swap">

    {{-- flatpickr date picker: the browser's own <input type="date"> uses the browser's language,
         not the website's, so we draw the calendar ourselves in the active locale. --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">

    {{-- PrimeDrive template colours on top of Bootstrap --}}
    <link rel="stylesheet" href="{{ asset('css/rentify.css') }}">
</head>
<body class="d-flex flex-column min-vh-100 text-muted">
    @include('partials.navbar')

    <main class="flex-grow-1">
        @yield('content')
    </main>

    @include('partials.footer')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    {{-- Turn every <input type="date"> into a flatpickr calendar in the website's language.
         The submitted value stays Y-m-d, so controllers and validation are unchanged. --}}
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
    @if ($rtl)
        <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/ar.js"></script>
    @endif
    <script>
        document.querySelectorAll('input[type="date"]').forEach(function (input) {
            flatpickr(input, {
                locale: @json(app()->getLocale() === 'ar' ? 'ar' : 'default'),
                dateFormat: 'Y-m-d',       // value sent to the server
                altInput: true,            // friendly text shown to the user
                altFormat: 'j F Y',
                minDate: input.min || null,
                maxDate: input.max || null,
                disableMobile: true,       // phones would otherwise fall back to the native (browser-language) picker
                onReady: function (dates, str, fp) {
                    fp.altInput.placeholder = @json(__('messages.fields.select_date'));
                }
            });
        });
    </script>
    @yield('scripts')
</body>
</html>
