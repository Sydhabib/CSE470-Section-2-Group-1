<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShuttleRoute extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];
    public function stops(): HasMany { return $this->hasMany(RouteStop::class)->orderBy('seq'); }
    public function departures(): HasMany { return $this->hasMany(RouteDeparture::class)->orderBy('departure_time'); }
    public function vehicles(): HasMany { return $this->hasMany(Vehicle::class); }
    public function alerts(): HasMany { return $this->hasMany(TransitAlert::class); }
}
