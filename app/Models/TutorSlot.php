<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TutorSlot extends Model
{
    protected $guarded = ['id'];

    public function profile(): BelongsTo { return $this->belongsTo(TutorProfile::class, 'tutor_profile_id'); }
}
