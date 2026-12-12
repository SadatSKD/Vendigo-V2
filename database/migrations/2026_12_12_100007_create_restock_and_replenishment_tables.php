<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The "Notice" button (or auto low-stock trigger).
        Schema::create('restock_notices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('machine_id')->constrained('machines')->cascadeOnDelete();
            $table->foreignId('replenisher_id')->constrained('replenishers')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); // null = automatic
            $table->text('reason')->nullable();
            $table->string('status', 20)->default('open');                // NoticeStatus
            $table->timestamps();
        });

        Schema::create('restock_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('machine_id')->constrained('machines')->cascadeOnDelete();
            $table->foreignId('replenisher_id')->constrained('replenishers')->cascadeOnDelete();
            $table->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('notice_id')->nullable()->constrained('restock_notices')->nullOnDelete();
            $table->string('source', 20)->default('manual');              // TaskSource
            $table->string('status', 20)->default('pending');             // TaskStatus
            $table->date('scheduled_for')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['operator_id', 'status']);
        });

        Schema::create('restock_task_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restock_task_id')->constrained('restock_tasks')->cascadeOnDelete();
            $table->foreignId('machine_slot_id')->constrained('machine_slots')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->unsignedSmallInteger('suggested_qty');
            $table->unsignedSmallInteger('restocked_qty')->nullable();
            $table->timestamp('collected_at')->nullable();
            $table->timestamp('done_at')->nullable();
            $table->timestamps();
        });

        // Completed restocks (history, written via ReplenishmentRecorder).
        Schema::create('replenishments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restock_task_id')->nullable()->constrained('restock_tasks')->nullOnDelete();
            $table->foreignId('machine_id')->constrained('machines')->cascadeOnDelete();
            $table->foreignId('replenisher_id')->constrained('replenishers')->cascadeOnDelete();
            $table->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('performed_at');
            $table->timestamps();

            $table->index(['replenisher_id', 'performed_at']);
        });

        Schema::create('replenishment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('replenishment_id')->constrained('replenishments')->cascadeOnDelete();
            $table->foreignId('machine_slot_id')->constrained('machine_slots')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->unsignedSmallInteger('qty_before');
            $table->unsignedSmallInteger('qty_added');
            $table->unsignedSmallInteger('qty_after');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('replenishment_items');
        Schema::dropIfExists('replenishments');
        Schema::dropIfExists('restock_task_items');
        Schema::dropIfExists('restock_tasks');
        Schema::dropIfExists('restock_notices');
    }
};
