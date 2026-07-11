<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('projects', 'progress')) {
            DB::table('projects')
                ->whereNull('progress')
                ->update(['progress' => 0]);
        }
    }

    public function down(): void
    {
        //
    }
};
