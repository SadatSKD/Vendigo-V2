<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One application = one requested machine (BR-8).
        Schema::create('machine_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('machine_id')->constrained('machines')->cascadeOnDelete();
            $table->string('business_name');
            $table->string('business_type')->nullable();
            $table->string('trade_license_no')->nullable();
            $table->string('address')->nullable();
            $table->string('phone', 30)->nullable();
            $table->text('message')->nullable();
            $table->string('status', 30)->default('submitted')->index(); // ApplicationStatus
            $table->text('admin_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['applicant_user_id', 'machine_id']);
        });

        // The right to operate a machine for a period. Renewed yearly; suspended if not paid.
        Schema::create('machine_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('machine_id')->constrained('machines')->cascadeOnDelete();
            $table->foreignId('replenisher_id')->constrained('replenishers')->cascadeOnDelete();
            $table->foreignId('application_id')->nullable()->constrained('machine_applications')->nullOnDelete();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('valid_until')->nullable();
            $table->string('status', 20)->default('pending_payment');   // AllocationStatus
            $table->boolean('fee_waived')->default(false);
            $table->string('suspended_reason')->nullable();
            $table->timestamps();

            $table->index(['status', 'valid_until']);
        });

        // Online payments (SSLCommerz). payable = MachineApplication (application fee) or MachineAllocation (renewal).
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payer_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('replenisher_id')->nullable()->constrained('replenishers')->nullOnDelete();
            $table->morphs('payable');
            $table->string('kind', 20);                                  // PaymentKind
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('BDT');
            $table->string('gateway', 20)->default('sslcommerz');
            $table->string('method', 30)->nullable();                    // bkash / card / ...
            $table->string('tran_id')->unique();
            $table->string('val_id')->nullable();
            $table->string('status', 20)->default('pending')->index();   // PaymentStatus
            $table->timestamp('paid_at')->nullable();
            $table->json('gateway_payload')->nullable();
            $table->string('receipt_no')->nullable()->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('machine_allocations');
        Schema::dropIfExists('machine_applications');
    }
};
