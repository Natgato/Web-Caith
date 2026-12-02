@auth
@php
    $notificationFeed = app(\App\Services\NotificationCenter::class)->feed(auth()->user());
@endphp
<details class="notification-center" data-notification-center data-feed-url="{{ route('notifications.index') }}" data-read-all-url="{{ route('notifications.read-all') }}" data-user="{{ auth()->id() }}" data-initial="{{ json_encode($notificationFeed, JSON_UNESCAPED_UNICODE) }}">
    <summary class="notification-bell" aria-label="Notificaciones: {{ $notificationFeed['unread_count'] }} sin leer" aria-expanded="false" aria-controls="notification-panel">
        <svg viewBox="0 0 24 24" width="23" height="23" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4M12 2V1"/></svg>
        <span class="notification-count" data-notification-count @if(!$notificationFeed['unread_count']) hidden @endif>{{ $notificationFeed['unread_count'] > 99 ? '99+' : $notificationFeed['unread_count'] }}</span>
    </summary>
    <section class="notification-panel" id="notification-panel" aria-labelledby="notification-title">
        <header><h2 class="notification-title" id="notification-title">Notificaciones</h2><button type="button" data-notification-read-all hidden>Marcar leídas</button></header>
        <div class="notification-list" data-notification-list>
            @forelse($notificationFeed['items'] as $notice)
                <a href="{{ $notice['url'] }}" class="notification-row {{ $notice['read'] ? '' : 'is-unread' }}" data-notification-id="{{ $notice['id'] }}" data-read-url="{{ $notice['read_url'] }}">
                    <span class="notification-dot" aria-hidden="true"></span>
                    <span><strong>{{ $notice['title'] }}</strong><span>{{ $notice['summary'] }}</span><time datetime="{{ $notice['created_at'] }}">{{ $notice['date_label'] }}</time></span>
                    @unless($notice['read'])<span class="sr-only">Sin leer</span>@endunless
                </a>
            @empty
                <p class="notification-empty">Estás al día. Aquí aparecerán los avisos de tu cuenta.</p>
            @endforelse
        </div>
        <p class="notification-feedback" data-notification-feedback role="status" aria-live="polite"></p>
        <footer><a href="{{ route(auth()->user()->is_admin ? 'admin.dashboard' : 'community.index') }}">{{ auth()->user()->is_admin ? 'Ir al panel editorial' : 'Ir a mis publicaciones' }} <x-arrow /></a></footer>
    </section>
</details>
@endauth
