<?php

namespace App\Models\Traits;

use App\Models\ActivityLog;

trait LogsActivity
{
    public function logActivity(string $action, $subject, ?array $payload = null): void
    {
        ActivityLog::create([
            'user_id' => auth()->id() ?? $this->id ?? 1,
            'action' => $action,
            'subject_type' => get_class($subject),
            'subject_id' => $subject->id,
            'payload' => $payload,
        ]);
    }
}
