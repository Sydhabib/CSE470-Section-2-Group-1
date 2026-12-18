<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProposalReview extends Model
{
    protected $guarded = ['id'];

    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewer_id'); }
}
