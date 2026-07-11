<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_comment_reactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_comment_id')->constrained('task_comments')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('emoji', 16);
            $table->timestamps();

            $table->unique(['task_comment_id', 'user_id', 'emoji'], 'task_comment_reactions_unique');
            $table->index(['task_comment_id', 'emoji']);
        });

        if (Schema::hasColumn('tasks', 'progress')) {
            DB::table('tasks')
                ->whereNull('progress')
                ->update(['progress' => 0]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('task_comment_reactions');
    }
};
