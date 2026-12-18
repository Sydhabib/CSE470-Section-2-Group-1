<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TutoringSession extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['starts_at' => 'datetime'];
    public function tutor(): BelongsTo { return $this->belongsTo(TutorProfile::class, 'tutor_profile_id'); }
    public function student(): BelongsTo { return $this->belongsTo(User::class, 'student_id'); }
}
