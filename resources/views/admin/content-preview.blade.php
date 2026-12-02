@extends('layouts.admin')
@section('title', 'Vista previa: '.$record->title)
@section('lead', $record->contributor_id ? 'Versión enviada por la persona autora. Solo visible para revisión.' : 'Composición guardada. Esta vista previa no publica el contenido.')
@section('actions')<a class="button secondary" href="{{ route('admin.content.edit', [$module, $record->id]) }}">Volver a revisar</a>@endsection
@section('content')
<h2>{{ $record->title }}</h2>
@include('partials.composition', ['entry' => $record, 'editable' => false])
@endsection
