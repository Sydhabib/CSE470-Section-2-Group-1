<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rental extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['start_date' => 'date', 'end_date' => 'date', 'handed_over_at' => 'datetime', 'returned_at' => 'datetime', 'closed_at' => 'datetime'];
    public function resource(): BelongsTo { return $this->belongsTo(Resource::class); }
    public function borrower(): BelongsTo { return $this->belongsTo(User::class, 'borrower_id'); }
    public function inspections(): HasMany { return $this->hasMany(RentalInspection::class); }
    public function disputes(): HasMany { return $this->hasMany(RentalDispute::class); }
    public function escrow() { return $this->hasOne(EscrowHold::class); }
    public function inspection(string $stage): ?RentalInspection { return $this->inspections->firstWhere('stage', $stage); }
}
