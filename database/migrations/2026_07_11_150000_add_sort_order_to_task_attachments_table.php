<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('task_attachments', function (Blueprint $table) {
            $table->unsignedInteger('sort_order')->default(0)->after('path');
        });

        DB::statement('
            UPDATE task_attachments
            SET sort_order = (
                SELECT COUNT(*)
                FROM task_attachments AS sibling
                WHERE sibling.task_id = task_attachments.task_id
                  AND sibling.id <= task_attachments.id
            ) - 1
        ');
    }

    public function down(): void
    {
        Schema::table('task_attachments', function (Blueprint $table) {
            $table->dropColumn('sort_order');
        });
    }
};
