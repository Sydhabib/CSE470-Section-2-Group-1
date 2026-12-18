<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ConsultationBooking extends Model
{
    protected $guarded = ['id'];

    public function slot(): BelongsTo { return $this->belongsTo(ConsultationSlot::class, 'consultation_slot_id'); }
    public function student(): BelongsTo { return $this->belongsTo(User::class, 'student_id'); }
}
