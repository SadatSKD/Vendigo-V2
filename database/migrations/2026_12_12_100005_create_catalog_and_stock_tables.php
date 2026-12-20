<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('replenisher_id')->constrained('replenishers')->cascadeOnDelete();
            $table->string('name');
            $table->string('brand')->nullable();
            $table->string('category')->nullable();
            $table->string('sku', 60)->nullable();
            $table->decimal('unit_price', 10, 2);
            $table->string('image_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['replenisher_id', 'sku']);
        });

        // A slot is one spiral/column of a machine holding one product.
        Schema::create('machine_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('machine_id')->constrained('machines')->cascadeOnDelete();
            $table->string('slot_code', 10);                              // A1, A2, B1 ...
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->unsignedSmallInteger('capacity')->default(10);
            $table->unsignedSmallInteger('current_qty')->default(0);      // only StockService may change this
            $table->unsignedSmallInteger('low_stock_threshold')->nullable();
            $table->timestamps();

            $table->unique(['machine_id', 'slot_code']);
        });

        // Append-only history of every stock change.
        Schema::create('stock_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('machine_slot_id')->constrained('machine_slots')->cascadeOnDelete();
            $table->foreignId('machine_id')->constrained('machines')->cascadeOnDelete();
            $table->unsignedSmallInteger('qty_before');
            $table->unsignedSmallInteger('qty_after');
            $table->string('source', 20);                                 // StockSource
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('recorded_at')->useCurrent();

            $table->index(['machine_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_entries');
        Schema::dropIfExists('machine_slots');
        Schema::dropIfExists('products');
    }
};
