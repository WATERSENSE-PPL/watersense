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

        Schema::table('maintenances', function (Blueprint $table) {
            $columns = array_values(array_filter(
                ['proposed_scheduled_at', 'proposed_end_at', 'proposal_notes', 'rejection_reason', 'status_history'],
                fn (string $column) => Schema::hasColumn('maintenances', $column),
            ));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
