<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['options' => 'array', 'correct_answer' => 'array', 'rubric_keywords' => 'array', 'max_points' => 'float'];
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'creator_id'); }
    public function isObjective(): bool { return in_array($this->question_type, ['mcq', 'multi_select'], true); }
    // correct_answer is stored as {"value": ...} so a plain string also fits a JSON column
    public function answerKey() { return $this->correct_answer['value'] ?? null; }
}
