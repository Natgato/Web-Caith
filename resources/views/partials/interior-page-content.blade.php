@if($page)
    @if($page->is_provisional)
        <p class="content-status">Contenido de trabajo pendiente de validación institucional. @if($slug === 'mision-vision') La síntesis de misión y visión no sustituye la formulación oficial. @endif</p>
    @endif
    @if($page->editorial_layout)
        @include('partials.composition', ['entry' => $page, 'editable' => false])
    @else
        <div class="article-body">{{ $page->body }}</div>
    @endif
    @if($slug === 'derechos')
        <nav class="inside-related" aria-label="Fuentes oficiales de derechos laborales">
            <a href="https://busquedas.elperuano.pe/dispositivo/NL/1889434-1" target="_blank" rel="noopener noreferrer">Ley 31047: texto oficial <x-arrow /></a>
            <a href="https://www.gob.pe/institucion/mtpe/normas-legales/1844983-009-2021-tr" target="_blank" rel="noopener noreferrer">DS 009-2021-TR: reglamento <x-arrow /></a>
        </nav>
    @endif
@else
    <p>Estamos preparando esta información para su publicación institucional.</p>
@endif
@if($page && (filled($page->note_body) || filled($page->source)))
    <aside class="page-footnotes" aria-label="Notas y fuentes de la página">
        @if(filled($page->note_body))
            <section class="page-note">
                <h2>{{ $page->note_title ?: 'Para tener en cuenta' }}</h2>
                <p>{{ $page->note_body }}</p>
            </section>
        @endif
        @if(filled($page->source))
            <section class="page-note page-note-source">
                <h2>Fuentes y referencias</h2>
                <p>{{ $page->source }}</p>
            </section>
        @endif
    </aside>
@endif
