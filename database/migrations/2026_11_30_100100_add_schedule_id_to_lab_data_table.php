<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lab_data', function (Blueprint $table) {
            $table->foreignId('lab_data_schedule_id')
                ->nullable()
                ->after('input_by')
                ->constrained('lab_data_schedules')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('lab_data', function (Blueprint $table) {
            $table->dropConstrainedForeignId('lab_data_schedule_id');
        });
    }
};
