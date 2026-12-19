<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('maintenances')) {
            return;
        }

        Schema::table('maintenances', function (Blueprint $table) {
            // Mengubah enum menjadi string agar mendukung status reschedule_proposed lintas SQLite & MySQL.
            $table->string('approval_status', 30)->default('not_required')->change();

            if (! Schema::hasColumn('maintenances', 'proposed_scheduled_at')) {
                $table->timestamp('proposed_scheduled_at')->nullable()->after('end_at');
            }

            if (! Schema::hasColumn('maintenances', 'proposed_end_at')) {
                $table->timestamp('proposed_end_at')->nullable()->after('proposed_scheduled_at');
            }

            if (! Schema::hasColumn('maintenances', 'proposal_notes')) {
                $table->text('proposal_notes')->nullable()->after('proposed_end_at');
            }

            if (! Schema::hasColumn('maintenances', 'rejection_reason')) {
                $table->text('rejection_reason')->nullable()->after('approved_at');
            }

            if (! Schema::hasColumn('maintenances', 'status_history')) {
                $table->json('status_history')->nullable()->after('status');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('maintenances')) {
            return;
        }

        DB::table('maintenances')
            ->whereNotIn('approval_status', ['not_required', 'pending', 'approved', 'rejected'])
            ->update(['approval_status' => 'pending']);

        $fallbackTankId = Schema::hasTable('tanks')
            ? DB::table('tanks')->orderBy('id')->value('id')
            : null;

        if (Schema::hasColumn('maintenances', 'device_id') && Schema::hasTable('devices') && Schema::hasColumn('devices', 'tank_id')) {
            DB::table('maintenances')
                ->whereNull('maintenances.tank_id')
                ->orderBy('maintenances.id')
                ->each(function (object $row) use ($fallbackTankId) {
                    $tankId = DB::table('devices')->where('id', $row->device_id)->value('tank_id');
                    $tankId ??= $fallbackTankId;

                    if ($tankId === null) {
                        throw new RuntimeException('Tidak dapat memulihkan kolom tank_id karena tidak ada bak yang valid.');
                    }

                    DB::table('maintenances')->where('id', $row->id)->update(['tank_id' => $tankId]);
                });
        }

        if (DB::table('maintenances')->whereNull('tank_id')->exists()) {
            throw new RuntimeException('Tidak dapat memulihkan kolom tank_id karena masih ada data tanpa bak.');
        }

        Schema::table('maintenances', function (Blueprint $table) {
            $columns = array_values(array_filter(
                ['proposed_scheduled_at', 'proposed_end_at', 'proposal_notes', 'rejection_reason', 'status_history'],
                fn (string $column) => Schema::hasColumn('maintenances', $column),
            ));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });

        Schema::table('maintenances', function (Blueprint $table) {
            $table->enum('approval_status', ['not_required', 'pending', 'approved', 'rejected'])
                ->default('not_required')
                ->change();
        });

        Schema::table('maintenances', function (Blueprint $table) {
            $table->unsignedBigInteger('tank_id')->nullable(false)->change();
        });
    }
};
