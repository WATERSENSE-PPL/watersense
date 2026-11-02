<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('incidents', function (Blueprint $table) {
            $table->dropForeign(['device_id']);
            $table->foreignId('device_id')->nullable()->change();
            $table->foreign('device_id')->references('id')->on('devices')->cascadeOnDelete();
            $table->foreignId('lab_data_id')->nullable()->after('sensor_data_id')->constrained('lab_data')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('incidents', function (Blueprint $table) {
            $table->dropForeign(['lab_data_id']);
            $table->dropColumn('lab_data_id');
            $table->dropForeign(['device_id']);
            $table->foreignId('device_id')->nullable(false)->change();
            $table->foreign('device_id')->references('id')->on('devices')->cascadeOnDelete();
        });
    }
};
