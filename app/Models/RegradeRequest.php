<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RegradeRequest extends Model
{
    protected $guarded = ['id'];

    public function attempt(): BelongsTo { return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id'); }
    public function student(): BelongsTo { return $this->belongsTo(User::class, 'student_id'); }
}
