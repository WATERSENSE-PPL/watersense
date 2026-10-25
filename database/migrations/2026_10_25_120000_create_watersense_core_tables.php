<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('businesses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->string('area_code')->nullable();
            $table->timestamps();
        });

        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('device_code')->unique();
            $table->enum('status', ['online', 'offline', 'error'])->default('offline');
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });

        Schema::create('sensor_data', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained()->cascadeOnDelete();
            $table->decimal('ph', 5, 2)->nullable();
            $table->decimal('turbidity', 10, 2)->nullable();
            $table->decimal('tds', 10, 2)->nullable();
            $table->decimal('temperature', 5, 2)->nullable();
            $table->enum('quality_status', ['green', 'yellow', 'red'])->nullable();
            $table->timestamp('recorded_at')->useCurrent();
            $table->timestamps();

            $table->index(['device_id', 'recorded_at']);
        });

        Schema::create('lab_data', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('device_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('input_by')->constrained('users');
            $table->enum('waste_type', ['raw', 'treated']);
            $table->enum('process_stage', ['pembentukan', 'destabilisasi', 'agregasi', 'pemisahan'])->nullable();
            $table->date('sampled_at');
            $table->string('lab_name')->nullable();
            $table->decimal('ph', 5, 2)->nullable();
            $table->decimal('bod', 10, 2)->nullable();
            $table->decimal('cod', 10, 2)->nullable();
            $table->decimal('tss', 10, 2)->nullable();
            $table->decimal('oil_grease', 10, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['business_id', 'sampled_at']);
        });

        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained()->cascadeOnDelete();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sensor_data_id')->nullable()->constrained('sensor_data')->nullOnDelete();
            $table->string('parameter');
            $table->decimal('value', 10, 2);
            $table->decimal('threshold', 10, 2)->nullable();
            $table->enum('severity', ['warning', 'critical']);
            $table->enum('status', ['open', 'acknowledged', 'in_progress', 'resolved'])->default('open');
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'status']);
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('incidents');
        Schema::dropIfExists('lab_data');
        Schema::dropIfExists('sensor_data');
        Schema::dropIfExists('devices');
        Schema::dropIfExists('businesses');
    }
};
