<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('avatar')->nullable()->after('name');
            $table->string('timezone')->default('Asia/Jakarta')->after('avatar');
            $table->text('bio')->nullable()->after('timezone');
            $table->foreignId('current_workspace_id')->nullable()->after('bio');
            $table->softDeletes()->after('remember_token');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['avatar', 'timezone', 'bio', 'current_workspace_id']);
            $table->dropSoftDeletes();
        });
    }
};
