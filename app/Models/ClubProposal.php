<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClubProposal extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['event_date' => 'date'];
    public function proposer(): BelongsTo { return $this->belongsTo(User::class, 'proposer_id'); }
    public function room(): BelongsTo { return $this->belongsTo(Room::class); }
    public function reviews(): HasMany { return $this->hasMany(ProposalReview::class)->orderBy('id'); }
}
