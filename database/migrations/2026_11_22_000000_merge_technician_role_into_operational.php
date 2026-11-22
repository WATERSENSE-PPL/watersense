<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->where('role', 'teknisi')
            ->update(['role' => 'teknisi_operasional']);
    }

    public function down(): void
    {
        // Existing operational users cannot be distinguished from converted users.
    }
};
