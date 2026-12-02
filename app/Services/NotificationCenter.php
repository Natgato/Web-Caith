<?php

namespace App\Services;

use App\Models\ContactMessage;
use App\Models\EditorialRecord;
use App\Models\Opinion;
use App\Models\ParticipationRequest;
use App\Models\SiteNotification;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\VisitorSubmission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NotificationCenter
{
    public function feed(User $user): array
    {
        $this->initialize($user);
        $query = SiteNotification::where('user_id', $user->id);

        return [
            'user_id' => $user->id,
            'items' => (clone $query)->latest('id')->limit(20)->get()->map(fn ($notice) => [
                'id' => $notice->id, 'title' => $notice->title, 'summary' => $notice->summary,
                'url' => url($notice->destination), 'read' => $notice->read_at !== null,
                'created_at' => $notice->created_at->toIso8601String(),
                'date_label' => $notice->created_at->copy()->timezone('America/Lima')->format('d/m H:i'),
                'read_url' => route('notifications.read', $notice->id),
            ])->all(),
            'unread_count' => (clone $query)->whereNull('read_at')->count(),
            'latest_id' => (int) (clone $query)->max('id'),
        ];
    }

    private function initialize(User $user): void
    {
        if ($user->notifications_started_at) return;
        DB::transaction(function () use ($user) {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ($locked->notifications_started_at) return;
            if ($locked->is_admin) {
                foreach (EditorialRegistry::modules() as $module => $spec) {
                    $spec['model']::where('status', 'review')->latest('updated_at')->limit(15)->get()
                        ->each(fn ($record) => $this->adminReview($record, $locked, $module));
                }
                foreach ([ContactMessage::class, ParticipationRequest::class] as $model) {
                    $model::where('status', 'pending')->latest('created_at')->limit(20)->get()
                        ->each(fn ($record) => $this->inbox($record, $locked));
                }
            } else {
                foreach ([Opinion::class, Testimonial::class] as $model) {
                    $model::where('contributor_id', $locked->id)->whereIn('status', ['review', 'published', 'hidden', 'archived'])
                        ->latest('updated_at')->limit(15)->get()->each(fn ($record) => $this->ownerUpdate($record, $locked));
                }
            }
            $locked->forceFill(['notifications_started_at' => now()])->save();
            $user->notifications_started_at = $locked->notifications_started_at;
        });
    }

    public function editorialChanged(EditorialRecord $record): void
    {
        $changed = $record->wasRecentlyCreated || $record->wasChanged(['status', 'review_feedback', 'submitted_at']);
        if (!$changed) return;
        if ($record->status === 'review') {
            foreach (EditorialRegistry::modules() as $module => $spec) {
                if ($record instanceof $spec['model']) {
                    User::where('is_admin', true)->each(fn ($admin) => $this->adminReview($record, $admin, $module));
                    break;
                }
            }
        }
        if (($record instanceof Opinion || $record instanceof Testimonial) && $record->contributor_id
            && ($record->status !== 'draft' || $record->wasChanged('review_feedback'))) {
            $owner = User::find($record->contributor_id);
            if ($owner && !$owner->is_admin) $this->ownerUpdate($record, $owner);
        }
    }

    private function event(EditorialRecord $record): string
    {
        return implode('|', [get_class($record), $record->id, $record->status, $record->updated_at?->format('U.u'),
            $record->getRawOriginal('submitted_at'), $record->review_feedback ?? '']);
    }

    private function adminReview(EditorialRecord $record, User $admin, string $module): void
    {
        $this->deliver($admin, 'review|'.$this->event($record), $record,
            'Contenido pendiente de revisión', Str::limit($record->title, 160), route('admin.content.edit', [$module, $record->id]));
    }

    private function ownerUpdate(EditorialRecord $record, User $owner): void
    {
        $kind = $record instanceof Testimonial ? 'testimonio' : 'opinion';
        $label = $kind === 'testimonio' ? 'Tu testimonio' : 'Tu opinión';
        $state = EditorialRegistry::STATES[$record->status] ?? $record->status;
        $this->deliver($owner, 'owner|'.$this->event($record), $record, $label.': '.$state,
            Str::limit($record->title, 130).($record->review_feedback ? ' · Hay una nota del equipo editorial.' : ''),
            route('community.editor', [$kind, $record->id]));
    }

    public function inboxCreated(VisitorSubmission $record): void
    {
        User::where('is_admin', true)->each(fn ($admin) => $this->inbox($record, $admin));
    }

    private function inbox(VisitorSubmission $record, User $admin): void
    {
        $box = $record instanceof ParticipationRequest ? 'participacion' : 'contacto';
        $this->deliver($admin, 'inbox|'.get_class($record).'|'.$record->id, $record,
            $box === 'participacion' ? 'Nueva solicitud de participación' : 'Nuevo mensaje de contacto',
            'Solicitud '.$record->id.' · Pendiente de revisión.', route('admin.inbox.show', [$box, $record->id]));
    }

    private function deliver(User $user, string $event, $subject, string $title, string $summary, string $destination): void
    {
        // Store relative paths so notices remain valid under Apache and artisan serve.
        $basePath = rtrim(parse_url(url('/'), PHP_URL_PATH) ?? '', '/');
        $path = parse_url($destination, PHP_URL_PATH) ?: '/';
        if ($basePath && str_starts_with($path, $basePath.'/')) $path = substr($path, strlen($basePath));
        SiteNotification::firstOrCreate(['user_id' => $user->id, 'event_key' => hash('sha256', $event)], [
            'subject_type' => get_class($subject), 'subject_id' => $subject->id,
            'title' => $title, 'summary' => $summary, 'destination' => $path,
        ]);
    }

    public function removeSubject($record): void
    {
        SiteNotification::where('subject_type', get_class($record))->where('subject_id', $record->id)->delete();
    }
}
