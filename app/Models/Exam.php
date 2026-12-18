<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exam extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['rules' => 'array', 'question_ids' => 'array', 'shuffle_questions' => 'boolean', 'shuffle_options' => 'boolean', 'is_published' => 'boolean'];
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'creator_id'); }
    public function attempts(): HasMany { return $this->hasMany(ExamAttempt::class); }
}
