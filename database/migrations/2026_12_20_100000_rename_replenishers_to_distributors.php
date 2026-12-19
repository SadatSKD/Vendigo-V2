<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| Professor's change: the "replenisher" company role is now a "distributor".
| Renames the table, every replenisher_id column, the stored role value and the stored model class names.
| Data is kept, nothing is dropped. Replenishment (the act of restocking) keeps its name.
*/
return new class extends Migration
{
    public function up(): void
    {
        $this->rename('replenisher', 'distributor', 'Replenisher', 'Distributor');
    }

    public function down(): void
    {
        $this->rename('distributor', 'replenisher', 'Distributor', 'Replenisher');
    }

    private function rename(string $from, string $to, string $fromClass, string $toClass): void
    {
        if (Schema::hasTable("{$from}s")) {
            Schema::rename("{$from}s", "{$to}s");
        }

        foreach (Schema::getTableListing(schemaQualified: false) as $table) {
            if (Schema::hasColumn($table, "{$from}_id")) {
                Schema::table($table, fn ($t) => $t->renameColumn("{$from}_id", "{$to}_id"));
            }
        }

        DB::table('users')->where('role', $from)->update(['role' => $to]);

        // Polymorphic columns store the model class name.
        foreach ([['audit_logs', 'subject_type'], ['payments', 'payable_type'], ['notifications', 'notifiable_type']] as [$table, $column]) {
            if (Schema::hasColumn($table, $column)) {
                DB::table($table)->where($column, "App\\Models\\{$fromClass}")->update([$column => "App\\Models\\{$toClass}"]);
            }
        }
    }
};
