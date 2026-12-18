<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceSession extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['expires_at' => 'datetime'];
    public function records(): HasMany { return $this->hasMany(AttendanceRecord::class); }
    public function section(): BelongsTo { return $this->belongsTo(CourseSection::class, 'course_section_id'); }
    public function room(): BelongsTo { return $this->belongsTo(Room::class); }
    public function isOpen(): bool { return $this->expires_at->isFuture(); }
}
