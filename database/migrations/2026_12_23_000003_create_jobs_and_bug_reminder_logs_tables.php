<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('jobs')) {
            Schema::create('jobs', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('queue')->index();
                $table->longText('payload');
                $table->unsignedTinyInteger('attempts');
                $table->unsignedInteger('reserved_at')->nullable();
                $table->unsignedInteger('available_at');
                $table->unsignedInteger('created_at');
            });
        }

        if (! Schema::hasTable('bug_reminder_logs')) {
            Schema::create('bug_reminder_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('card_id')->constrained('cards')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->date('due_date');
                $table->string('reminder_type', 20); // 'due_soon' | 'overdue'
                $table->date('sent_date')->nullable(); // Asia/Kolkata date for daily overdue dedup
                $table->timestamp('sent_at');
                $table->timestamps();

                $table->index(['card_id', 'user_id', 'due_date', 'reminder_type'], 'bug_reminder_lookup_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bug_reminder_logs');
        Schema::dropIfExists('jobs');
    }
};
