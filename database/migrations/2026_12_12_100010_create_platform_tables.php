<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Append-only. The application must never UPDATE or DELETE rows here.
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('replenisher_id')->nullable()->constrained('replenishers')->nullOnDelete();
            $table->string('action', 60);                                 // dotted: machine.updated
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('meta')->nullable();                             // before/after, extra context
            $table->string('ip', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'created_at']);
            $table->index(['action', 'created_at']);
            $table->index(['replenisher_id', 'created_at']);
            $table->index(['subject_type', 'subject_id']);
        });

        // replenisher_id NULL = platform-wide setting.
        // NOTE: MySQL treats NULLs as distinct in unique indexes, so platform rows are NOT protected by this
        // constraint; always write settings through SettingsService::set() (upsert) to avoid duplicates.
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('replenisher_id')->nullable()->constrained('replenishers')->cascadeOnDelete();
            $table->string('key', 80);
            $table->json('value')->nullable();
            $table->timestamps();

            $table->unique(['replenisher_id', 'key']);
        });

        Schema::create('exports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('replenisher_id')->nullable()->constrained('replenishers')->nullOnDelete();
            $table->string('dataset', 20);                                // machines | stock | sales | faults
            $table->string('format', 10);                                 // ExportFormat
            $table->string('status', 20)->default('pending');             // ExportStatus
            $table->string('file_path')->nullable();
            $table->string('sheet_url')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exports');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('audit_logs');
    }
};
