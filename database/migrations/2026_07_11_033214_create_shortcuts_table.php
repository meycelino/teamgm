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
        Schema::create('shortcuts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('description')->nullable();
            $table->string('url');
            $table->string('icon')->nullable();
            $table->string('color', 7)->default('#6366f1');
            $table->string('category')->default('Other');
            $table->enum('type', ['card', 'button'])->default('card');
            $table->enum('target', ['_blank', '_self'])->default('_blank');
            $table->enum('scope', ['personal', 'workspace', 'project'])->default('personal');
            $table->smallInteger('order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_favorite')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index('workspace_id');
            $table->index('project_id');
            $table->index('user_id');
            $table->index('scope');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shortcuts');
    }
};
