<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sensor_data', function (Blueprint $table) {
            $table->decimal('ec', 10, 2)->nullable()->after('temperature');
        });

        // Tabel EC manual lama tidak dipakai kode mana pun; EC kini kolom sensor_data.
        Schema::dropIfExists('sensor_readings');
    }

    public function down(): void
    {
        Schema::create('sensor_readings', function (Blueprint $table) {
            $table->id();
            $table->string('sensor_name')->default('Sensor EC');
            $table->decimal('ec_value', 10, 2);
            $table->timestamp('measured_at')->index();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('sensor_data', function (Blueprint $table) {
            $table->dropColumn('ec');
        });
    }
};
