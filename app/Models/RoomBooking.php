<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomBooking extends Model
{
    protected $fillable = [
        'room_id',
        'booked_by',
        'course_or_event',
        'attendee_count',
        'booking_date',
        'start_time',
        'end_time',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'booked_by');
    }

    public static function findConflict(int $roomId, string $date, string $start, string $end): ?self
    {
        return self::with('user')
            ->where('room_id', $roomId)
            ->whereDate('booking_date', $date)
            ->where('status', 'confirmed')
            ->where('start_time', '<', $end)
            ->where('end_time', '>', $start)
            ->first();
    }
}
