<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom pendaftaran perangkat (WAT-4). Dibuat nullable agar device lama
     * dan DeviceFactory tetap valid; kewajiban isi ditegakkan StoreDeviceRequest.
     */
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->string('name', 100)->nullable()->after('device_code');
            $table->string('installation_point')->nullable()->after('name');
            $table->date('installed_at')->nullable()->after('installation_point');
        });
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropColumn(['name', 'installation_point', 'installed_at']);
        });
    }
};
