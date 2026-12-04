<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('settings')->where('key', 'kiosk_pin_hash')->delete();
    }

    public function down(): void
    {
    }
};
