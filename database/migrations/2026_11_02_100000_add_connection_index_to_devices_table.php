<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * WAT-5. Kolom name, status, dan last_seen_at sudah ada di tabel devices
     * (migrasi WAT-12/14 dan WAT-4), jadi migrasi ini hanya menambah indeks
     * untuk query status koneksi dan perintah devices:sync-status.
     */
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->index(['status', 'last_seen_at'], 'devices_status_last_seen_at_index');
        });
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropIndex('devices_status_last_seen_at_index');
        });
    }
};
