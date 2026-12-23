<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('replenishments', function (Blueprint $table) {
            $table->unique('restock_task_id', 'replenishments_one_per_task');
        });
    }

    public function down(): void
    {
        Schema::table('replenishments', function (Blueprint $table) {
            $table->dropUnique('replenishments_one_per_task');
        });
    }
};
