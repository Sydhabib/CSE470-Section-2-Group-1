<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['lat' => 'float', 'lng' => 'float', 'speed_kmh' => 'float', 'last_ping_at' => 'datetime'];
    public function route(): BelongsTo { return $this->belongsTo(ShuttleRoute::class, 'shuttle_route_id'); }
    public function loadPercent(): int { return $this->capacity ? (int) round($this->occupancy / $this->capacity * 100) : 0; }
}
