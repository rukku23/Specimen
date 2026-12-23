<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('board_id')->constrained()->cascadeOnDelete();
            $table->foreignId('card_id')->nullable()->constrained('cards')->nullOnDelete();
            $table->string('card_key', 20)->nullable();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('actor_name', 100);
            $table->string('action', 40);
            $table->string('field', 40)->nullable();
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->string('summary', 255);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['board_id', 'created_at']);
            $table->index(['card_id', 'created_at']);
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('board_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('card_id')->nullable()->constrained('cards')->nullOnDelete();
            $table->string('title', 160);
            $table->string('body', 255)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'read_at']);
        });

        Schema::create('saved_filters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('board_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->text('query_json');
            $table->timestamps();
        });

        Schema::create('dashboard_layouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('board_id')->constrained()->cascadeOnDelete();
            $table->text('layout_json');
            $table->timestamps();

            $table->unique(['user_id', 'board_id']);
        });

        Schema::create('board_forms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('board_id')->constrained()->cascadeOnDelete();
            $table->string('template', 40);
            $table->string('title', 120);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('target_column_id')->nullable();
            $table->text('fields_json');
            $table->timestamps();
        });

        Schema::create('integrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 40);
            $table->string('status', 30)->default('disconnected');
            $table->text('config_json')->nullable();
            $table->text('encrypted_token')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'provider']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('integrations');
        Schema::dropIfExists('board_forms');
        Schema::dropIfExists('dashboard_layouts');
        Schema::dropIfExists('saved_filters');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('activity_logs');
    }
};
