@push('styles')<link rel="stylesheet" href="{{ asset('css/news-shelf.css') }}?v=1">@endpush
@push('scripts')<script src="{{ asset('js/news-shelf-preview.js') }}?v=1" defer></script>@endpush
<section class="shelf-preview" data-shelf-preview data-fallback="{{ asset('images/portada/actualidad.webp') }}" aria-labelledby="shelf-preview-title">
    <h2 id="shelf-preview-title">Tu noticia en la estantería</h2>
    <p>Elige un formato o ajusta ancho y alto entre 1 y 4. En móvil, el ancho se adapta a las columnas disponibles.</p>
    <div class="shelf-presets" aria-label="Formatos de cubículo">
        @foreach([[1,1], [2,1], [1,2], [2,2]] as [$width, $height])
            <button class="button secondary" type="button" data-shelf-preset="{{ $width }},{{ $height }}" aria-pressed="false">{{ $width }} × {{ $height }}</button>
        @endforeach
    </div>
    <p class="shelf-preview-size" data-preview-size role="status" aria-live="polite"></p>
    <div class="shelf-preview-stage">
        <div class="news-shelf-item shelf-preview-item">
            <div class="news-shelf-image"><img data-preview-image src="{{ asset('images/portada/actualidad.webp') }}" alt="Ilustración conceptual de referencia"><p class="news-shelf-summary" data-preview-excerpt></p></div>
            <div class="news-shelf-label"><p><span data-preview-date>{{ ($record->published_at ?? now())->format('d.m.Y') }}</span><span data-preview-category></span></p><h3 data-preview-title></h3></div>
        </div>
    </div>
    <p class="form-help">Vista orientativa. La distribución final se combina con las demás noticias. Sin foto, se utiliza una ilustración conceptual.</p>
</section>
