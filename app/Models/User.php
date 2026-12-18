<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'name',
        'email',
        'student_id',
        'password',
        'role',
        'is_suspended',
        'flag_reason',
        'violation_count',
        'suspended_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_suspended' => 'boolean',
            'suspended_at' => 'datetime',
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(RoomBooking::class, 'booked_by');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isFaculty(): bool
    {
        return $this->role === 'faculty';
    }

    public function isTutor(): bool
    {
        return $this->role === 'tutor';
    }

    public function isActive(): bool
    {
        return !$this->is_suspended;
    }
}
