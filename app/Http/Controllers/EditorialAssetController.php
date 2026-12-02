<?php
namespace App\Http\Controllers;

use App\Models\{EditorialAsset, Page, Post, Testimonial};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class EditorialAssetController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate(['image' => 'required|image|mimes:png,jpg,jpeg,webp|max:3072|dimensions:max_width=5000,max_height=5000', 'alt' => 'required|string|max:250']);
        $file = $request->file('image'); [$width, $height] = getimagesize($file->getRealPath());
        abort_if($width * $height > 24000000 || $width / $height < .15 || $width / $height > 6, 422, 'La imagen tiene dimensiones no admitidas.');
        $path = $file->store('editorial-privado', 'local');
        try {
            $asset = EditorialAsset::create(['user_id' => $request->user()->id, 'path' => $path, 'mime' => $file->getMimeType(), 'alt' => $data['alt'], 'width' => $width, 'height' => $height]);
        } catch (\Throwable $error) { Storage::disk('local')->delete($path); throw $error; }
        return response()->json(['id' => $asset->id, 'url' => route('editorial.asset', $asset), 'alt' => $asset->alt], 201)->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, EditorialAsset $asset)
    {
        $private = $request->user() && ($request->user()->is_admin || $request->user()->id === $asset->user_id);
        if (!$private) {
            $linked = fn ($table) => DB::table('editorial_asset_links')->where('asset_id', $asset->id)->where('record_type', $table)->select('record_id');
            $public = Page::published()->whereIn('id', $linked('pages'))->exists() || Post::published()->whereIn('id', $linked('posts'))->exists();
            if (!$public) {
                $public = Testimonial::authorized()->whereIn('id', $linked('testimonials'))->whereHas('consent', fn ($q) => $q->active()->where('allow_image', true))->with('consent')->get()
                    ->contains(fn ($story) => Storage::disk('local')->exists($story->consent->evidence_path));
            }
            abort_unless($public, 404);
        }
        abort_unless(Storage::disk('local')->exists($asset->path), 404);
        return response()->file(Storage::disk('local')->path($asset->path), ['Content-Type' => $asset->mime, 'Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex']);
    }
}
