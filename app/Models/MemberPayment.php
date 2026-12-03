<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberPayment extends Model
{
    protected $fillable = ['member_id', 'pricing_plan_id', 'amount_paid', 'payment_method', 'starts_on', 'expires_at', 'notes'];

    protected $casts = ['amount_paid' => 'decimal:2', 'starts_on' => 'date', 'expires_at' => 'date'];

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(PricingPlan::class, 'pricing_plan_id');
    }
}
