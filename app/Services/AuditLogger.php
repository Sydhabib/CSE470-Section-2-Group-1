<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

// F55: one call per important action. Rows are chained by hash (see AuditLog).
class AuditLogger
{
    public static function record(string $action, ?Model $subject = null, array $details = []): AuditLog
    {
        $normalizedDetails = AuditLog::normalizeDetails($details);
        return DB::transaction(function () use ($action, $subject, $normalizedDetails) {
            $last = AuditLog::orderByDesc('id')->lockForUpdate()->first();
            $row = [
                'actor_id' => auth()->id(),
                'action' => $action,
                'subject_type' => $subject ? class_basename($subject) : null,
                'subject_id' => $subject?->getKey(),
                'details' => $normalizedDetails,
                'ip' => request()?->ip(),
                'prev_hash' => $last?->hash ?? str_repeat('0', 64),
                'created_at' => now()->format('Y-m-d H:i:s'),
            ];
            $row['hash'] = AuditLog::computeHash($row);
            return AuditLog::create($row);
        }, 3);
    }
}