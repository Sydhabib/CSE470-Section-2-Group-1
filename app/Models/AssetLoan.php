<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssetLoan extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['issued_at' => 'datetime', 'due_at' => 'datetime', 'returned_at' => 'datetime', 'fee_charged' => 'boolean'];
    public function asset(): BelongsTo { return $this->belongsTo(Asset::class); }
    public function borrower(): BelongsTo { return $this->belongsTo(User::class, 'borrower_id'); }
}
