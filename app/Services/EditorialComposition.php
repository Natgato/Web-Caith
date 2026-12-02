<?php
namespace App\Services;

use App\Models\{EditorialAsset, EditorialRecord, User};
use Illuminate\Support\Facades\{DB, Validator};
use Illuminate\Validation\ValidationException;

class EditorialComposition
{
    public static function validate(mixed $raw, User $user, ?EditorialRecord $record = null): ?array
    {
        if ($raw === null || $raw === '') return null;
        if (is_string($raw)) {
            if (strlen($raw) > 64000) throw ValidationException::withMessages(['editorial_layout' => 'La composición es demasiado grande.']);
            $raw = json_decode($raw, true);
        }
        $data = Validator::make(['layout' => $raw], [
            'layout' => 'required|array:version,font,size,images,subtitle,heading,headerHeight,columns,sections,template,report',
            'layout.version' => 'required|integer|in:1,2',
            'layout.subtitle' => 'sometimes|nullable|string|max:500',
            'layout.headerHeight' => 'sometimes|required|integer|between:120,1000',
            'layout.columns' => 'sometimes|required|integer|in:1,2',
            'layout.template' => 'sometimes|required|in:free,reportaje-caith',
            'layout.report' => 'sometimes|required|array:heroId,secondaryId,footerId,byline,sectionLabel,dropCap',
            'layout.report.heroId' => 'nullable|integer',
            'layout.report.secondaryId' => 'nullable|integer',
            'layout.report.footerId' => 'nullable|integer',
            'layout.report.byline' => 'nullable|string|max:120',
            'layout.report.sectionLabel' => 'nullable|string|max:80',
            'layout.report.dropCap' => 'sometimes|boolean',
            'layout.heading' => 'sometimes|required|array:x,y,width,size,align,layer,color,font,italicText',
            'layout.heading.italicText' => 'sometimes|nullable|string|max:100',
            'layout.heading.x' => 'required_with:layout.heading|numeric|between:0,100',
            'layout.heading.y' => 'required_with:layout.heading|numeric|between:0,900',
            'layout.heading.width' => 'required_with:layout.heading|numeric|between:30,100',
            'layout.heading.size' => 'required_with:layout.heading|integer|between:28,96',
            'layout.heading.align' => 'required_with:layout.heading|in:left,center,right',
            'layout.heading.layer' => 'required_with:layout.heading|in:front,back',
            'layout.heading.color' => 'required_with:layout.heading|in:wine,paper',
            'layout.heading.font' => 'required_with:layout.heading|in:Barlow,Cormorant Garamond',
            'layout.sections' => 'sometimes|array|max:10',
            'layout.sections.*' => 'array:id,title,body,kind,columns,side',
            'layout.sections.*.side' => 'sometimes|required|in:left,right,full',
            'layout.sections.*.id' => 'required|uuid|distinct',
            'layout.sections.*.title' => 'nullable|string|max:180',
            'layout.sections.*.body' => 'nullable|string|max:4000',
            'layout.sections.*.kind' => 'required|in:text,quote,note',
            'layout.sections.*.columns' => 'required|integer|in:1,2',
            'layout.font' => 'required|in:Barlow,Cormorant Garamond',
            'layout.size' => 'required|integer|between:15,22',
            'layout.images' => 'present|array|max:5',
            'layout.images.*' => 'array:id,x,y,width,padding,wrap,alt,crop,focusX,focusY,caption,credit',
            'layout.images.*.id' => 'required|integer|distinct',
            'layout.images.*.x' => 'required|numeric|between:0,100',
            'layout.images.*.y' => 'required|numeric|between:0,3000',
            'layout.images.*.width' => 'required|numeric|between:20,100',
            'layout.images.*.padding' => 'required|numeric|between:6,40',
            'layout.images.*.wrap' => 'required|in:alpha,rect,block',
            'layout.images.*.alt' => 'required|string|max:250',
            'layout.images.*.crop' => 'sometimes|required|in:none,circle,oval,arch,diagonal,torn',
            'layout.images.*.focusX' => 'sometimes|required|numeric|between:0,100',
            'layout.images.*.focusY' => 'sometimes|required|numeric|between:0,100',
            'layout.images.*.caption' => 'sometimes|nullable|string|max:300',
            'layout.images.*.credit' => 'sometimes|nullable|string|max:180',
        ])->validate()['layout'];
        $ids = array_column($data['images'], 'id');
        foreach (['heroId', 'secondaryId', 'footerId'] as $role) {
            if (!empty($data['report'][$role]) && !in_array($data['report'][$role], $ids, true)) {
                throw ValidationException::withMessages(['editorial_layout' => 'Selecciona para la plantilla una imagen incluida en esta composición.']);
            }
        }
        $existing = array_column($record?->editorial_layout['images'] ?? [], 'id');
        foreach ($data['images'] as $image) {
            $asset = EditorialAsset::find($image['id']);
            if (!$asset || ((int)$asset->user_id !== (int)$user->id && !($user->is_admin && in_array($asset->id, $existing)))) {
                throw ValidationException::withMessages(['editorial_layout' => 'Una imagen no pertenece a este documento o a tu cuenta.']);
            }
        }
        return $data;
    }

    public static function snapshot(EditorialRecord $record, User $actor, string $event): void
    {
        $document = ['title' => $record->title, 'body' => $record->body, 'public_name' => $record->public_name,
            'layout' => $record->editorial_layout, 'media_id' => $record->media_id, 'engine' => 'pretext-1.0.0/caith-'.($record->editorial_layout['version'] ?? 1)];
        DB::table('editorial_versions')->insert(['record_type' => $record->getTable(), 'record_id' => $record->id,
            'event' => $event, 'checksum' => hash('sha256', json_encode($document)), 'document' => json_encode($document),
            'user_id' => $actor->id, 'created_at' => now()]);
    }

    public static function linkAssets(EditorialRecord $record): void
    {
        DB::table('editorial_asset_links')->where('record_type', $record->getTable())->where('record_id', $record->id)->delete();
        $images = $record->editorial_layout['images'] ?? [];
        if (($record->editorial_layout['template'] ?? '') === 'reportaje-caith') {
            $roles = array_values(array_intersect_key($record->editorial_layout['report'] ?? [], array_flip(['heroId', 'secondaryId', 'footerId'])));
            $images = array_filter($images, fn ($image) => in_array($image['id'], $roles, true));
        }
        foreach ($images as $image) {
            DB::table('editorial_asset_links')->insert(['asset_id' => $image['id'], 'record_type' => $record->getTable(), 'record_id' => $record->id]);
        }
    }
}
