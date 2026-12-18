<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use JsonException;
use LogicException;

// F55: append-only log. Each row stores the hash of the row before it,
// so changing or deleting an old row breaks the chain and firstBrokenId() finds it.
class AuditLog extends Model
{
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $casts = ['details' => 'array', 'created_at' => 'datetime'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Audit log rows cannot be changed.'));
        static::deleting(fn () => throw new LogicException('Audit log rows cannot be deleted.'));
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public static function normalizeDetails(array $details): array
    {
        $decoded = json_decode(
            json_encode($details, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
        return self::canonicalize(is_array($decoded) ? $decoded : []);
    }

    private static function canonicalize(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }
        if (array_is_list($value)) {
            return array_map(fn ($item) => self::canonicalize($item), $value);
        }
        ksort($value, SORT_STRING);
        foreach ($value as $k => $v) {
            $value[$k] = self::canonicalize($v);
        }
        return $value;
    }

    public static function computeHash(array $row): string
    {
        $rawDetails = $row['details'] ?? [];
        if (!is_array($rawDetails)) {
            throw new JsonException('Audit log details must be an array.');
        }
        $payload = [
            (string) ($row['prev_hash'] ?? ''),
            array_key_exists('actor_id', $row) && $row['actor_id'] !== null ? (string) $row['actor_id'] : null,
            (string) ($row['action'] ?? ''),
            array_key_exists('subject_type', $row) && $row['subject_type'] !== null ? (string) $row['subject_type'] : null,
            array_key_exists('subject_id', $row) && $row['subject_id'] !== null ? (string) $row['subject_id'] : null,
            static::normalizeDetails($rawDetails),
            (string) ($row['created_at'] ?? ''),
        ];
        return hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    // walks the chain from the first row; returns the id of the first broken row, or null
    public static function firstBrokenId(): ?int
    {
        $prev = str_repeat('0', 64);
        foreach (static::orderBy('id')->cursor() as $log) {
            if (!is_string($log->prev_hash) || !is_string($log->hash) || !hash_equals($prev, $log->prev_hash)) {
                return $log->id;
            }
            $rawDetails = $log->getRawOriginal('details');
            if (!is_string($rawDetails)) {
                return $log->id;
            }
            try {
                $details = json_decode($rawDetails, true, 512, JSON_THROW_ON_ERROR);
                if (!is_array($details)) {
                    return $log->id;
                }
                $row = [
                    'prev_hash' => $log->prev_hash,
                    'actor_id' => $log->actor_id,
                    'action' => $log->action,
                    'subject_type' => $log->subject_type,
                    'subject_id' => $log->subject_id,
                    'details' => $details,
                    'created_at' => $log->getRawOriginal('created_at'),
                ];
                if (!hash_equals(static::computeHash($row), $log->hash)) {
                    return $log->id;
                }
            } catch (JsonException) {
                return $log->id;
            }
            $prev = $log->hash;
        }
        return null;
    }
}