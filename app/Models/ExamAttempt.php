<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamAttempt extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['question_order' => 'array', 'answers' => 'array', 'breakdown' => 'array', 'started_at' => 'datetime', 'last_saved_at' => 'datetime', 'submitted_at' => 'datetime', 'final_score' => 'float', 'max_score' => 'float', 'objective_score' => 'float', 'subjective_score' => 'float', 'override_delta' => 'float'];
    public function exam(): BelongsTo { return $this->belongsTo(Exam::class); }
    public function student(): BelongsTo { return $this->belongsTo(User::class, 'student_id'); }
    public function events(): HasMany { return $this->hasMany(ExamEvent::class); }
    public function regrades(): HasMany { return $this->hasMany(RegradeRequest::class); }
    public function percentage(): float { return $this->max_score > 0 ? round($this->final_score / $this->max_score * 100, 1) : 0.0; }
}
