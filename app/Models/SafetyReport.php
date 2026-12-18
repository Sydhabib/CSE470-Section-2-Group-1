<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SafetyReport extends Model
{
    protected $guarded = ['id'];

    public function reporter(): BelongsTo { return $this->belongsTo(User::class, 'reporter_id'); }
    public function reported(): BelongsTo { return $this->belongsTo(User::class, 'reported_user_id'); }
}
