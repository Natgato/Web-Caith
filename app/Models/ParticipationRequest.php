<?php

namespace App\Models;

class ParticipationRequest extends VisitorSubmission
{
    protected function casts(): array
    {
        return parent::casts() + ['activity' => 'encrypted'];
    }

    protected $hidden = ['name', 'email', 'phone', 'message', 'availability', 'activity', 'internal_notes'];
}
