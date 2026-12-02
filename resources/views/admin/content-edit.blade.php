@extends('layouts.admin')
@section('title', ($record->exists ? 'Editar: ' : 'Crear: ').$spec['label'])
@section('actions')
    @if($record->exists && $record->status === 'published' && $record->reviewed_at && $record->published_at?->lte(now()) && $record->publicUrl())<a class="button secondary" href="{{ $record->publicUrl() }}" target="_blank" rel="noopener">Ir a la página <x-arrow /></a>@endif
    @if($record->exists && in_array($module, ['paginas', 'publicaciones', 'testimonios', 'opiniones']))<a class="button secondary" href="{{ route('admin.content.preview', [$module, $record->id]) }}" target="_blank" rel="noopener">{{ $record->contributor_id ? 'Ver versión enviada' : 'Vista previa' }} <x-arrow /></a>@endif
    <button class="button" type="submit" form="admin-content-form">{{ $record->exists ? 'Guardar cambios' : 'Crear contenido' }}</button>
@endsection
@section('content')
@php
    $placeholders = $module === 'paginas' ? [
        'title' => 'Ej.: Nuestro equipo',
        'slug' => 'Ej.: nuestro-equipo',
        'body' => 'Presenta el tema de la página y desarrolla la información en párrafos.',
        'source' => 'Ej.: Documento institucional, entrevista o enlace de referencia.',
        'note_title' => 'Ej.: Dato clave, Definición o Para tener en cuenta',
        'note_body' => 'Escribe una aclaración o un dato que complemente el contenido.',
        'sort_order' => 'Ej.: 1',
    ] : [];
@endphp
<a class="back-link" href="{{ route('admin.content.index', $module) }}">Volver al listado</a><p>El texto se guarda y muestra como texto seguro. No pegues HTML ni datos identificables de beneficiarias.</p>
@if($module === 'paginas')
    <p>Para que la página aparezca en Explora, elige el estado <strong>Publicado</strong> y confirma la revisión antes de guardar.</p>
    @if($record->exists)
        <p><a class="button secondary" href="{{ route('admin.page.preview', $record->id) }}" target="_blank" rel="noopener">Vista previa</a>
        @if($record->isPublished())<a class="button secondary" href="{{ $record->publicUrl() }}" target="_blank" rel="noopener">Ver página publicada</a>@endif</p>
    @endif
@endif
<form id="admin-content-form" class="admin-form" method="post" enctype="multipart/form-data" action="{{ $record->exists ? route('admin.content.update', [$module, $record->id]) : route('admin.content.store', $module) }}">@csrf @if($record->exists) @method('PUT') @endif
@if($record->exists && in_array($module, ['paginas', 'publicaciones', 'testimonios']))<input type="hidden" name="editorial_version" value="{{ \App\Services\CommunityText::reviewVersion($record) }}">@endif
@if($record->contributor_id)
    <input type="hidden" name="review_version" value="{{ \App\Services\CommunityText::reviewVersion($record) }}">
@endif
@foreach($spec['fields'] as $name => $field)
    @if($record->contributor_id && in_array($name, ['title', 'slug', 'body', 'public_name', 'media_id', 'testimony_date', 'source']))
        <div class="field">
            <strong>{{ $field[0] }}</strong>
            @if($name === 'media_id' && $record->media_id)
                <a href="{{ route('admin.media', $record->media_id) }}" target="_blank" rel="noopener">Revisar fotografía privada</a>
            @elseif($name === 'body')
                @include('partials.composition', ['entry' => $record, 'editable' => false])
            @else
                <p>{{ $record->$name instanceof \DateTimeInterface ? $record->$name->format('d/m/Y') : $record->$name }}</p>
            @endif
        </div>
    @elseif($name === 'body' && in_array($module, ['paginas', 'publicaciones', 'testimonios']))
        @include('partials.composition', ['entry' => $record, 'editable' => true])
    @elseif($field[1] === 'checkbox')<input type="hidden" name="{{ $name }}" value="0"><label class="check-row"><input type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $record->$name ?? ($name !== 'is_featured')))><span>{{ $field[0] }}</span></label>
    @elseif($field[1] === 'select')<div class="field"><label for="{{ $name }}">{{ $field[0] }}</label><select id="{{ $name }}" name="{{ $name }}">@foreach($field[2] as $value => $label)<option value="{{ $value }}" @selected(old($name, $record->$name) === $value)>{{ $label }}</option>@endforeach</select></div>
    @elseif($field[1] === 'media')<div class="field"><label for="{{ $name }}">{{ $field[0] }}</label><select id="{{ $name }}" name="{{ $name }}"><option value="">Sin material adjunto</option>@foreach($mediaOptions as $media)<option value="{{ $media->id }}" data-preview-src="{{ $media->kind === 'photo' && $media->path ? route('admin.media', $media) : '' }}" data-preview-alt="{{ $media->alt_text }}" @selected((string)old($name, $record->$name) === (string)$media->id)>{{ $media->title }} ({{ $media->status }})</option>@endforeach</select></div>
    @else<x-field :name="$name" :label="$field[0]" :type="$field[1]" :placeholder="$placeholders[$name] ?? null" :value="($record->$name instanceof \DateTimeInterface ? $record->$name->format('Y-m-d') : ($record->$name ?? (in_array($name, ['shelf_columns', 'shelf_rows']) ? 1 : '')))"/>@endif
    @if($module === 'paginas' && $name === 'slug')
        <p class="form-help">Ejemplo: <strong>nuestro-equipo</strong>. Usa minúsculas, números y guiones, sin espacios ni tildes. Será la parte final del enlace de la página.</p>
    @endif
@endforeach
@if($module === 'publicaciones') @include('admin.news-shelf-preview') @endif
@if($module === 'galeria')<x-field name="asset_file" label="Archivo privado (JPG, PNG, WebP, MP4 o WebM)" type="file"/><p class="form-help">Máximo de aplicación: 20 MB; el límite PHP del servidor puede ser menor. No se admiten SVG, HTML ni archivos ejecutables.</p>@if($record->exists && $record->path)<a href="{{ route('admin.media', $record) }}" target="_blank" rel="noopener">Revisar archivo privado</a>@endif @endif
<div class="field"><label for="status">Estado editorial</label><select id="status" name="status">@foreach($states as $key => $label)<option value="{{ $key }}" @selected(old('status', $record->status ?? 'draft') === $key)>{{ $label }}</option>@endforeach</select></div>
<label class="check-row"><input type="checkbox" name="publication_reviewed" value="1"><span>Si publico, confirmo que revisé contenido, fuentes y autorización institucional. No contiene información identificable no autorizada.</span></label><button class="button" type="submit" data-submit>Guardar contenido</button></form>
@if($record->exists && $module === 'testimonios') @include('admin.consent-form', ['testimonial' => $record]) @endif
@if($record->exists)<section class="delete-section"><h2>Eliminar contenido</h2><p>Esta acción elimina el registro. Para retirarlo temporalmente, cambia el estado a Oculto o Archivado.</p><form method="post" action="{{ route('admin.content.destroy', [$module, $record->id]) }}" data-confirm="¿Eliminar este contenido? Esta acción no se puede deshacer.">@csrf @method('DELETE')<button class="button danger" type="submit">Eliminar definitivamente</button></form></section>@endif
@endsection
