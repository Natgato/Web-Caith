<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Administración') — Casa CAITH</title>
    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('css/styles.css') }}?v=plataforma-1">
    <link rel="stylesheet" href="{{ asset('css/platform.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('css/editorial-workspace.css') }}">
    <link rel="stylesheet" href="{{ asset('css/editorial-navbar.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('css/composition.css') }}?v=4">
    <script src="{{ asset('js/notifications.js') }}?v=1" defer></script>
    <script src="{{ asset('js/forms.js') }}" defer></script>
    <script src="{{ asset('js/form-drafts.js') }}?v=1" defer></script>
    @stack('styles')
    @stack('scripts')
</head>
<body class="admin-body editorial-admin" data-draft-user="{{ auth()->id() }}" data-saved-form-draft="{{ session('saved_form_draft') }}">
<a class="skip-link" href="#admin-main">Saltar al contenido</a>
<div class="admin-shell">
    <aside class="admin-sidebar">
        <a class="admin-brand" href="{{ route('admin.dashboard') }}">Casa CAITH</a>
        <p>Administración editorial</p>
        <nav aria-label="Panel administrativo">
            <a href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>Resumen</a>
            <p class="admin-nav-label">Sitio web</p>
            <a href="{{ route('admin.studio.edit', 'portada') }}" @if(request()->routeIs('admin.studio.*')) aria-current="page" @endif>Editor del sitio</a>
            @foreach(\App\Services\EditorialRegistry::modules() as $key => $spec)
                <a href="{{ route('admin.content.index', $key) }}" @if(request()->route('module') === $key) aria-current="page" @endif>{{ $spec['label'] }}</a>
            @endforeach
            <p class="admin-nav-label">Bandejas</p>
            <a href="{{ route('admin.inbox.index', 'participacion') }}" @if(request()->route('box') === 'participacion') aria-current="page" @endif>Participación</a>
            <a href="{{ route('admin.inbox.index', 'contacto') }}" @if(request()->route('box') === 'contacto') aria-current="page" @endif>Contacto y privacidad</a>
        </nav>
        <p class="admin-user">{{ auth()->user()->name }}</p>
        <form action="{{ route('admin.logout') }}" method="post">@csrf<button class="logout" type="submit">Cerrar sesión</button></form>
    </aside>
    <main id="admin-main" class="admin-main">
        <header class="workspace-heading">
            <div><h1>@yield('title', 'Administración')</h1>@hasSection('lead')<p>@yield('lead')</p>@endif</div>
            <div class="admin-header-actions">
                <a class="button secondary" href="{{ route('home') }}" target="_blank" rel="noopener">Ver sitio <x-arrow /></a>
                <span class="admin-header-divider" aria-hidden="true"></span>
                @include('partials.account-notifications')
                @yield('actions')
            </div>
        </header>
        <x-notice />
        @yield('content')
    </main>
</div>
</body>
</html>
