<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PublicSiteController;
use App\Http\Requests\EditorialRequest;
use App\Models\Media;
use App\Models\Page;
use App\Services\EditorialRegistry;
use App\Services\EditorialService;
use Illuminate\Http\Request;

class ContentController extends Controller
{
    public function index(Request $request, string $module)
    {
        $spec = EditorialRegistry::get($module);
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:120'], 'status' => ['nullable', 'in:draft,review,published,hidden,archived']]);
        $query = $spec['model']::query()->when($module === 'galeria', fn ($q) => $q->where(fn ($photos) => $photos->whereNull('path')->orWhere('path', 'not like', 'testimonios-privados/%')))->when($filters['q'] ?? null, fn ($q, $value) => $q->where('title', 'like', '%'.$value.'%'))
            ->when($filters['status'] ?? null, fn ($q, $value) => $q->where('status', $value));

        return view('admin.content-index', ['module' => $module, 'spec' => $spec, 'records' => $query->latest('updated_at')->paginate(15)->withQueryString()]);
    }

    public function create(string $module)
    {
        $spec = EditorialRegistry::get($module);

        return $this->editor($module, new $spec['model']);
    }

    public function edit(string $module, int $id)
    {
        $spec = EditorialRegistry::get($module);

        return $this->editor($module, $spec['model']::findOrFail($id));
    }

    public function previewPage(int $id)
    {
        $page = Page::findOrFail($id);

        return response(app(PublicSiteController::class)->renderPage($page->slug, $page, true))
            ->header('X-Robots-Tag', 'noindex, nofollow')->header('Cache-Control', 'private, no-store');
    }

    public function preview(string $module, int $id)
    {
        abort_unless(in_array($module, ['paginas', 'publicaciones', 'testimonios', 'opiniones']), 404);
        $spec = EditorialRegistry::get($module);
        $record = $spec['model']::findOrFail($id);
        if ($record->contributor_id) {
            $submitted = \Illuminate\Support\Facades\DB::table('editorial_versions')->where('record_type', $record->getTable())
                ->where('record_id', $record->id)->where('event', 'submitted')->latest('id')->first();
            if ($submitted) {
                $document = json_decode($submitted->document, true);
                $record->forceFill(['title' => $document['title'], 'body' => $document['body'], 'public_name' => $document['public_name'],
                    'editorial_layout' => $document['layout'], 'media_id' => $document['media_id']]);
            }
        }
        return response()->view('admin.content-preview', compact('record', 'module'))
            ->header('Cache-Control', 'private, no-store')->header('X-Robots-Tag', 'noindex, nofollow');
    }

    private function editor(string $module, $record)
    {
        abort_if($record instanceof Media && str_starts_with($record->path ?? '', 'testimonios-privados/'), 404);

        return view('admin.content-edit', ['module' => $module, 'record' => $record, 'spec' => EditorialRegistry::get($module),
            'mediaOptions' => Media::where(fn ($photos) => $photos->where('restricted_to_testimonial', false)->orWhere('id', $record->media_id))->orderBy('title')->get(), 'states' => EditorialRegistry::STATES]);
    }

    public function store(EditorialRequest $request, string $module, EditorialService $service)
    {
        $spec = EditorialRegistry::get($module);
        $record = $service->save($module, new $spec['model'], $request->validated(), $request->user(), $request->file('asset_file'));
        $request->session()->flash('saved_form_draft', is_string($request->input('_draft_key')) ? $request->input('_draft_key') : null);

        return redirect()->route('admin.content.edit', [$module, $record->id])->with('success', $this->savedMessage($module, $record));
    }

    public function update(EditorialRequest $request, string $module, int $id, EditorialService $service)
    {
        $spec = EditorialRegistry::get($module);
        $record = $service->save($module, $spec['model']::findOrFail($id), $request->validated(), $request->user(), $request->file('asset_file'));
        $request->session()->flash('saved_form_draft', is_string($request->input('_draft_key')) ? $request->input('_draft_key') : null);

        return redirect()->route('admin.content.edit', [$module, $id])->with('success', $this->savedMessage($module, $record));
    }

    private function savedMessage(string $module, $record): string
    {
        if ($module === 'paginas') {
            return $record->isPublished()
                ? 'Página publicada. Puedes abrirla desde aquí y encontrarla en Explora.'
                : 'Página guardada sin publicar. Puedes abrir su vista previa; para mostrarla en la web elige Publicado y confirma la revisión.';
        }

        return 'Contenido guardado.';
    }

    public function destroy(string $module, int $id, EditorialService $service)
    {
        $spec = EditorialRegistry::get($module);
        $service->delete($spec['model']::findOrFail($id));

        return redirect()->route('admin.content.index', $module)->with('success', 'Contenido eliminado y archivos privados asociados retirados cuando corresponde.');
    }
}
