<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->string('code', 30)->nullable();
            $table->string('description')->nullable();
            $table->string('color', 20)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['workspace_id', 'slug']);
            $table->unique(['workspace_id', 'code']);
            $table->index(['workspace_id', 'is_active']);
        });

        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('internal_pic_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('type', 50)->nullable();
            $table->string('segment', 100)->nullable();
            $table->string('industry', 100)->nullable();
            $table->string('status', 50)->default('active');
            $table->string('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('website')->nullable();
            $table->json('social_links')->nullable();
            $table->text('notes')->nullable();
            $table->json('tags')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['workspace_id', 'name']);
            $table->index(['workspace_id', 'status']);
        });

        Schema::create('company_business_unit', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('business_unit_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'business_unit_id']);
        });

        Schema::create('contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('position', 120)->nullable();
            $table->string('whatsapp', 40)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email')->nullable();
            $table->string('preferred_contact_method', 30)->nullable();
            $table->string('status', 30)->default('active');
            $table->boolean('consent_to_contact')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['workspace_id', 'company_id']);
            $table->index(['workspace_id', 'status']);
        });

        Schema::create('lead_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('channel', 50)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['workspace_id', 'name']);
        });

        Schema::create('pipelines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('business_unit_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['workspace_id', 'business_unit_id', 'name']);
        });

        Schema::create('pipeline_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pipeline_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->string('color', 20)->nullable();
            $table->unsignedTinyInteger('probability')->default(0);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_won')->default(false);
            $table->boolean('is_lost')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['pipeline_id', 'slug']);
        });

        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('business_unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('lead_source_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('pic_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('converted_opportunity_id')->nullable()->index();
            $table->string('name');
            $table->string('whatsapp', 40)->nullable();
            $table->string('email')->nullable();
            $table->string('need_type', 120)->nullable();
            $table->text('need_description')->nullable();
            $table->decimal('estimated_budget', 18, 2)->nullable();
            $table->string('urgency', 20)->nullable();
            $table->unsignedTinyInteger('lead_score')->default(0);
            $table->string('temperature', 20)->default('warm');
            $table->string('status', 50)->default('new');
            $table->dateTime('entered_at')->nullable();
            $table->dateTime('last_contact_at')->nullable();
            $table->text('next_action')->nullable();
            $table->dateTime('next_follow_up_at')->nullable();
            $table->text('notes')->nullable();
            $table->json('tags')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['workspace_id', 'business_unit_id', 'status']);
            $table->index(['workspace_id', 'pic_id']);
        });

        Schema::create('prospects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('business_unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('lead_source_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('pic_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('segment', 100)->nullable();
            $table->string('industry', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('website')->nullable();
            $table->json('social_links')->nullable();
            $table->string('contact_name')->nullable();
            $table->string('contact_position', 120)->nullable();
            $table->string('contact_phone', 40)->nullable();
            $table->string('contact_email')->nullable();
            $table->text('potential_problem')->nullable();
            $table->text('relevant_service')->nullable();
            $table->text('why_potential')->nullable();
            $table->string('source_name', 100)->nullable();
            $table->string('approach_status', 50)->default('new');
            $table->dateTime('last_approach_at')->nullable();
            $table->text('result')->nullable();
            $table->text('next_action')->nullable();
            $table->dateTime('next_follow_up_at')->nullable();
            $table->text('notes')->nullable();
            $table->json('tags')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['workspace_id', 'business_unit_id', 'approach_status']);
        });

        Schema::create('opportunities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('business_unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->foreignId('prospect_id')->nullable()->constrained('prospects')->nullOnDelete();
            $table->foreignId('pipeline_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pipeline_stage_id')->nullable()->constrained('pipeline_stages')->nullOnDelete();
            $table->foreignId('pic_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('lead_source_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('quotation_id')->nullable()->index();
            $table->string('title');
            $table->string('service_name')->nullable();
            $table->text('need_description')->nullable();
            $table->decimal('estimated_value', 18, 2)->nullable();
            $table->decimal('estimated_gross_profit', 18, 2)->nullable();
            $table->unsignedTinyInteger('probability')->default(0);
            $table->date('expected_closing_date')->nullable();
            $table->string('priority', 20)->default('medium');
            $table->dateTime('last_activity_at')->nullable();
            $table->text('next_action')->nullable();
            $table->dateTime('next_follow_up_at')->nullable();
            $table->string('proposal_url')->nullable();
            $table->text('lost_reason')->nullable();
            $table->string('competitor')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('open');
            $table->dateTime('won_at')->nullable();
            $table->dateTime('lost_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['workspace_id', 'business_unit_id', 'status']);
            $table->index(['pipeline_id', 'pipeline_stage_id']);
        });

        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('business_unit_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('opportunity_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 40);
            $table->dateTime('occurred_at');
            $table->string('summary');
            $table->text('result')->nullable();
            $table->text('next_action')->nullable();
            $table->dateTime('next_follow_up_at')->nullable();
            $table->string('attachment_path')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['workspace_id', 'type']);
        });

        Schema::create('follow_ups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('business_unit_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('opportunity_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('task_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('pic_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->dateTime('due_date');
            $table->string('priority', 20)->default('medium');
            $table->string('channel', 40)->nullable();
            $table->text('description')->nullable();
            $table->string('status', 30)->default('scheduled');
            $table->text('completion_note')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->dateTime('scheduled_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['workspace_id', 'status', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('follow_ups');
        Schema::dropIfExists('activities');
        Schema::dropIfExists('opportunities');
        Schema::dropIfExists('prospects');
        Schema::dropIfExists('leads');
        Schema::dropIfExists('pipeline_stages');
        Schema::dropIfExists('pipelines');
        Schema::dropIfExists('lead_sources');
        Schema::dropIfExists('contacts');
        Schema::dropIfExists('company_business_unit');
        Schema::dropIfExists('companies');
        Schema::dropIfExists('business_units');
    }
};
