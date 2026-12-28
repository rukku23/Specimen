<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('cards')
            ->where('priority', 'Critical')
            ->update(['priority' => 'Highest']);
    }

    public function down(): void
    {
        DB::table('cards')
            ->where('priority', 'Highest')
            ->update(['priority' => 'Critical']);
    }
};
