<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TutorProfile extends Model
{
    protected $guarded = ['id'];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function slots(): HasMany { return $this->hasMany(TutorSlot::class)->orderByRaw("CASE day WHEN 'Sun' THEN 0 WHEN 'Mon' THEN 1 WHEN 'Tue' THEN 2 WHEN 'Wed' THEN 3 WHEN 'Thu' THEN 4 WHEN 'Fri' THEN 5 ELSE 6 END")->orderBy('start_time'); }
    public function sessions(): HasMany { return $this->hasMany(TutoringSession::class); }
    public function subjectList(): array { return array_values(array_filter(array_map('trim', explode(',', (string) $this->subjects)))); }
    public function codeList(): array { return array_values(array_filter(array_map('trim', explode(',', (string) $this->course_codes)))); }
}
