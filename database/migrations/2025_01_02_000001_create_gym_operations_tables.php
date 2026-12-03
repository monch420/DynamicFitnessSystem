<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('contact', 120);
            $table->string('member_code', 24)->unique();
            $table->foreignId('pricing_plan_id')->nullable()->constrained()->nullOnDelete();
            $table->date('start_date');
            $table->date('expires_at')->index();
            $table->decimal('amount_paid', 10, 2)->default(0);
            $table->string('payment_method', 20)->default('Cash');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::table('inquiries', function (Blueprint $table) {
            $table->text('notes')->nullable();
            $table->foreignId('member_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('pricing_plan_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::create('member_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pricing_plan_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount_paid', 10, 2);
            $table->string('payment_method', 20);
            $table->date('starts_on');
            $table->date('expires_at');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('check_ins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->nullable()->constrained()->nullOnDelete();
            $table->string('visitor_name')->nullable();
            $table->enum('type', ['member', 'walk_in', 'student', 'free_pass']);
            $table->decimal('amount_paid', 10, 2)->default(0);
            $table->timestamp('checked_in_at')->index();
            $table->timestamps();
        });

        Schema::create('coaches', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('title');
            $table->text('bio');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('member_id');
            $table->dropConstrainedForeignId('pricing_plan_id');
            $table->dropColumn('notes');
        });
        Schema::dropIfExists('coaches');
        Schema::dropIfExists('check_ins');
        Schema::dropIfExists('member_payments');
        Schema::dropIfExists('members');
    }
};
