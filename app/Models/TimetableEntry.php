<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TimetableEntry extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['exam_date' => 'date'];
    public function section(): BelongsTo { return $this->belongsTo(CourseSection::class, 'course_section_id'); }
    public function room(): BelongsTo { return $this->belongsTo(Room::class); }
}
