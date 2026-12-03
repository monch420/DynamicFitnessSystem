<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('inquiries', function (Blueprint $t) {
            $t->id();
            $t->string('full_name');
            $t->string('contact');
            $t->enum('goal', ['Weight Loss', 'Muscle Gain', 'General Fitness', 'Student Rate', 'Personal Training']);
            $t->dateTime('preferred_at')->nullable();
            $t->text('message')->nullable();
            $t->enum('status', ['New', 'Contacted', 'Enrolled'])->default('New')->index();
            $t->timestamps();
        });

        Schema::create('pricing_plans', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->enum('category', ['walk_in', 'student', 'monthly', 'personal_training'])->default('walk_in');
            $t->decimal('price', 10, 2);
            $t->string('unit')->nullable();
            $t->text('features')->nullable();
            $t->boolean('is_popular')->default(false);
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('reviews', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->unsignedTinyInteger('rating')->default(5);
            $t->text('body');
            $t->boolean('is_featured')->default(true);
            $t->timestamps();
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->text('value')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('pricing_plans');
        Schema::dropIfExists('inquiries');
    }
};
