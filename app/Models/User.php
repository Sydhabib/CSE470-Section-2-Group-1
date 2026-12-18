<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    private ?array $permissionCache = null;

    protected $fillable = [
        'name',
        'email',
        'student_id',
        'department',
        'password',
        'role',
        'is_verified',
        'verification_code',
        'verification_expires_at',
        'id_status',
        'id_document_path',
        'id_document_hash',
        'id_review_note',
        'id_reviewed_by',
        'trust_score',
        'is_suspended',
        'flag_reason',
        'violation_count',
        'suspended_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'verification_code',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_suspended' => 'boolean',
            'is_verified' => 'boolean',
            'suspended_at' => 'datetime',
            'verification_expires_at' => 'datetime',
            'trust_score' => 'float',
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(RoomBooking::class, 'booked_by');
    }

    public function tutorProfile(): HasOne
    {
        return $this->hasOne(TutorProfile::class);
    }

    public function flags(): HasMany
    {
        return $this->hasMany(UserFlag::class);
    }

    public function trustEvents(): HasMany
    {
        return $this->hasMany(TrustEvent::class)->latest();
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

    public function isDriver(): bool
    {
        return $this->role === 'driver';
    }

    public function isActive(): bool
    {
        return !$this->is_suspended;
    }

    // F3: admin has every permission; other roles read the role_permissions matrix
    public function hasPermission(string $permission): bool
    {
        if ($this->isAdmin()) {
            return true;
        }
        // read once per request for this user object
        $this->permissionCache ??= RolePermission::where('role', $this->role)->pluck('permission')->all();
        return in_array($permission, $this->permissionCache, true);
    }

    public function trustLabel(): string
    {
        return match (true) {
            $this->trust_score >= 80 => 'Trusted',
            $this->trust_score >= 60 => 'Good',
            $this->trust_score >= 40 => 'Neutral',
            $this->trust_score >= 25 => 'Low',
            default => 'Restricted',
        };
    }
}
