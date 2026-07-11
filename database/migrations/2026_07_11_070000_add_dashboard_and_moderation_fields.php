<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shortcuts', function (Blueprint $table) {
            if (!Schema::hasColumn('shortcuts', 'sort_order')) {
                $table->integer('sort_order')->default(0)->after('scope');
            }

            if (!Schema::hasColumn('shortcuts', 'show_on_dashboard')) {
                $table->boolean('show_on_dashboard')->default(true)->after('is_active');
            }
        });

        if (Schema::hasColumn('shortcuts', 'order') && Schema::hasColumn('shortcuts', 'sort_order')) {
            foreach (\DB::table('shortcuts')->select('id', 'order')->get() as $shortcut) {
                \DB::table('shortcuts')->where('id', $shortcut->id)->update([
                    'sort_order' => $shortcut->order,
                ]);
            }
        }

        Schema::table('board_columns', function (Blueprint $table) {
            if (!Schema::hasColumn('board_columns', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('wip_limit');
            }

            if (!Schema::hasColumn('board_columns', 'is_completed')) {
                $table->boolean('is_completed')->default(false)->after('is_active');
            }
        });

        Schema::table('task_comments', function (Blueprint $table) {
            if (!Schema::hasColumn('task_comments', 'deleted_by')) {
                $table->foreignId('deleted_by')
                    ->nullable()
                    ->after('content')
                    ->constrained('users')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('task_comments', 'deleted_reason')) {
                $table->text('deleted_reason')->nullable()->after('deleted_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('task_comments', function (Blueprint $table) {
            if (Schema::hasColumn('task_comments', 'deleted_reason')) {
                $table->dropColumn('deleted_reason');
            }

            if (Schema::hasColumn('task_comments', 'deleted_by')) {
                $table->dropConstrainedForeignId('deleted_by');
            }
        });

        Schema::table('board_columns', function (Blueprint $table) {
            if (Schema::hasColumn('board_columns', 'is_completed')) {
                $table->dropColumn('is_completed');
            }

            if (Schema::hasColumn('board_columns', 'is_active')) {
                $table->dropColumn('is_active');
            }
        });

        Schema::table('shortcuts', function (Blueprint $table) {
            if (Schema::hasColumn('shortcuts', 'show_on_dashboard')) {
                $table->dropColumn('show_on_dashboard');
            }

            if (Schema::hasColumn('shortcuts', 'sort_order')) {
                $table->dropColumn('sort_order');
            }
        });
    }
};
