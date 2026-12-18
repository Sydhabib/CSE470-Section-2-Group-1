<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SeatPlan extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['layout' => 'array', 'exam_date' => 'date'];
}
