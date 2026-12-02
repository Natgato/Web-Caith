<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Opinion;
use App\Models\SiteNotification;
use App\Models\User;
use App\Services\NotificationCenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationCenterTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_requests_notify_administrators_without_exposing_personal_details(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        User::factory()->create();
        $message = ContactMessage::create([
            'kind' => 'consulta', 'name' => 'Persona ficticia', 'email' => 'ficticia@example.test',
            'message' => 'Mensaje privado de prueba.', 'consented_at' => now(), 'privacy_version' => 'prueba',
        ]);
        $notice = SiteNotification::sole();
        $this->assertSame($admin->id, $notice->user_id);
        $this->assertStringNotContainsString('Persona ficticia', $notice->summary);
        $this->assertStringNotContainsString('ficticia@example.test', $notice->summary);
        $this->assertStringContainsString('/admin/bandeja/contacto/'.$message->id, $notice->destination);
        app(NotificationCenter::class)->feed($admin);
        app(NotificationCenter::class)->feed($admin->fresh());
        $this->assertDatabaseCount('site_notifications', 1);
        $message->delete();
        $this->assertDatabaseCount('site_notifications', 0);
    }

    public function test_editorial_updates_and_read_actions_are_scoped_to_the_account(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $writer = User::factory()->create();
        $other = User::factory()->create();
        $entry = $this->opinion($writer, 'review');
        $this->assertSame(1, SiteNotification::where('user_id', $admin->id)->count());
        $this->assertSame(1, SiteNotification::where('user_id', $writer->id)->count());
        $entry->forceFill(['status' => 'published', 'reviewer_id' => $admin->id, 'reviewed_at' => now(), 'published_at' => now()])->save();
        $notice = SiteNotification::where('user_id', $writer->id)->latest('id')->firstOrFail();
        $this->assertStringContainsString('Publicado', $notice->title);
        $this->actingAs($other)->postJson('/notificaciones/'.$notice->id.'/leer')->assertNotFound();
        $this->actingAs($writer)->postJson('/notificaciones/'.$notice->id.'/leer')->assertOk();
        $this->assertNotNull($notice->fresh()->read_at);
        $this->actingAs($writer)->postJson('/notificaciones/leer-todas', ['through' => $notice->id])->assertOk();
        $this->assertSame(0, SiteNotification::where('user_id', $writer->id)->whereNull('read_at')->count());
        $this->assertSame(1, SiteNotification::where('user_id', $admin->id)->whereNull('read_at')->count());
        $this->getJson('/notificaciones')->assertOk()->assertJsonPath('user_id', $writer->id)->assertJsonPath('unread_count', 0);
    }

    public function test_autosaved_drafts_do_not_generate_notification_spam(): void
    {
        User::factory()->create(['is_admin' => true]);
        $writer = User::factory()->create();
        $entry = $this->opinion($writer, 'draft');
        $entry->update(['body' => 'Texto actualizado del borrador, sin enviar a revisión.']);
        $this->assertDatabaseCount('site_notifications', 0);
    }

    private function opinion(User $writer, string $state): Opinion
    {
        $entry = new Opinion;
        $entry->forceFill([
            'title' => 'Opinión ficticia de prueba', 'slug' => 'prueba-'.Str::uuid(),
            'body' => 'Contenido ficticio sin datos personales.', 'public_name' => 'Firma ficticia',
            'author_id' => $writer->id, 'contributor_id' => $writer->id,
            'status' => $state, 'submitted_at' => $state === 'review' ? now() : null,
        ])->save();

        return $entry;
    }
}
