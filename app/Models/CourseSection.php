<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CourseSection extends Model
{
    protected $guarded = ['id'];

    public function faculty(): BelongsTo { return $this->belongsTo(User::class, 'faculty_id'); }
    public function label(): string { return $this->course_code . '-' . $this->section; }
}
