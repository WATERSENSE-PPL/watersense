<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tanks')) {
            return;
        }

        Schema::table('tanks', function (Blueprint $table) {
            if (! Schema::hasColumn('tanks', 'code')) {
                $table->string('code', 30)->nullable()->unique();
            }

            if (! Schema::hasColumn('tanks', 'capacity_liters')) {
                $table->unsignedInteger('capacity_liters')->nullable();
            }

            if (! Schema::hasColumn('tanks', 'location')) {
                $table->string('location')->nullable();
            }

            if (! Schema::hasColumn('tanks', 'status')) {
                $table->string('status', 20)->default('active');
            }

            if (! Schema::hasColumn('tanks', 'notes')) {
                $table->text('notes')->nullable();
            }
        });

        DB::table('tanks')->whereNull('code')->orderBy('id')->get(['id'])
            ->each(fn ($tank) => DB::table('tanks')
                ->where('id', $tank->id)
                ->update(['code' => sprintf('BAK-%03d', $tank->id)]));
    }

    public function down(): void
    {
        if (! Schema::hasTable('tanks')) {
            return;
        }

        $indexes = collect(Schema::getIndexes('tanks'));
        if ($indexes->contains(fn (array $index) => $index['name'] === 'tanks_code_unique')) {
            Schema::table('tanks', fn (Blueprint $table) => $table->dropUnique('tanks_code_unique'));
        }

        $columns = array_values(array_filter(
            ['code', 'capacity_liters', 'location', 'status', 'notes'],
            fn (string $column) => Schema::hasColumn('tanks', $column),
        ));

        if ($columns !== []) {
            Schema::table('tanks', fn (Blueprint $table) => $table->dropColumn($columns));
        }
    }
};
