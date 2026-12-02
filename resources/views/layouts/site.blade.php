<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="@yield('description', 'Casa CAITH, programa del Centro Yanapanakusun en Cusco. Cuidado, educación y autonomía.')">
    <meta name="theme-color" content="#701f35"><title>@yield('title', 'Casa CAITH') — Casa CAITH</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}"><link rel="stylesheet" href="{{ asset('css/styles.css') }}?v=plataforma-2"><link rel="stylesheet" href="{{ asset('css/platform.css') }}?v=12">
    <script src="{{ asset('js/site.js') }}?v=editorial-4" defer></script>
    <script src="{{ asset('js/site-refinements.js') }}?v=1" defer></script>
    <script src="{{ asset('js/forms.js') }}" defer></script>
    <script src="{{ asset('js/form-drafts.js') }}?v=1" defer></script>
    @unless(request()->routeIs('home') || (request()->routeIs('admin.studio.preview') && request('area') !== 'interiores'))
        <link rel="stylesheet" href="{{ asset('css/interiores.css') }}?v=2">
    @endunless
    <link rel="stylesheet" href="{{ asset('css/editorial-workspace.css') }}">
    <link rel="stylesheet" href="{{ asset('css/editorial-navbar.css') }}?v=2">
    <script src="{{ asset('js/notifications.js') }}?v=1" defer></script>
    @if(request()->routeIs('community.*', 'admin.studio.preview'))<meta name="robots" content="noindex,nofollow">@endif
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('css/site-refinements.css') }}?v=1">
    @stack('scripts')
</head>
<body id="inicio" data-draft-user="{{ auth()->id() }}" data-saved-form-draft="{{ session('saved_form_draft') }}">
    <a class="skip-link" href="#contenido">Saltar al contenido</a>
    @include('partials.site-header')
    <main id="contenido">@yield('content')</main>
    @include('partials.site-footer')
    @include('partials.cookie-notice')
</body>
</html>
