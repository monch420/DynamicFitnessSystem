<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Member extends Model
{
    protected $fillable = [
        'name', 'contact', 'member_code', 'pricing_plan_id', 'start_date',
        'expires_at', 'amount_paid', 'payment_method', 'notes',
    ];

    protected $casts = [
        'start_date' => 'date',
        'expires_at' => 'date',
        'amount_paid' => 'decimal:2',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(PricingPlan::class, 'pricing_plan_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(MemberPayment::class);
    }

    public function checkIns(): HasMany
    {
        return $this->hasMany(CheckIn::class);
    }

    public function subscriptionStatus(): string
    {
        $today = Carbon::today('Asia/Manila');
        $expiresAt = Carbon::parse($this->expires_at->toDateString(), 'Asia/Manila');
        if ($expiresAt->lt($today)) {
            return 'Expired';
        }

        return $expiresAt->lte($today->copy()->addDays(5)) ? 'Expiring Soon' : 'Active';
    }
}
