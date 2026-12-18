<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LedgerAccount extends Model
{
    protected $guarded = ['id'];

    public function entries(): HasMany { return $this->hasMany(LedgerEntry::class); }
    // tokens in the account: credits in minus debits out
    public function balance(): int { return (int) $this->entries()->sum('credit') - (int) $this->entries()->sum('debit'); }
}
