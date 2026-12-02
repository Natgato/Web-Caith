<section class="news-shelf" aria-labelledby="news-shelf-title">
    <header class="news-shelf-heading">
        <div><h2 id="news-shelf-title">Noticias de la casa</h2><p>Lecturas, encuentros y vida compartida.</p></div>
    </header>
    @if($shelfPosts->isNotEmpty())
        <div class="news-shelf-grid">
            @foreach($shelfPosts as $shelfPost)
                @php
                    $photo = $shelfPost->media;
                    $hasPhoto = $photo?->isAuthorized() && !$photo->restricted_to_testimonial && $photo->kind === 'photo';
                    $columns = max(1, min(4, (int) $shelfPost->shelf_columns));
                    $rows = max(1, min(4, (int) $shelfPost->shelf_rows));
                @endphp
                <a class="news-shelf-item" href="{{ route('post', $shelfPost->slug) }}" data-shelf-columns="{{ $columns }}" data-shelf-rows="{{ $rows }}" aria-labelledby="shelf-title-{{ $shelfPost->id }}">
                    <div class="news-shelf-image">
                        <img src="{{ $hasPhoto ? route('media.show', $photo) : asset('images/portada/actualidad.webp') }}" alt="{{ $hasPhoto ? ($photo->alt_text ?: $shelfPost->title) : 'Ilustración conceptual de publicaciones y materiales impresos de Casa CAITH' }}" loading="lazy" decoding="async">
                        @if(!$hasPhoto)<span class="news-shelf-image-note">Ilustración conceptual</span>@endif
                        @if($shelfPost->excerpt)<p class="news-shelf-summary">{{ \Illuminate\Support\Str::limit($shelfPost->excerpt, 170) }}</p>@endif
                    </div>
                    <div class="news-shelf-label">
                        <p><time datetime="{{ $shelfPost->published_at->toDateString() }}">{{ $shelfPost->published_at->format('d.m.Y') }}</time><span>{{ $shelfPost->category }}</span></p>
                        <h3 id="shelf-title-{{ $shelfPost->id }}">{{ $shelfPost->title }}</h3>
                    </div>
                </a>
            @endforeach
        </div>
        {{ $shelfPosts->withQueryString()->fragment('news-shelf-title')->links('components.pagination') }}
    @else
        <p class="news-shelf-empty">{{ request()->filled('categoria') ? 'Todavía no hay noticias publicadas en esta categoría. Puedes elegir otra o consultar todas las categorías.' : 'La estantería espera sus primeras publicaciones. Las noticias aparecerán aquí cuando estén publicadas y revisadas.' }}</p>
    @endif
</section>
