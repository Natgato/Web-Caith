<?php

namespace App\Http\Controllers;

use App\Models\Media;
use App\Models\Opinion;
use App\Models\Testimonial;
use App\Services\CommunityText;
use App\Services\EditorialComposition;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class CommunityController extends Controller
{
    private const TYPES = ['testimonio' => Testimonial::class, 'opinion' => Opinion::class];

    public function index(Request $request)
    {
        $type = $request->query('tipo', 'testimonio');
        abort_unless(is_string($type) && isset(self::TYPES[$type]), 404);
        $entries = $this->owned($request, $type)->latest('updated_at')->paginate(12)->withQueryString();

        return view('community.index', compact('entries', 'type'));
    }

    public function editor(Request $request, string $type, ?int $id = null)
    {
        $entry = $id ? $this->owned($request, $type)->findOrFail($id) : new (self::TYPES[$type]);

        return view('community.editor', compact('entry', 'type'));
    }

    public function save(Request $request, string $type, ?int $id = null)
    {
        $automatic = $request->routeIs('community.autosave');
        $isStory = $type === 'testimonio';
        $submit = $request->input('action') === 'submit';
        $data = $request->validate([
            'action' => ['required', Rule::in(['draft', 'submit'])],
            'title' => [$automatic ? 'nullable' : 'required', 'string', 'max:180'],
            'client_draft_id' => [$automatic && !$id ? 'required' : 'nullable', 'uuid'],
            'draft_version' => [$automatic && $id ? 'required' : 'nullable', 'string', 'size:64'],
            'public_name' => [$submit ? 'required' : 'nullable', 'string', 'max:100'],
            'body' => $submit && !$isStory ? ['required', 'string', 'min:20', 'max:18000'] : ['nullable', 'string', 'max:18000'],
            'allow_text' => $submit ? ['accepted'] : ['nullable', 'boolean'],
            'allow_image' => $isStory ? ['nullable', 'boolean'] : ['prohibited'],
            'photo' => $isStory ? ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'dimensions:max_width=5000,max_height=5000', 'max:3072'] : ['prohibited'],
            'photo_alt' => $automatic ? ['nullable', 'string', 'max:250'] : ['nullable', 'required_with:photo', 'string', 'max:250'],
            'remove_photo' => ['nullable', 'boolean'],
            'editorial_layout' => $isStory ? ['nullable', 'string', 'max:64000'] : ['prohibited'],
        ]);
        if ($automatic && !filled($data['title'] ?? null)) {
            $data['title'] = 'Borrador sin título';
        }

        $newPath = null;
        try {
            $entry = DB::transaction(function () use ($request, $type, $id, $isStory, $submit, $automatic, $data, &$newPath) {
                $draftSlug = isset($data['client_draft_id']) ? 'borrador-'.hash('sha256', $request->user()->id.'|'.$data['client_draft_id']) : null;
                if (!$id && $draftSlug) {
                    $request->user()->newQuery()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
                }
                $entry = $id ? $this->owned($request, $type)->lockForUpdate()->findOrFail($id)
                    : ($draftSlug ? $this->owned($request, $type)->where('slug', $draftSlug)->lockForUpdate()->first() : null);
                $entry ??= new (self::TYPES[$type]);
                if ($automatic && $entry->exists) {
                    abort_unless($entry->status === 'draft', 409, 'El estado de esta publicación cambió. Vuelve a abrirla antes de continuar.');
                }
                if ($entry->exists && filled($data['draft_version'] ?? null)) {
                    abort_unless(hash_equals(CommunityText::reviewVersion($entry), $data['draft_version']), 409, 'El borrador cambió en otra ventana. Vuelve a abrirlo para evitar sobrescribirlo.');
                }
                if ($entry->status === 'published') {
                    throw ValidationException::withMessages(['body' => 'Retira primero la publicación para modificarla y enviarla de nuevo.']);
                }
                if ($entry->status === 'review') {
                    throw ValidationException::withMessages(['body' => 'Este envío está en revisión. Crea una copia para continuar escribiendo sin modificar la versión enviada.']);
                }
                if ($isStory && array_key_exists('editorial_layout', $data)) {
                    $entry->editorial_layout = EditorialComposition::validate($data['editorial_layout'], $request->user(), $entry);
                    if ($submit && !empty($entry->editorial_layout['images']) && !$request->boolean('allow_image')) {
                        throw ValidationException::withMessages(['allow_image' => 'Autoriza las imágenes de la composición antes de enviar.']);
                    }
                }
                if ($isStory && $submit) {
                    $content = ($data['body'] ?? '')."\n".implode("\n", array_column($entry->editorial_layout['sections'] ?? [], 'body'));
                    if (mb_strlen(trim($content)) < 20) throw ValidationException::withMessages(['body' => 'Escribe al menos 20 caracteres entre el texto inicial y las secciones.']);
                }

                $oldMedia = $isStory ? $entry->media : null;
                if ($isStory && $request->hasFile('photo')) {
                    $file = $request->file('photo');
                    $newPath = $file->store('testimonios-privados', 'local');
                    if (! $newPath) {
                        throw ValidationException::withMessages(['photo' => 'No pudimos guardar la foto. Inténtalo de nuevo.']);
                    }
                    $media = new Media;
                    $media->forceFill([
                        'title' => 'Imagen de testimonio · '.Str::limit($data['title'], 140),
                        'slug' => 'testimonio-'.Str::uuid(),
                        'kind' => 'photo',
                        'path' => $newPath,
                        'size' => $file->getSize(),
                        'mime_type' => $file->getMimeType(),
                        'alt_text' => $data['photo_alt'] ?? '',
                        'author_id' => $request->user()->id,
                        'status' => 'draft',
                        'restricted_to_testimonial' => true,
                        'source' => 'Imagen adjuntada por la persona autora del testimonio.',
                    ])->save();
                    $entry->media_id = $media->id;
                } elseif ($isStory && $request->boolean('remove_photo')) {
                    $entry->media_id = null;
                }
                $currentMedia = $isStory ? ($newPath ? $media : ($entry->media_id ? $oldMedia : null)) : null;
                if ($currentMedia && array_key_exists('photo_alt', $data)) {
                    $currentMedia->forceFill(['alt_text' => $data['photo_alt'] ?? ''])->save();
                }
                if ($isStory && $submit && $currentMedia && !filled($currentMedia->alt_text)) {
                    throw ValidationException::withMessages(['photo_alt' => 'Describe la foto antes de enviar el testimonio a revisión.']);
                }

                if ($isStory && $submit && $entry->media_id && ! $request->boolean('allow_image')) {
                    throw ValidationException::withMessages(['allow_image' => 'Autoriza la imagen por separado o quítala antes de enviar.']);
                }

                $entry->forceFill([
                    ...Arr::only($data, ['title']),
                    'public_name' => $data['public_name'] ?? '',
                    'body' => $data['body'] ?? '',
                    'status' => $submit ? 'review' : 'draft',
                    'source' => 'Enviado desde el espacio de usuario de Casa CAITH.',
                    'submitted_at' => $submit ? now() : null,
                    'review_feedback' => null,
                    'reviewed_at' => null,
                    'reviewer_id' => null,
                    'published_at' => null,
                ]);
                if (! $entry->exists) {
                    $entry->forceFill([
                        'author_id' => $request->user()->id,
                        'contributor_id' => $request->user()->id,
                        'slug' => $draftSlug ?? 'aporte-'.Str::uuid(),
                    ]);
                }
                if ($isStory) {
                    $entry->forceFill([
                        'testimony_date' => $entry->testimony_date ?? today(),
                        'image_requested_at' => $submit && ($entry->media_id || !empty($entry->editorial_layout['images'])) ? now() : null,
                        'contributor_withdrawn_at' => $submit ? null : $entry->contributor_withdrawn_at,
                    ]);
                    if ($entry->exists) {
                        $entry->consent()->whereNull('withdrawn_at')->update([
                            'withdrawn_at' => now(),
                            'withdrawal_reason' => 'La persona autora cambió su envío. Se requiere revisar el consentimiento del nuevo texto.',
                        ]);
                    }
                }
                $entry->save();
                if ($isStory) EditorialComposition::linkAssets($entry);
                if ($submit && $isStory) EditorialComposition::snapshot($entry, $request->user(), 'submitted');

                if ($oldMedia && $oldMedia->id !== $entry->media_id) {
                    $oldMedia->delete();
                    DB::afterCommit(fn () => Storage::disk('local')->delete($oldMedia->path));
                }
                return $entry;

            });
        } catch (Throwable $error) {
            if ($newPath) {
                Storage::disk('local')->delete($newPath);
            }
            throw $error;
        }

        if ($automatic) {
            return response()->json([
                'id' => $entry->id, 'status' => 'draft',
                'version' => CommunityText::reviewVersion($entry),
                'editor_url' => route('community.editor', [$type, $entry->id]),
                'save_url' => route('community.save', [$type, $entry->id]),
                'autosave_url' => route('community.autosave', [$type, $entry->id]),
                'saved_at' => $entry->updated_at->toIso8601String(),
                'photo_url' => $isStory && $entry->media_id ? route('community.photo', $entry->id) : null,
            ])->header('Cache-Control', 'private, no-store');
        }
        $request->session()->flash('saved_form_draft', is_string($request->input('_draft_key')) ? $request->input('_draft_key') : null);
        return redirect()->route('community.index', ['tipo' => $type])->with(
            'success', $submit ? 'Enviamos tu texto a revisión editorial.' : 'Guardamos tu borrador.'
        );
    }

    public function autosave(Request $request, string $type, ?int $id = null)
    {
        $request->merge(['action' => 'draft']);

        return $this->save($request, $type, $id);
    }

    public function copy(Request $request, string $type, int $id)
    {
        $original = $this->owned($request, $type)->findOrFail($id);
        $copy = new (self::TYPES[$type]);
        $copy->forceFill(['title' => Str::limit($original->title, 160, '').' · copia', 'body' => $original->body,
            'public_name' => $original->public_name, 'slug' => 'aporte-'.Str::uuid(), 'status' => 'draft',
            'source' => 'Copia de un envío propio.', 'author_id' => $request->user()->id, 'contributor_id' => $request->user()->id]);
        if ($type === 'testimonio') $copy->forceFill(['editorial_layout' => $original->editorial_layout, 'testimony_date' => today()]);
        $copy->save();
        if ($type === 'testimonio') EditorialComposition::linkAssets($copy);
        return redirect()->route('community.editor', [$type, $copy->id])->with('success', 'Creamos un borrador independiente. El envío anterior conserva su versión y estado. Las fotos adjuntas fuera de la composición deben añadirse de nuevo.');
    }

    public function withdrawal(Request $request, string $type, int $id)
    {
        $entry = $this->owned($request, $type)->findOrFail($id);

        return view('community.withdraw', compact('entry', 'type'));
    }

    public function withdraw(Request $request, string $type, int $id)
    {
        $request->validate(['confirm' => ['accepted']]);

        DB::transaction(function () use ($request, $type, $id) {
            $entry = $this->owned($request, $type)->lockForUpdate()->findOrFail($id);

            if ($entry instanceof Testimonial) {
                $entry->consent()->whereNull('withdrawn_at')->update([
                    'withdrawn_at' => now(),
                    'withdrawal_reason' => 'Retiro solicitado directamente por la persona autora.',
                ]);
                $entry->forceFill(['contributor_withdrawn_at' => now(), 'image_requested_at' => null]);
            }

            $entry->forceFill([
                'status' => 'hidden',
                'submitted_at' => null,
                'reviewed_at' => null,
                'reviewer_id' => null,
                'published_at' => null,
            ])->save();
        });

        return redirect()->route('community.index', ['tipo' => $type])->with('success', 'Retiramos tu publicación. Ya no está disponible en el sitio público.');
    }

    public function photo(Request $request, int $id)
    {
        $story = $this->owned($request, 'testimonio')->with('media')->findOrFail($id);
        $media = $story->media;
        abort_unless($media?->path && Storage::disk('local')->exists($media->path), 404);

        return response()->file(Storage::disk('local')->path($media->path), [
            'Content-Type' => $media->mime_type,
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function opinions(?string $slug = null)
    {
        $published = Opinion::published();

        return $slug
            ? view('community.opinion', ['entry' => $published->where('slug', $slug)->firstOrFail()])
            : view('community.opinions', ['entries' => $published->latest('published_at')->paginate(12)]);
    }

    private function owned(Request $request, string $type): Builder
    {
        return self::TYPES[$type]::where('contributor_id', $request->user()->id);
    }
}
