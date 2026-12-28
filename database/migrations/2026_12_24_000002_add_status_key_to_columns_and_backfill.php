<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('columns', 'status_key')) {
            Schema::table('columns', function (Blueprint $table) {
                $table->string('status_key', 32)->nullable()->after('is_done');
                $table->unique(['board_id', 'status_key'], 'columns_board_status_key_unique');
            });
        }

        $statuses = [
            'todo' => ['name' => 'To Do', 'match' => 'to do', 'is_done' => false],
            'in_progress' => ['name' => 'In Progress', 'match' => 'in progress', 'is_done' => false],
            'in_review' => ['name' => 'In Review', 'match' => 'in review', 'is_done' => false],
            'done' => ['name' => 'Done', 'match' => 'done', 'is_done' => true],
        ];

        $boards = DB::table('boards')->select('id')->get();

        foreach ($boards as $board) {
            DB::transaction(function () use ($board, $statuses) {
                $columns = DB::table('columns')
                    ->where('board_id', $board->id)
                    ->orderBy('position')
                    ->orderBy('id')
                    ->get(['id', 'name', 'position', 'status_key', 'is_done']);

                $assignedKeys = [];
                $maxPos = -1;

                foreach ($columns as $col) {
                    if ((int) $col->position > $maxPos) {
                        $maxPos = (int) $col->position;
                    }
                    if (! empty($col->status_key)) {
                        $assignedKeys[$col->status_key] = true;
                    }
                }

                // Assign status_key to the first matching column by position (never overwrite or duplicate)
                foreach ($statuses as $key => $meta) {
                    if (isset($assignedKeys[$key])) {
                        continue;
                    }

                    foreach ($columns as $col) {
                        if (! empty($col->status_key)) {
                            continue;
                        }
                        if (strtolower(trim((string) $col->name)) === $meta['match']) {
                            DB::table('columns')
                                ->where('id', $col->id)
                                ->update(['status_key' => $key]);
                            $col->status_key = $key;
                            $assignedKeys[$key] = true;
                            break;
                        }
                    }
                }

                // Create any missing status column after the current last position
                $nextPos = $maxPos + 1;
                $now = now();

                foreach ($statuses as $key => $meta) {
                    if (isset($assignedKeys[$key])) {
                        continue;
                    }

                    DB::table('columns')->insert([
                        'board_id' => $board->id,
                        'name' => $meta['name'],
                        'position' => $nextPos++,
                        'is_done' => $meta['is_done'],
                        'status_key' => $key,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('columns', 'status_key')) {
            Schema::table('columns', function (Blueprint $table) {
                $table->dropUnique('columns_board_status_key_unique');
                $table->dropColumn('status_key');
            });
        }
    }
};
