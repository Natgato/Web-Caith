<?php

namespace App\Observers;

use App\Models\EditorialRecord;
use App\Services\NotificationCenter;

class EditorialNotificationObserver
{
    public function saved(EditorialRecord $record): void
    {
        app(NotificationCenter::class)->editorialChanged($record);
    }

    public function deleted(EditorialRecord $record): void
    {
        app(NotificationCenter::class)->removeSubject($record);
    }
}
