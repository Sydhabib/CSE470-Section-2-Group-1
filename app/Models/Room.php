<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    protected $fillable = [
        'room_code',
        'building',
        'room_type',
        'capacity',
        'equipment_summary',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(RoomBooking::class);
    }

    public function scopeFilter(Builder $q, array $filters): Builder
    {
        if (!empty($filters['search'])) {
            $s = $filters['search'];
            $q->where(function ($sub) use ($s) {
                $sub->where('room_code', 'like', "%{$s}%")
                    ->orWhere('building', 'like', "%{$s}%")
                    ->orWhere('equipment_summary', 'like', "%{$s}%");
            });
        }

        if (!empty($filters['building'])) {
            $q->where('building', $filters['building']);
        }

        if (!empty($filters['room_type'])) {
            $q->where('room_type', $filters['room_type']);
        }

        if (!empty($filters['min_capacity'])) {
            $q->where('capacity', '>=', (int) $filters['min_capacity']);
        }

        return $q;
    }

    public function isAvailableForSlot(string $date, string $start, string $end): bool
    {
        if (!$this->is_active) {
            return false;
        }

        return !$this->bookings()
            ->whereDate('booking_date', $date)
            ->where('status', 'confirmed')
            ->where('start_time', '<', $end)
            ->where('end_time', '>', $start)
            ->exists();
    }
}
