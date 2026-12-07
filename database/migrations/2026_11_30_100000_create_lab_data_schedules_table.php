<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lab_data_schedules', function (Blueprint $table) {
            $table->id();
            $table->uuid('series_id')->index();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('device_id')->nullable()->constrained()->nullOnDelete();
            $table->string('waste_type');
            $table->string('process_stage')->nullable();
            $table->date('scheduled_at');
            $table->string('frequency');
            $table->string('status')->default('scheduled');
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['series_id', 'scheduled_at']);
            $table->index(['business_id', 'status', 'scheduled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lab_data_schedules');
    }
};
