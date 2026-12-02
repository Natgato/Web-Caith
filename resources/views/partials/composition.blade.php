@php
    $editable = $editable ?? false;
    $layoutValue = $editable ? old('editorial_layout', $entry->editorial_layout) : $entry->editorial_layout;
    if ($editable && old('editorial_layout') !== null) {
        try { $layoutValue = \App\Services\EditorialComposition::validate($layoutValue, auth()->user(), $entry); }
        catch (\Illuminate\Validation\ValidationException $error) { $layoutValue = $entry->editorial_layout; }
    }
    $composition = is_string($layoutValue) ? json_decode($layoutValue, true) : $layoutValue;
    $composition = is_array($composition) ? $composition : ['version' => 1, 'font' => 'Barlow', 'size' => 16, 'images' => []];
    if (!$editable && !request()->routeIs('admin.*', 'community.*') && ($composition['template'] ?? '') === 'reportaje-caith') {
        $roles = array_values(array_intersect_key($composition['report'] ?? [], array_flip(['heroId', 'secondaryId', 'footerId'])));
        $composition['images'] = array_values(array_filter($composition['images'] ?? [], fn ($image) => in_array($image['id'], $roles, true)));
    }
    $compositionAssets = \App\Models\EditorialAsset::whereIn('id', array_column($composition['images'] ?? [], 'id'))->get()->keyBy('id');
    $composition['images'] = array_values(array_filter($composition['images'] ?? [], fn ($image) => isset($image['id']) && $compositionAssets->has($image['id']) &&
        (($editable && ($compositionAssets[$image['id']]->user_id === auth()->id() || (auth()->user()?->is_admin && in_array($image['id'], array_column($entry->editorial_layout['images'] ?? [], 'id'))))) || (!$editable && in_array($image['id'], array_column($entry->editorial_layout['images'] ?? [], 'id'))))));
@endphp
@once
    @push('styles')<link rel="stylesheet" href="{{ asset('css/composition.css') }}?v=4">@endpush
    @push('scripts')<script type="module" src="{{ asset('js/composition.js') }}?v=4"></script>@endpush
@endonce
<section class="composition {{ $editable ? 'composition-editor' : 'composition-reading' }}" data-composition data-document="{{ json_encode($composition) }}" data-body-text="{{ $editable ? old('body', $entry->body) : $entry->body }}" data-editable="{{ $editable ? '1' : '0' }}" data-upload-url="{{ route('editorial.upload') }}" data-asset-template="{{ route('editorial.asset', ['asset' => 987654321]) }}" data-report-hero="{{ asset('images/reportaje/portada-v1.png') }}" data-report-secondary="{{ asset('images/reportaje/escritura-v1.png') }}" data-report-footer="{{ asset('images/reportaje/libros-v1.png') }}" data-report-explore="{{ route('explore') }}" data-report-date="{{ $entry->published_at?->format('d/m/Y') ?: 'Vista de trabajo' }}" data-report-byline="{{ $entry->public_name ?: 'Casa CAITH · Cusco' }}">
    @if($editable)
    <div class="composition-toolbar">
        <button type="button" data-composition-undo disabled>Deshacer</button><button type="button" data-composition-redo disabled>Rehacer</button>
        <button type="button" data-composition-mobile aria-pressed="false">Ver en móvil</button>
        <button type="button" data-composition-reading aria-pressed="false">Solo lectura</button>
        <button type="button" data-composition-jump>Ir a la vista previa ↓</button>
    </div>
    <div class="composition-controls" data-composition-editor>
        <details class="composition-template-tools" open><summary>Plantilla del artículo</summary>
            <label>Diseño<select data-composition-template><option value="free">Composición libre</option><option value="reportaje-caith">Reportaje CAITH — Aprender juntas</option></select></label>
            <button type="button" data-apply-report>Aplicar Reportaje CAITH</button>
            <p class="form-help">Prepara la portada recortada, el título con cursiva, la letra inicial y dos columnas independientes. Conserva tus textos existentes. Deshacer recupera el estado anterior.</p>
            <div data-report-properties hidden>
                <label>Texto de sección o categoría<input type="text" maxlength="80" data-report-field="sectionLabel" placeholder="Vida en comunidad"></label>
                <label>Firma<input type="text" maxlength="120" data-report-field="byline" placeholder="Firma o seudónimo público"></label>
                <label>Fotografía de portada<select data-report-role="heroId"></select></label>
                <label>Fotografía de la columna derecha<select data-report-role="secondaryId"></select></label>
                <label>Recorte de libros al cierre<select data-report-role="footerId"></select></label>
                <label class="check-row"><input type="checkbox" data-report-dropcap><span>Letra inicial grande</span></label>
                <p class="form-help">Las imágenes de ejemplo son conceptuales. Puedes sustituirlas por imágenes de tu composición. La plantilla fija los espacios de las fotos; la composición libre permite arrastrarlas.</p>
            </div>
        </details>
        <details class="composition-text-tools" open><summary>Texto y secciones</summary>
        <label>Introducción o texto inicial<textarea name="body" rows="6" maxlength="{{ isset($type) ? 18000 : 30000 }}" data-composition-body placeholder="Escribe la introducción de tu artículo…">{{ old('body', $entry->body) }}</textarea></label>
        <div class="composition-section-list" data-section-list></div>
        <button type="button" data-section-add>+ Añadir sección</button>
        <p class="form-help">Hasta 10 secciones: texto, cita o dato destacado. Puedes cambiar su orden y elegir una o dos columnas.</p>
        </details>
        <input type="hidden" name="editorial_layout" value="{{ json_encode($composition) }}" data-layout-input>
        <details><summary>Título y subtítulo</summary>
        <p class="form-help">El título se escribe en el campo principal del formulario. Aquí puedes componerlo y arrastrarlo en la vista previa.</p>
        <label>Subtítulo<textarea rows="2" maxlength="500" data-composition-subtitle placeholder="Una frase que acompañe al título"></textarea></label>
        <label>Fuente del título<select data-heading-font><option>Cormorant Garamond</option><option>Barlow</option></select></label>
        <label>Parte del título en cursiva<input type="text" maxlength="100" data-heading-italicText placeholder="Ej.: juntas."></label>
        <label>Tamaño del título (px)<input type="range" min="28" max="96" data-heading-size></label>
        <label>Ancho del título (%)<input type="range" min="30" max="100" data-heading-width></label>
        <label>Posición horizontal<input type="range" min="0" max="100" data-heading-x></label>
        <label>Posición vertical<input type="range" min="0" max="900" data-heading-y></label>
        <label>Alineación<select data-heading-align><option value="left">Izquierda</option><option value="center">Centro</option><option value="right">Derecha</option></select></label>
        <label>Capa del título<select data-heading-layer><option value="front">Delante de las imágenes</option><option value="back">Detrás de las imágenes</option></select></label>
        <label>Color del título<select data-heading-color><option value="wine">Vino</option><option value="paper">Crema</option></select></label>
        <label>Espacio de apertura (px)<input type="range" min="120" max="1000" step="10" data-composition-header-height></label>
        <button type="button" data-heading-reset>Restablecer título</button>
        </details>
        <details><summary>Lectura y columnas</summary>
        <label>Fuente<select data-composition-font><option>Barlow</option><option>Cormorant Garamond</option></select></label>
        <label>Tamaño<input data-composition-size type="range" min="15" max="22" step="1"></label>
        <label>Columnas del texto inicial<select data-composition-columns><option value="1">Una columna</option><option value="2">Dos columnas</option></select></label>
        <p class="form-help">En móvil se conserva una sola columna para facilitar la lectura.</p>
        </details>
        <details><summary>Imágenes y recortes</summary>
            <label>Descripción para la próxima imagen (opcional)<input type="text" data-image-alt maxlength="250" placeholder="Puedes añadir la imagen primero y describirla después"></label>
            <button type="button" data-choose-composition-image>Añadir imagen</button>
            <input type="file" data-composition-upload aria-label="Archivo de imagen" accept="image/png,image/jpeg,image/webp" hidden>
            <p class="form-help">PNG, JPG o WebP, hasta 3 MB. Puedes seleccionar primero el archivo y después editar su descripción.</p>
            <label>Imagen seleccionada<select data-composition-selection><option value="">Sin imágenes</option></select></label>
            <div data-image-properties hidden>
                <label>Descripción de la imagen seleccionada<input type="text" maxlength="250" data-image-description placeholder="Describe lo que aparece en la imagen"></label>
                <label>Recorte predefinido<select data-image-crop><option value="none">Original / sin recorte</option><option value="circle">Círculo</option><option value="oval">Óvalo</option><option value="arch">Arco</option><option value="diagonal">Diagonal editorial</option><option value="torn">Papel rasgado</option></select></label>
                <label>Encuadre horizontal<input type="range" min="0" max="100" data-image-focusX></label>
                <label>Encuadre vertical<input type="range" min="0" max="100" data-image-focusY></label>
                <label>Pie de foto<input type="text" maxlength="300" data-image-caption placeholder="Una explicación breve de la imagen"></label>
                <label>Crédito<input type="text" maxlength="180" data-image-credit placeholder="Autoría o procedencia"></label>
                <label>Ajuste<select data-image-wrap><option value="alpha">Silueta del PNG</option><option value="rect">Rectángulo</option><option value="block">Entre párrafos</option></select></label>
                <label>Ancho (%)<input type="range" min="20" max="100" data-image-width></label>
                <label>Separación (px)<input type="range" min="6" max="40" data-image-padding></label>
                <label>Posición horizontal<input type="range" min="0" max="100" data-image-x></label>
                <label>Posición vertical<input type="range" min="0" max="3000" data-image-y></label>
                <button type="button" data-image-reset>Restablecer posición</button><button type="button" data-image-remove>Quitar de la composición</button>
            </div>
        </details>
        <p role="status" aria-live="polite" data-composition-status>Preparando la composición…</p>
    </div>
    @endif
    <article class="composition-paper" aria-label="Composición editorial">
        <header><span>Casa CAITH</span><span>{{ $editable ? 'Vista previa' : 'Publicación' }}</span></header>
        <div class="composition-stage" data-composition-stage>
            <div class="composition-heading" data-heading-block><h2 data-composition-title>{{ old('title', $entry->title) }}</h2></div>
            <p class="composition-deck" data-composition-deck>{{ $composition['subtitle'] ?? '' }}</p>
            <div data-composition-lines>
                {!! \App\Services\CommunityText::render($editable ? old('body', $entry->body) : $entry->body) !!}
                @foreach($composition['sections'] ?? [] as $section)
                    <section>@if($section['title'] ?? '')<h3>{{ $section['title'] }}</h3>@endif{!! \App\Services\CommunityText::render($section['body'] ?? '') !!}</section>
                @endforeach
            </div>
            <div data-composition-images>
                @foreach($composition['images'] as $image)
                    <img src="{{ route('editorial.asset', $image['id']) }}" alt="{{ $image['alt'] }}" data-initial-image="{{ $image['id'] }}">
                @endforeach
            </div>
        </div>
    </article>
</section>
@if($editable)
<template data-composition-section-template>
    <section class="composition-section-fields">
        <div class="composition-section-actions"><strong data-section-label>Sección</strong><button type="button" data-section-up aria-label="Subir sección">Subir</button><button type="button" data-section-down aria-label="Bajar sección">Bajar</button><button type="button" data-section-remove>Eliminar</button></div>
        <label>Título de sección<input type="text" maxlength="180" data-section-field="title" placeholder="Ej.: Los aprendizajes de cada día"></label>
        <label>Tipo<select data-section-field="kind"><option value="text">Texto</option><option value="quote">Cita destacada</option><option value="note">Dato o nota</option></select></label>
        <label>Columnas<select data-section-field="columns"><option value="1">Una</option><option value="2">Dos</option></select></label>
        <label>Ubicación en Reportaje CAITH<select data-section-field="side"><option value="left">Columna izquierda</option><option value="right">Columna derecha</option><option value="full">Ancho completo</option></select></label>
        <label>Contenido<textarea rows="4" maxlength="4000" data-section-field="body" placeholder="Desarrolla esta parte del artículo…"></textarea></label>
    </section>
</template>
@endif
