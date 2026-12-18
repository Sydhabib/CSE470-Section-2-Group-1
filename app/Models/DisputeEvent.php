<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DisputeEvent extends Model
{
    protected $guarded = ['id'];

    public function actor(): BelongsTo { return $this->belongsTo(User::class, 'actor_id'); }
}
