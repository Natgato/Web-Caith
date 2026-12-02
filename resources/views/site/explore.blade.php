@extends('layouts.site')
@section('title', 'Explora Casa CAITH')
@push('styles')<link rel="stylesheet" href="{{ asset('css/news-shelf.css') }}?v=4">@endpush
@section('content')
@php
    $interior = \App\Services\SiteStudio::interior('explore');
@endphp
<section class="page-shell wrap inside-directory">
    <x-interior-opening :title="$interior['title']" :lead="$interior['lead']" />
    <div class="home-directory-grid">
        @foreach([
            'nosotros' => ['Nosotros', 'Conoce cómo nació Casa CAITH y su relación con el Centro Yanapanakusun.', 'interiores/casa.webp'],
            'nuestra-labor' => ['Nuestra labor', 'Acogida, educación y autonomía en la vida cotidiana.', 'interiores/labor.webp'],
            'realidad-social' => ['Realidad social', 'Trabajo del hogar, derechos laborales y prevención de la violencia.', 'interiores/realidad.webp'],
            'stories' => ['Historias compartidas', 'Relatos con revisión institucional y consentimiento vigente.', 'portada/historias.webp'],
            'news' => ['Noticias y publicaciones', 'Novedades, actividades y recursos de la casa.', 'portada/actualidad.webp'],
            'gallery' => ['Galería', 'Fotografías y videos con procedencia y autorización.', 'directorio/gallery.webp'],
            'timeline' => ['Línea de tiempo', 'De los primeros encuentros a nuevas formas de acompañar.', 'cronologia/casa.webp'],
            'statistics' => ['Estadísticas', 'Datos con ámbito geográfico, año y fuente.', 'directorio/realidad-social.webp'],
        ] as $destination => [$label, $description, $image])
            <a href="{{ route($destination) }}" @class(['home-directory-entry', 'is-featured' => $destination === 'nuestra-labor'])>
                <h3>{{ $label }} <x-arrow /></h3>
                <x-interior-art :file="$image" />
                <p>{{ $description }}</p>
            </a>
        @endforeach
    </div>
    <p class="home-directory-credit">Ilustraciones conceptuales para Casa CAITH.</p>
    @if($additionalPages->isNotEmpty())
        <section class="shelf-pages page-journal" aria-labelledby="institutional-pages-title">
            <header class="page-journal-heading">
                <h2 id="institutional-pages-title">Más páginas de <em>Casa CAITH</em></h2>
                <p>Una casa, muchas formas de acompañar. Conoce su historia, su vida cotidiana y los aprendizajes que la hacen crecer.</p>
            </header>
            <div class="page-journal-grid">
                @foreach($additionalPages as $institutionalPage)
                    @php
                        $illustration = match ($institutionalPage->slug) {
                            'que-significa-caith' => 'interiores/casa.webp',
                            'acogida-y-convivencia' => 'caith-convivencia.png',
                            'aprender-para-una-vida-autonoma' => 'caith-libro-tinta.png',
                            default => ['caith-paisaje.png', 'caith-convivencia.png', 'caith-libro-tinta.png'][$institutionalPage->id % 3],
                        };
                        $readingMinutes = max(1, (int) ceil(count(preg_split('/\s+/u', trim($institutionalPage->body ?? ''), -1, PREG_SPLIT_NO_EMPTY)) / 180));
                    @endphp
                    <article @class(['page-journal-entry', 'is-opening' => $loop->first])>
                        <a class="page-journal-story" href="{{ $institutionalPage->publicUrl() }}" aria-labelledby="journal-title-{{ $institutionalPage->id }}">
                            <div class="page-journal-art"><img src="{{ asset('images/'.$illustration) }}" alt="" loading="lazy" decoding="async"></div>
                            <div class="page-journal-copy">
                                <p class="page-journal-meta">Lectura de {{ $readingMinutes }} {{ $readingMinutes === 1 ? 'minuto' : 'minutos' }}</p>
                                <h3 id="journal-title-{{ $institutionalPage->id }}">{{ $institutionalPage->title }}</h3>
                                <p class="page-journal-excerpt">{{ \Illuminate\Support\Str::words(preg_replace('/\s+/u', ' ', $institutionalPage->body ?? ''), $loop->first ? 44 : 32) }}</p>
                                <span class="page-journal-read">Leer la página <x-arrow /></span>
                            </div>
                        </a>
                    </article>
                @endforeach
            </div>
            <p class="page-journal-credit">Ilustraciones conceptuales para acompañar la lectura.</p>
            {{ $additionalPages->links('components.pagination') }}
        </section>
    @endif
    <a class="text-link" href="{{ route('contact') }}">Contacto <x-arrow /></a>
</section>
@endsection
