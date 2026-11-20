<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Jadwal sekaligus hasil perawatan bak (PBI #17-#21).
        Schema::create('maintenances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tank_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['cleaning', 'repair']);
            $table->string('title', 150);
            $table->timestamp('scheduled_at');
            $table->unsignedSmallInteger('cycle_days')->nullable();
            $table->timestamp('reminded_at')->nullable();
            $table->enum('approval_status', ['not_required', 'pending', 'approved', 'rejected'])->default('not_required');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->enum('status', ['scheduled', 'done', 'cancelled'])->default('scheduled');
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('done_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('done_at')->nullable();
            $table->text('result_notes')->nullable();
            $table->string('photo_path')->nullable();
            $table->timestamps();

            $table->index(['tank_id', 'scheduled_at']);
            $table->index(['status', 'scheduled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenances');
    }
};
