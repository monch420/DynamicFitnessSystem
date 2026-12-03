<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CheckIn extends Model
{
    protected $fillable = ['member_id', 'visitor_name', 'type', 'amount_paid', 'checked_in_at'];

    protected $casts = ['amount_paid' => 'decimal:2', 'checked_in_at' => 'datetime'];

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }
}
