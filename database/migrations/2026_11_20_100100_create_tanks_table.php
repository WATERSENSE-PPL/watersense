<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bak dalam alur IPAL. type memakai nilai App\Enums\InstallationPoint.
        Schema::create('tanks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('type', 30);
            $table->unsignedTinyInteger('sequence')->default(1);
            $table->timestamps();

            $table->unique(['business_id', 'type']);
        });

        Schema::table('devices', function (Blueprint $table) {
            $table->foreignId('tank_id')->nullable()->after('business_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tank_id');
        });

        Schema::dropIfExists('tanks');
    }
};
