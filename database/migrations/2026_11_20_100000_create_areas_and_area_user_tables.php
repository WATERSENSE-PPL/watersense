<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('areas', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->timestamps();
        });

        // Satu pengawas kawasan bisa memegang beberapa kawasan.
        Schema::create('area_user', function (Blueprint $table) {
            $table->foreignId('area_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['area_id', 'user_id']);
        });

        Schema::table('businesses', function (Blueprint $table) {
            $table->foreignId('area_id')->nullable()->after('owner_id')->constrained()->nullOnDelete();
            $table->text('address')->nullable()->after('name');
            $table->dropColumn('area_code');
        });
    }

    public function down(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->string('area_code')->nullable();
            $table->dropConstrainedForeignId('area_id');
            $table->dropColumn('address');
        });

        Schema::dropIfExists('area_user');
        Schema::dropIfExists('areas');
    }
};
