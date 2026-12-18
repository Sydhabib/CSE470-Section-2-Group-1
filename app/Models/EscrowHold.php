<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EscrowHold extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['settled_at' => 'datetime'];
    public function rental(): BelongsTo { return $this->belongsTo(Rental::class); }
    public function payer(): BelongsTo { return $this->belongsTo(User::class, 'payer_id'); }
    public function payee(): BelongsTo { return $this->belongsTo(User::class, 'payee_id'); }
}
