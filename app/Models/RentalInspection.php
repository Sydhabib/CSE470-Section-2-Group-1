<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RentalInspection extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['checklist' => 'array'];
    public function rental(): BelongsTo { return $this->belongsTo(Rental::class); }
    public function inspector(): BelongsTo { return $this->belongsTo(User::class, 'inspector_id'); }
}
