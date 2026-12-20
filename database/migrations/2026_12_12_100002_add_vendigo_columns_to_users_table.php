<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Operators have no password until they accept the emailed invite.
            $table->string('password')->nullable()->change();

            $table->string('phone', 30)->nullable()->after('email');
            $table->string('role', 20)->default('user')->index()->after('password');            // Role
            $table->string('user_code', 40)->nullable()->unique()->after('role');               // operators: "rahim4821"
            $table->foreignId('replenisher_id')->nullable()->after('user_code')                 // operators: their company
                ->constrained('replenishers')->nullOnDelete();
            $table->string('status', 20)->default('active')->after('replenisher_id');           // UserStatus
            $table->string('invite_token_hash')->nullable()->after('status');
            $table->timestamp('invite_expires_at')->nullable()->after('invite_token_hash');
            $table->timestamp('last_login_at')->nullable()->after('invite_expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('replenisher_id');
            $table->dropColumn(['phone', 'role', 'user_code', 'status', 'invite_token_hash', 'invite_expires_at', 'last_login_at']);
        });
    }
};
