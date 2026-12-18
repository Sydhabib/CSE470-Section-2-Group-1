<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransitAlert extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'resolved_at' => 'datetime'];
    public function route(): BelongsTo { return $this->belongsTo(ShuttleRoute::class, 'shuttle_route_id'); }
    public function vehicle(): BelongsTo { return $this->belongsTo(Vehicle::class); }
}
