<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Vendigo always owns machines. replenisher_id = who currently holds the right to operate it
        // (NULL = still in Vendigo's own pool).
        Schema::create('machines', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();                       // VND-0001
            $table->string('name');
            $table->string('model')->nullable();
            $table->string('address')->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->string('contact_name')->nullable();
            $table->string('contact_phone', 30)->nullable();
            $table->string('lifecycle', 20)->default('available');       // MachineLifecycle (stored)
            $table->string('operational_status', 20)->nullable();        // OperationalStatus (cached, derived by MachineStatusService)
            $table->foreignId('replenisher_id')->nullable()->constrained('replenishers')->nullOnDelete();
            $table->foreignId('assigned_operator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('api_token_hash')->nullable();                // hashed machine token, shown once
            $table->timestamp('last_reported_at')->nullable();
            $table->unsignedSmallInteger('low_stock_threshold')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['lifecycle', 'replenisher_id']);
            $table->index(['lat', 'lng']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('machines');
    }
};
