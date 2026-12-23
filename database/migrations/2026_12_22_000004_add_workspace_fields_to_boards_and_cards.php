<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('boards', function (Blueprint $table) {
            $table->string('key_prefix', 10)->nullable()->after('name');
            $table->unsignedInteger('next_item_number')->default(1)->after('key_prefix');
            $table->boolean('is_starred')->default(false)->after('next_item_number');
        });

        Schema::table('cards', function (Blueprint $table) {
            $table->string('issue_key', 20)->nullable()->after('column_id');
            $table->string('type', 20)->default('Bug')->after('description');
            $table->string('priority', 20)->default('Medium')->after('type');
            $table->string('status', 60)->nullable()->after('priority');
            $table->string('resolution', 40)->nullable()->after('status');
            $table->string('assignee_name', 100)->nullable()->after('resolution');
            $table->string('reporter_name', 100)->nullable()->after('assignee_name');
            $table->date('start_date')->nullable()->after('reporter_name');
            $table->date('due_date')->nullable()->after('start_date');
            $table->unsignedBigInteger('parent_id')->nullable()->after('due_date');
            $table->timestamp('completed_at')->nullable()->after('position');

            $table->index('parent_id');
            $table->index('issue_key');
        });

        // Backfill existing boards and cards without modifying existing IDs or positions
        $boards = DB::table('boards')->get();
        foreach ($boards as $board) {
            $words = preg_split('/\s+/', trim($board->name)) ?: ['SP'];
            $prefix = '';
            foreach ($words as $w) {
                $ch = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', substr($w, 0, 1)));
                if ($ch !== '') {
                    $prefix .= $ch;
                }
            }
            $prefix = substr($prefix ?: 'SP', 0, 6);

            $columns = DB::table('columns')->where('board_id', $board->id)->orderBy('position')->get();
            $seq = 1;
            foreach ($columns as $col) {
                $cards = DB::table('cards')->where('column_id', $col->id)->orderBy('position')->get();
                foreach ($cards as $card) {
                    DB::table('cards')->where('id', $card->id)->update([
                        'issue_key' => $prefix.'-'.$seq,
                        'status' => $col->name,
                    ]);
                    $seq++;
                }
            }

            DB::table('boards')->where('id', $board->id)->update([
                'key_prefix' => $prefix,
                'next_item_number' => $seq,
            ]);
        }
    }

    public function down()
    {
        Schema::table('cards', function (Blueprint $table) {
            $table->dropIndex(['parent_id']);
            $table->dropIndex(['issue_key']);
            $table->dropColumn([
                'issue_key', 'type', 'priority', 'status', 'resolution',
                'assignee_name', 'reporter_name', 'start_date', 'due_date',
                'parent_id', 'completed_at',
            ]);
        });

        Schema::table('boards', function (Blueprint $table) {
            $table->dropColumn(['key_prefix', 'next_item_number', 'is_starred']);
        });
    }
};
