<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaintenanceReport extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['resolved_at' => 'datetime'];
    public function reporter(): BelongsTo { return $this->belongsTo(User::class, 'reporter_id'); }
    public function room(): BelongsTo { return $this->belongsTo(Room::class); }
    public function asset(): BelongsTo { return $this->belongsTo(Asset::class); }
    public function assignee(): BelongsTo { return $this->belongsTo(User::class, 'assigned_to'); }
}
