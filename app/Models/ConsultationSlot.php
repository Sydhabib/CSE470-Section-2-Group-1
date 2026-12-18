<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ConsultationSlot extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['slot_date' => 'date'];
    public function faculty(): BelongsTo { return $this->belongsTo(User::class, 'faculty_id'); }
    public function bookings(): HasMany { return $this->hasMany(ConsultationBooking::class); }
    public function activeCount(): int { return $this->bookings->whereIn('status', ['booked', 'attended'])->count(); }
}
