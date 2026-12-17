<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('maintenances')) {
            return;
        }

        Schema::table('maintenances', function (Blueprint $table) {
            $table->unsignedBigInteger('tank_id')->nullable()->change();

            if (! Schema::hasColumn('maintenances', 'device_id')) {
                $table->foreignId('device_id')->nullable()->after('tank_id')->constrained()->nullOnDelete();
            }

            if (! Schema::hasColumn('maintenances', 'end_at')) {
                $table->timestamp('end_at')->nullable()->after('scheduled_at');
            }

            if (! Schema::hasColumn('maintenances', 'notes')) {
                $table->text('notes')->nullable()->after('title');
            }

            $table->index(['device_id', 'type', 'approval_status'], 'maintenances_device_type_approval_idx');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('maintenances')) {
            return;
        }

        Schema::table('maintenances', function (Blueprint $table) {
            if (Schema::hasColumn('maintenances', 'device_id')) {
                try {
                    $table->dropForeign(['device_id']);
                } catch (\Throwable $e) {
                    // FK may not exist / have a different name on some drivers.
                }
            }
        });

        Schema::table('maintenances', function (Blueprint $table) {
            try {
                $table->dropIndex('maintenances_device_type_approval_idx');
            } catch (\Throwable $e) {
                // Index may not exist.
            }

            if (Schema::hasColumn('maintenances', 'device_id')) {
                $table->dropColumn('device_id');
            }

            $columns = array_values(array_filter(
                ['end_at', 'notes'],
                fn (string $column) => Schema::hasColumn('maintenances', $column),
            ));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
