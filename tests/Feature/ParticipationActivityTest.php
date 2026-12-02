<?php

namespace Tests\Feature;

use App\Models\ParticipationRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParticipationActivityTest extends TestCase
{
    use RefreshDatabase;

    public function test_activity_must_be_available_and_is_preserved_encrypted(): void
    {
        config(['caith.forms_enabled' => true]);
        $data = ['kind' => 'actividades', 'name' => 'Persona ficticia', 'email' => 'ejemplo@example.test',
            'message' => 'Solicito información de prueba sobre las próximas actividades.', 'privacy_consent' => '1'];
        $this->post('/participa', $data)->assertSessionHasErrors('activity');
        $this->post('/participa', $data + ['activity' => 'inventada'])->assertSessionHasErrors('activity');
        $this->assertDatabaseCount('participation_requests', 0);
        $this->post('/participa', $data + ['activity' => 'proximas-actividades'])->assertSessionHasNoErrors();
        $record = ParticipationRequest::firstOrFail();
        $label = config('caith.participation_activities.proximas-actividades');
        $this->assertSame($label, $record->activity);
        $this->assertNotSame($label, $record->getRawOriginal('activity'));
        $this->assertArrayNotHasKey('activity', $record->toArray());
    }
}
