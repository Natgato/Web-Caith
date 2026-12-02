@extends('layouts.site')
@section('title', 'Noticias y publicaciones')
@push('styles')<link rel="stylesheet" href="{{ asset('css/news-shelf.css') }}?v=3">@endpush
@section('content')
@php
    $interior = \App\Services\SiteStudio::interior('news');
@endphp
<section class="page-shell wrap inside-press">
    <x-interior-opening :title="$interior['title']" :lead="$interior['lead']" />
    <form class="filter-form" method="get">
        <label for="categoria">Categoría</label>
        <select name="categoria" id="categoria">
            <option value="">Todas las categorías</option>
            @foreach($categories as $category)<option @selected(request('categoria') === $category)>{{ $category }}</option>@endforeach
        </select>
        <button class="button" type="submit">Filtrar</button>
    </form>
    @if($featuredPosts->isNotEmpty())
        <section class="news-headlines" aria-labelledby="featured-news-title">
            <h2 id="featured-news-title">Noticias destacadas</h2>
            <div class="inside-press-list">
                @foreach($featuredPosts as $featured)
                    <article class="home-press-item">
                        @php
                            $featuredPhoto = $featured->media;
                            $hasFeaturedPhoto = $featuredPhoto?->isAuthorized() && !$featuredPhoto->restricted_to_testimonial && $featuredPhoto->kind === 'photo';
                        @endphp
                        <div class="featured-layout">
                        <div class="featured-copy">
                        <p class="source-note"><time datetime="{{ $featured->published_at->toDateString() }}">{{ $featured->published_at->format('d.m.Y') }}</time> · {{ $featured->category }}</p>
                        <h3><a href="{{ route('post', $featured->slug) }}">{{ $featured->title }}</a></h3>
                        @if($featured->excerpt)<p>{{ $featured->excerpt }}</p>@endif
                        </div>
                        <figure class="featured-picture">
                            <a href="{{ route('post', $featured->slug) }}" aria-label="Leer: {{ $featured->title }}">
                                <img src="{{ $hasFeaturedPhoto ? route('media.show', $featuredPhoto) : asset('images/portada/actualidad.webp') }}" alt="{{ $hasFeaturedPhoto ? ($featuredPhoto->alt_text ?: $featured->title) : 'Ilustración conceptual de publicaciones y materiales impresos de Casa CAITH' }}" loading="lazy" decoding="async">
                            </a>
                            <figcaption>{{ $hasFeaturedPhoto ? \Illuminate\Support\Str::before($featuredPhoto->source ?: 'Imagen de la publicación', ' · https://') : 'Ilustración conceptual de Casa CAITH.' }}</figcaption>
                        </figure>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif
    @include('partials.news-shelf', ['shelfPosts' => $posts])
</section>
@endsection
