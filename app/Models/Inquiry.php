<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inquiry extends Model
{
    public const STATUSES = ['New', 'Contacted', 'Enrolled'];

    public const GOALS = ['Weight Loss', 'Muscle Gain', 'General Fitness', 'Student Rate', 'Personal Training'];

    protected $fillable = ['full_name', 'contact', 'goal', 'preferred_at', 'message', 'status', 'notes', 'member_id', 'pricing_plan_id'];

    protected $casts = ['preferred_at' => 'datetime'];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function plan()
    {
        return $this->belongsTo(PricingPlan::class, 'pricing_plan_id');
    }
}
