<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('email_updates_enabled')->default(true)->after('password');
            $table->boolean('email_reminders_enabled')->default(true)->after('email_updates_enabled');
        });

        Schema::table('cards', function (Blueprint $table) {
            $table->timestamp('due_soon_reminded_at')->nullable()->after('resolved_at');
            $table->timestamp('last_overdue_reminded_at')->nullable()->after('due_soon_reminded_at');
        });
    }

    public function down(): void
    {
        Schema::table('cards', function (Blueprint $table) {
            $table->dropColumn(['due_soon_reminded_at', 'last_overdue_reminded_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['email_updates_enabled', 'email_reminders_enabled']);
        });
    }
};
