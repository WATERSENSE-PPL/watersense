<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom token API perangkat (WAT-16). Dibuat nullable karena DeviceFactory
     * dan test yang ada tidak mengisinya; token dibuat saat pendaftaran.
     */
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->string('api_token_hash', 64)->nullable()->unique()->after('installed_at');
            $table->timestamp('api_token_generated_at')->nullable()->after('api_token_hash');
        });
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropUnique(['api_token_hash']);
            $table->dropColumn(['api_token_hash', 'api_token_generated_at']);
        });
    }
};
