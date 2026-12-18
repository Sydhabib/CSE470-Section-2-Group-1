<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RentalDispute extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['resolved_at' => 'datetime'];
    public function rental(): BelongsTo { return $this->belongsTo(Rental::class); }
    public function raiser(): BelongsTo { return $this->belongsTo(User::class, 'raised_by'); }
    public function events(): HasMany { return $this->hasMany(DisputeEvent::class)->orderBy('id'); }
}
