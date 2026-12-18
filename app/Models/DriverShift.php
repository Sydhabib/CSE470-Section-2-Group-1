<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DriverShift extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['shift_date' => 'date'];
    public function driver(): BelongsTo { return $this->belongsTo(User::class, 'driver_id'); }
    public function vehicle(): BelongsTo { return $this->belongsTo(Vehicle::class); }
    public function route(): BelongsTo { return $this->belongsTo(ShuttleRoute::class, 'shuttle_route_id'); }
}
