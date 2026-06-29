<?php

namespace App\Services;

use App\Models\ActionLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ActionLogService
{
    public static function record(?User $user, string $action, string $description, ?Model $subject = null): void
    {
        if (! $user || ! in_array($user->role, ['admin', 'finance', 'logistics'], true)) {
            return;
        }

        $request = request();

        ActionLog::create([
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'description' => $description,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'action_at' => now(),
        ]);
    }
}
