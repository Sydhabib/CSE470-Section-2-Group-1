<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Notice extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['expires_at' => 'datetime'];
    public function author(): BelongsTo { return $this->belongsTo(User::class, 'author_id'); }
    public function reads(): HasMany { return $this->hasMany(NoticeRead::class); }
    // notices this user should see: matching role/department (or open to all) and not expired
    public static function visibleTo(User $u) {
        return static::where(function ($q) use ($u) { $q->whereNull('audience_role')->orWhere('audience_role', $u->role); })
            ->where(function ($q) use ($u) { $q->whereNull('audience_department')->orWhere('audience_department', $u->department); })
            ->where(function ($q) { $q->whereNull('expires_at')->orWhere('expires_at', '>', now()); });
    }
}
