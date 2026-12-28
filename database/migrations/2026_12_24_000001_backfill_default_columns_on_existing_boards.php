<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $defaults = [
            ['name' => 'To Do', 'key' => 'to do', 'is_done' => false],
            ['name' => 'In Progress', 'key' => 'in progress', 'is_done' => false],
            ['name' => 'Done', 'key' => 'done', 'is_done' => true],
        ];

        $boards = DB::table('boards')->select('id')->get();

        foreach ($boards as $board) {
            DB::transaction(function () use ($board, $defaults) {
                $existing = DB::table('columns')
                    ->where('board_id', $board->id)
                    ->get(['name', 'position']);

                $existingKeys = [];
                $maxPos = -1;
                foreach ($existing as $col) {
                    $existingKeys[] = strtolower(trim((string) $col->name));
                    if ((int) $col->position > $maxPos) {
                        $maxPos = (int) $col->position;
                    }
                }

                $nextPos = $maxPos + 1;
                $now = now();

                foreach ($defaults as $def) {
                    if (in_array($def['key'], $existingKeys, true)) {
                        continue;
                    }

                    DB::table('columns')->insert([
                        'board_id' => $board->id,
                        'name' => $def['name'],
                        'position' => $nextPos++,
                        'is_done' => $def['is_done'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            });
        }
    }

    public function down(): void
    {
        // Non-destructive: do not delete columns on rollback
    }
};
