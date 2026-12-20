<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faults', function (Blueprint $table) {
            $table->id();
            $table->foreignId('machine_id')->constrained('machines')->cascadeOnDelete();
            $table->foreignId('replenisher_id')->nullable()->constrained('replenishers')->nullOnDelete(); // null = pool machine
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();          // null = guest (QR)
            $table->string('reporter_name')->nullable();
            $table->string('reporter_contact')->nullable();
            $table->string('source', 10)->default('web');                 // FaultSource
            $table->string('type', 30);                                   // FaultType
            $table->string('category', 20);                               // FaultCategory (derived from type)
            $table->string('severity', 10)->default('medium');            // Severity
            $table->text('description');
            $table->string('status', 20)->default('reported')->index();   // FaultStatus
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('escalated_at')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['replenisher_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faults');
    }
};
