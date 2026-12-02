<?php

namespace App\Observers;

use App\Models\VisitorSubmission;
use App\Services\NotificationCenter;

class InboxNotificationObserver
{
    public function created(VisitorSubmission $record): void
    {
        app(NotificationCenter::class)->inboxCreated($record);
    }

    public function deleted(VisitorSubmission $record): void
    {
        app(NotificationCenter::class)->removeSubject($record);
    }
}
