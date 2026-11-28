<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'pending_email')) {
                $table->string('pending_email')->nullable()->after('email');
            }
            if (!Schema::hasColumn('users', 'password_changed_at')) {
                $table->timestamp('password_changed_at')->nullable()->after('password');
            }
        });

        if (!Schema::hasTable('account_recovery_tokens')) {
            Schema::create('account_recovery_tokens', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('type', 30); // password_reset, email_verification
                $table->string('email')->index();
                $table->string('token_hash', 64)->unique();
                $table->timestamp('expires_at');
                $table->timestamp('used_at')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamps();

                $table->index(['user_id', 'type']);
            });
        }

        if (!Schema::hasTable('account_recovery_logs')) {
            Schema::create('account_recovery_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('email')->nullable()->index();
                $table->string('action', 50); // forgot_username, forgot_password, password_reset, email_verify_sent, email_verified, admin_created, admin_email_updated
                $table->string('status', 30); // success, ignored, failed, blocked
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->string('notes', 255)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('account_recovery_logs');
        Schema::dropIfExists('account_recovery_tokens');

        Schema::table('users', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('users', 'pending_email')) {
                $cols[] = 'pending_email';
            }
            if (Schema::hasColumn('users', 'password_changed_at')) {
                $cols[] = 'password_changed_at';
            }
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
