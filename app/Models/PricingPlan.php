<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PricingPlan extends Model
{
    public const CATEGORIES = [
        'walk_in' => 'Walk-In',
        'student' => 'Student Rate',
        'monthly' => 'Monthly',
        'personal_training' => 'Personal Training',
    ];

    protected $fillable = ['name', 'category', 'price', 'unit', 'features', 'is_popular', 'is_active', 'sort_order'];
    protected $casts = ['is_popular' => 'boolean', 'is_active' => 'boolean', 'price' => 'decimal:2'];

    public function featureList(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $this->features))));
    }
}
