<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\BoardColumn;
use App\Models\BusinessUnit;
use App\Models\Company;
use App\Models\CalendarEvent;
use App\Models\Contact;
use App\Models\Document;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\Opportunity;
use App\Models\Pipeline;
use App\Models\PipelineStage;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Prospect;
use App\Models\Shortcut;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ManagementPagesTest extends TestCase
{
    use RefreshDatabase;

    private function createWorkspaceSetup(): array
    {
        $user = User::factory()->create();

        $workspace = Workspace::create([
            'owner_id' => $user->id,
            'name' => 'Test Workspace',
            'slug' => 'test-workspace',
        ]);

        WorkspaceMember::create([
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'role' => 'owner',
            'joined_at' => now(),
        ]);

        $user->update(['current_workspace_id' => $workspace->id]);

        $project = Project::create([
            'workspace_id' => $workspace->id,
            'manager_id' => $user->id,
            'name' => 'Test Project',
            'status' => 'active',
            'priority' => 'medium',
            'cover_color' => '#6366f1',
        ]);

        ProjectMember::create([
            'project_id' => $project->id,
            'user_id' => $user->id,
            'role' => 'manager',
            'added_by' => $user->id,
        ]);

        $board = Board::create([
            'project_id' => $project->id,
            'name' => 'Main Board',
            'is_default' => true,
            'order' => 0,
        ]);

        $column = BoardColumn::create([
            'board_id' => $board->id,
            'name' => 'To Do',
            'order' => 0,
        ]);

        $shortcut = Shortcut::create([
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'name' => 'Test Shortcut',
            'url' => 'https://example.com',
            'category' => 'Website',
            'scope' => 'workspace',
            'order' => 0,
            'is_active' => true,
        ]);

        $document = Document::create([
            'workspace_id' => $workspace->id,
            'project_id' => $project->id,
            'user_id' => $user->id,
            'name' => 'Test Document',
            'type' => 'website',
            'url' => 'https://example.com/docs',
        ]);

        $task = Task::create([
            'project_id' => $project->id,
            'board_id' => $board->id,
            'board_column_id' => $column->id,
            'title' => 'Test Task',
            'status' => 'todo',
            'priority' => 'medium',
            'assigned_to' => $user->id,
            'reporter_id' => $user->id,
            'order' => 0,
        ]);

        return compact('user', 'workspace', 'project', 'board', 'column', 'shortcut', 'document', 'task');
    }

    public function test_management_create_and_edit_pages_render(): void
    {
        $data = $this->createWorkspaceSetup();

        $this->actingAs($data['user']);

        $this->get(route('dashboard'))->assertOk();
        $this->get(route('projects.create'))->assertOk();
        $this->get(route('projects.edit', $data['project']))->assertOk();
        $this->get(route('projects.show', $data['project']))->assertOk();
        $this->get(route('tasks.create'))->assertOk();
        $this->get(route('tasks.show', $data['task']))->assertOk();
        $this->get(route('tasks.edit', $data['task']))->assertOk();
        $this->get(route('documents.create'))->assertOk();
        $this->get(route('documents.edit', $data['document']))->assertOk();
        $this->get(route('shortcuts.index'))->assertOk();
        $this->get(route('shortcuts.create'))->assertOk();
        $this->get(route('shortcuts.edit', $data['shortcut']))->assertOk();
        $this->get(route('workspaces.show', $data['workspace']))->assertOk();
        $this->get(route('workspaces.edit', $data['workspace']))->assertOk();
    }

    public function test_crm_dashboard_and_business_unit_management_work(): void
    {
        $data = $this->createWorkspaceSetup();

        BusinessUnit::create([
            'workspace_id' => $data['workspace']->id,
            'name' => 'Gunung Media',
            'slug' => 'gunung-media',
            'code' => 'GM',
            'description' => 'Unit bisnis utama',
            'color' => '#0f766e',
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $this->actingAs($data['user']);

        $this->get(route('crm.index'))
            ->assertOk();

        $this->post(route('business-units.store'), [
            'name' => 'GMComp',
            'code' => 'GMC',
            'description' => 'Unit bisnis GMComp',
            'color' => '#2563eb',
            'is_active' => true,
        ])->assertRedirect();

        $unit = BusinessUnit::where('workspace_id', $data['workspace']->id)
            ->where('name', 'GMComp')
            ->firstOrFail();

        $this->patch(route('business-units.update', $unit), [
            'name' => 'GMComp Updated',
            'code' => 'GMC',
            'description' => 'Updated unit',
            'color' => '#1d4ed8',
            'is_active' => false,
        ])->assertRedirect();

        $this->assertDatabaseHas('business_units', [
            'id' => $unit->id,
            'name' => 'GMComp Updated',
            'is_active' => false,
        ]);

        $this->delete(route('business-units.destroy', $unit))
            ->assertRedirect();

        $this->assertSoftDeleted('business_units', ['id' => $unit->id]);
    }

    public function test_business_unit_store_normalizes_blank_code_to_null(): void
    {
        $data = $this->createWorkspaceSetup();

        $this->actingAs($data['user']);

        $this->post(route('business-units.store'), [
            'name' => 'Gunung Media',
            'code' => '',
            'description' => 'Unit pertama',
            'is_active' => true,
        ])->assertRedirect();

        $this->post(route('business-units.store'), [
            'name' => 'GMComp',
            'code' => '',
            'description' => 'Unit kedua',
            'is_active' => true,
        ])->assertRedirect();

        $this->assertDatabaseHas('business_units', [
            'workspace_id' => $data['workspace']->id,
            'name' => 'Gunung Media',
            'code' => null,
        ]);

        $this->assertDatabaseHas('business_units', [
            'workspace_id' => $data['workspace']->id,
            'name' => 'GMComp',
            'code' => null,
        ]);
    }

    public function test_business_unit_create_handles_deleted_names_and_duplicate_codes_cleanly(): void
    {
        $data = $this->createWorkspaceSetup();

        $this->actingAs($data['user']);

        $this->post(route('business-units.store'), [
            'name' => 'Gunung Media',
            'code' => 'GM',
            'description' => 'Unit awal',
            'color' => '#0f766e',
            'is_active' => true,
        ])->assertRedirect();

        $unit = BusinessUnit::where('workspace_id', $data['workspace']->id)
            ->where('code', 'GM')
            ->firstOrFail();

        $this->delete(route('business-units.destroy', $unit))->assertRedirect();

        $this->post(route('business-units.store'), [
            'name' => 'Gunung Media',
            'code' => 'GM2',
            'description' => 'Nama sama setelah data lama dihapus',
            'color' => '#2563eb',
            'is_active' => true,
        ])->assertRedirect();

        $this->assertDatabaseHas('business_units', [
            'workspace_id' => $data['workspace']->id,
            'name' => 'Gunung Media',
            'code' => 'GM2',
            'slug' => 'gunung-media-1',
            'deleted_at' => null,
        ]);

        $this->post(route('business-units.store'), [
            'name' => 'Another Unit',
            'code' => 'GM',
            'description' => 'Kode yang pernah dipakai soft-deleted tetap diblokir oleh index unik database.',
            'color' => '#14b8a6',
            'is_active' => true,
        ])->assertSessionHasErrors('code');
    }

    public function test_global_search_returns_crm_entities_without_errors(): void
    {
        $data = $this->createWorkspaceSetup();

        $unit = BusinessUnit::create([
            'workspace_id' => $data['workspace']->id,
            'name' => 'Gunung Media',
            'slug' => 'gunung-media',
            'code' => 'GM',
            'description' => 'Unit bisnis utama',
            'color' => '#0f766e',
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $company = Company::create([
            'workspace_id' => $data['workspace']->id,
            'name' => 'Gunung Media Tech',
            'type' => 'company',
            'segment' => 'Education',
            'industry' => 'Technology',
            'status' => 'active',
            'city' => 'Pontianak',
        ]);

        $contact = Contact::create([
            'workspace_id' => $data['workspace']->id,
            'company_id' => $company->id,
            'name' => 'Gunung Contact',
            'position' => 'Manager',
            'whatsapp' => '081234567890',
            'email' => 'contact@example.com',
            'status' => 'active',
        ]);

        $lead = Lead::create([
            'workspace_id' => $data['workspace']->id,
            'business_unit_id' => $unit->id,
            'company_id' => $company->id,
            'contact_id' => $contact->id,
            'name' => 'Gunung Lead',
            'whatsapp' => '081234567891',
            'email' => 'lead@example.com',
            'need_type' => 'system',
            'status' => 'baru',
            'temperature' => 'hot',
            'lead_score' => 80,
        ]);

        $prospect = Prospect::create([
            'workspace_id' => $data['workspace']->id,
            'business_unit_id' => $unit->id,
            'company_id' => $company->id,
            'contact_id' => $contact->id,
            'name' => 'Gunung Prospect',
            'contact_name' => 'Gunung PIC',
            'city' => 'Pontianak',
            'approach_status' => 'belum_diteliti',
        ]);

        $pipeline = Pipeline::create([
            'workspace_id' => $data['workspace']->id,
            'business_unit_id' => $unit->id,
            'name' => 'Gunung Pipeline',
            'is_default' => true,
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $stage = PipelineStage::create([
            'pipeline_id' => $pipeline->id,
            'name' => 'Discovery',
            'slug' => 'discovery',
            'color' => '#6366f1',
            'probability' => 40,
            'sort_order' => 0,
            'is_active' => true,
        ]);

        $opportunity = Opportunity::create([
            'workspace_id' => $data['workspace']->id,
            'business_unit_id' => $unit->id,
            'company_id' => $company->id,
            'contact_id' => $contact->id,
            'lead_id' => $lead->id,
            'prospect_id' => $prospect->id,
            'pipeline_id' => $pipeline->id,
            'pipeline_stage_id' => $stage->id,
            'title' => 'Gunung Opportunity',
            'service_name' => 'Website Development',
            'status' => 'open',
            'probability' => 60,
        ]);

        FollowUp::create([
            'workspace_id' => $data['workspace']->id,
            'business_unit_id' => $unit->id,
            'company_id' => $company->id,
            'lead_id' => $lead->id,
            'opportunity_id' => $opportunity->id,
            'pic_id' => $data['user']->id,
            'title' => 'Gunung Follow Up',
            'due_date' => now()->addDay(),
            'status' => 'scheduled',
        ]);

        $this->actingAs($data['user'])
            ->get(route('search', ['q' => 'Gun']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Search')
                ->where('results.business_units', fn ($items) => collect($items)->count() === 1)
                ->where('results.companies', fn ($items) => collect($items)->count() === 1)
                ->where('results.contacts', fn ($items) => collect($items)->count() === 1)
                ->where('results.leads', fn ($items) => collect($items)->count() === 1)
                ->where('results.prospects', fn ($items) => collect($items)->count() === 1)
                ->where('results.opportunities', fn ($items) => collect($items)->count() === 1)
                ->where('results.follow_ups', fn ($items) => collect($items)->count() === 1)
            );
    }

    public function test_shortcut_can_be_created_updated_and_deleted(): void
    {
        $data = $this->createWorkspaceSetup();

        $this->actingAs($data['user']);

        $this->post(route('shortcuts.store'), [
            'name' => 'New Shortcut',
            'url' => 'https://example.com/new',
            'description' => 'New link',
            'category' => 'Website',
            'scope' => 'workspace',
            'is_active' => true,
            'is_favorite' => false,
        ])->assertRedirect(route('shortcuts.index'));

        $shortcut = Shortcut::where('name', 'New Shortcut')->firstOrFail();

        $this->patch(route('shortcuts.update', $shortcut), [
            'name' => 'Updated Shortcut',
            'url' => 'https://example.com/updated',
            'description' => 'Updated link',
            'category' => 'Website',
            'scope' => 'workspace',
            'is_active' => false,
            'is_favorite' => true,
        ])->assertRedirect(route('shortcuts.index'));

        $this->assertDatabaseHas('shortcuts', [
            'id' => $shortcut->id,
            'name' => 'Updated Shortcut',
            'is_active' => false,
            'is_favorite' => true,
        ]);

        $this->delete(route('shortcuts.destroy', $shortcut))->assertRedirect();
        $this->assertSoftDeleted('shortcuts', ['id' => $shortcut->id]);
    }

    public function test_document_project_and_task_forms_can_submit(): void
    {
        $data = $this->createWorkspaceSetup();

        $this->actingAs($data['user']);

        $this->post(route('documents.store'), [
            'title' => 'New Document',
            'url' => 'https://example.com/document',
            'description' => 'Document link',
            'type' => 'website',
            'project_id' => $data['project']->id,
        ])->assertRedirect(route('documents.index'));

        $document = Document::where('name', 'New Document')->firstOrFail();

        $this->patch(route('documents.update', $document), [
            'title' => 'Updated Document',
            'url' => 'https://example.com/document-updated',
            'description' => 'Updated document link',
            'type' => 'website',
            'project_id' => $data['project']->id,
        ])->assertRedirect(route('documents.index'));

        $this->patch(route('projects.update', $data['project']), [
            'name' => 'Updated Project',
            'code' => 'UPD',
            'description' => 'Updated project',
            'client_name' => 'Client',
            'manager_id' => $data['user']->id,
            'status' => 'active',
            'priority' => 'high',
            'progress' => 25,
        ])->assertRedirect();

        $taskResponse = $this->post(route('tasks.store'), [
            'project_id' => $data['project']->id,
            'board_column_id' => $data['column']->id,
            'title' => 'New Task',
            'description' => 'Task detail',
            'priority' => 'high',
            'assigned_to' => $data['user']->id,
            'redirect_to' => 'show',
        ]);

        $task = Task::where('title', 'New Task')->firstOrFail();
        $taskResponse->assertRedirect(route('tasks.show', $task));

        $this->patch(route('tasks.update', $task), [
            'title' => 'Updated Task',
            'priority' => 'urgent',
            'status' => 'in_progress',
            'assigned_to' => $data['user']->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('documents', ['id' => $document->id, 'name' => 'Updated Document']);
        $this->assertDatabaseHas('projects', ['id' => $data['project']->id, 'name' => 'Updated Project']);
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => 'Updated Task']);

        $this->delete(route('tasks.destroy', $task))->assertRedirect(route('projects.show', $data['project']));
        $this->assertSoftDeleted('tasks', ['id' => $task->id]);
    }

    public function test_project_cannot_be_assigned_to_business_unit_from_another_workspace(): void
    {
        $data = $this->createWorkspaceSetup();

        $otherUser = User::factory()->create();
        $otherWorkspace = Workspace::create([
            'owner_id' => $otherUser->id,
            'name' => 'Other Workspace',
            'slug' => 'other-workspace',
        ]);

        WorkspaceMember::create([
            'workspace_id' => $otherWorkspace->id,
            'user_id' => $otherUser->id,
            'role' => 'owner',
            'joined_at' => now(),
        ]);

        $foreignUnit = BusinessUnit::create([
            'workspace_id' => $otherWorkspace->id,
            'name' => 'Foreign Unit',
            'slug' => 'foreign-unit',
            'code' => 'FOR',
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $this->actingAs($data['user']);

        $this->patch(route('projects.update', $data['project']), [
            'business_unit_id' => $foreignUnit->id,
            'name' => 'Updated Project',
            'code' => 'UPD',
            'description' => 'Updated project',
            'client_name' => 'Client',
            'manager_id' => $data['user']->id,
            'status' => 'active',
            'priority' => 'high',
            'progress' => 25,
        ])->assertSessionHasErrors('business_unit_id');

        $this->assertDatabaseMissing('projects', [
            'id' => $data['project']->id,
            'business_unit_id' => $foreignUnit->id,
        ]);
    }

    public function test_crm_forms_reject_relations_from_another_workspace(): void
    {
        $data = $this->createWorkspaceSetup();

        $otherUser = User::factory()->create();
        $otherWorkspace = Workspace::create([
            'owner_id' => $otherUser->id,
            'name' => 'Other Workspace',
            'slug' => 'other-workspace',
        ]);

        WorkspaceMember::create([
            'workspace_id' => $otherWorkspace->id,
            'user_id' => $otherUser->id,
            'role' => 'owner',
            'joined_at' => now(),
        ]);

        $foreignUnit = BusinessUnit::create([
            'workspace_id' => $otherWorkspace->id,
            'name' => 'Foreign Unit',
            'slug' => 'foreign-unit',
            'code' => 'FOR',
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $foreignCompany = Company::create([
            'workspace_id' => $otherWorkspace->id,
            'name' => 'Foreign Company',
            'status' => 'active',
        ]);

        $foreignContact = Contact::create([
            'workspace_id' => $otherWorkspace->id,
            'company_id' => $foreignCompany->id,
            'name' => 'Foreign Contact',
            'status' => 'active',
        ]);

        $foreignSource = \App\Models\LeadSource::create([
            'workspace_id' => $otherWorkspace->id,
            'name' => 'Foreign Source',
            'is_active' => true,
        ]);

        $foreignPipeline = Pipeline::create([
            'workspace_id' => $otherWorkspace->id,
            'business_unit_id' => $foreignUnit->id,
            'name' => 'Foreign Pipeline',
            'is_default' => true,
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $foreignStage = PipelineStage::create([
            'pipeline_id' => $foreignPipeline->id,
            'name' => 'Foreign Stage',
            'slug' => 'foreign-stage',
            'probability' => 50,
            'sort_order' => 0,
            'is_active' => true,
        ]);

        $foreignLead = Lead::create([
            'workspace_id' => $otherWorkspace->id,
            'business_unit_id' => $foreignUnit->id,
            'name' => 'Foreign Lead',
            'status' => 'new',
        ]);

        $foreignOpportunity = Opportunity::create([
            'workspace_id' => $otherWorkspace->id,
            'business_unit_id' => $foreignUnit->id,
            'pipeline_id' => $foreignPipeline->id,
            'pipeline_stage_id' => $foreignStage->id,
            'title' => 'Foreign Opportunity',
            'status' => 'open',
        ]);

        $this->actingAs($data['user']);

        $this->post(route('companies.store'), [
            'name' => 'Test Company',
            'internal_pic_id' => $otherUser->id,
            'business_unit_ids' => [$foreignUnit->id],
        ])->assertSessionHasErrors(['internal_pic_id', 'business_unit_ids.0']);

        $this->post(route('pipelines.store'), [
            'business_unit_id' => $foreignUnit->id,
            'name' => 'Test Pipeline',
        ])->assertSessionHasErrors('business_unit_id');

        $this->post(route('leads.store'), [
            'business_unit_id' => $foreignUnit->id,
            'name' => 'Lead',
            'company_id' => $foreignCompany->id,
            'contact_id' => $foreignContact->id,
            'lead_source_id' => $foreignSource->id,
            'pic_id' => $otherUser->id,
        ])->assertSessionHasErrors(['business_unit_id', 'company_id', 'contact_id', 'lead_source_id', 'pic_id']);

        $this->post(route('prospects.store'), [
            'business_unit_id' => $foreignUnit->id,
            'name' => 'Prospect',
            'company_id' => $foreignCompany->id,
            'contact_id' => $foreignContact->id,
            'lead_source_id' => $foreignSource->id,
            'pic_id' => $otherUser->id,
        ])->assertSessionHasErrors(['business_unit_id', 'company_id', 'contact_id', 'lead_source_id', 'pic_id']);

        $this->post(route('opportunities.store'), [
            'business_unit_id' => $foreignUnit->id,
            'pipeline_id' => $foreignPipeline->id,
            'pipeline_stage_id' => $foreignStage->id,
            'title' => 'Opportunity',
            'company_id' => $foreignCompany->id,
            'contact_id' => $foreignContact->id,
            'pic_id' => $otherUser->id,
            'lead_source_id' => $foreignSource->id,
        ])->assertSessionHasErrors(['business_unit_id', 'pipeline_id', 'pipeline_stage_id', 'company_id', 'contact_id', 'pic_id', 'lead_source_id']);

        $this->post(route('follow-ups.store'), [
            'title' => 'Follow up',
            'due_date' => now()->addDay()->toDateTimeString(),
            'business_unit_id' => $foreignUnit->id,
            'company_id' => $foreignCompany->id,
            'lead_id' => $foreignLead->id,
            'opportunity_id' => $foreignOpportunity->id,
            'pic_id' => $otherUser->id,
        ])->assertSessionHasErrors(['business_unit_id', 'company_id', 'lead_id', 'opportunity_id', 'pic_id']);

        $this->patch(route('projects.update', $data['project']), [
            'name' => 'Updated Project',
            'code' => 'UPD',
            'description' => 'Updated project',
            'client_name' => 'Client',
            'manager_id' => $otherUser->id,
            'status' => 'active',
            'priority' => 'high',
            'progress' => 25,
        ])->assertSessionHasErrors('manager_id');
    }

    public function test_crm_conversion_and_stage_move_reject_foreign_pipeline_relations(): void
    {
        $data = $this->createWorkspaceSetup();

        $unit = BusinessUnit::create([
            'workspace_id' => $data['workspace']->id,
            'name' => 'Main Unit',
            'slug' => 'main-unit',
            'code' => 'MAIN',
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $lead = Lead::create([
            'workspace_id' => $data['workspace']->id,
            'business_unit_id' => $unit->id,
            'name' => 'Main Lead',
            'status' => 'new',
        ]);

        $prospect = Prospect::create([
            'workspace_id' => $data['workspace']->id,
            'business_unit_id' => $unit->id,
            'name' => 'Main Prospect',
            'approach_status' => 'new',
        ]);

        $mainPipeline = Pipeline::create([
            'workspace_id' => $data['workspace']->id,
            'business_unit_id' => $unit->id,
            'name' => 'Main Pipeline',
            'is_default' => true,
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $mainStage = PipelineStage::create([
            'pipeline_id' => $mainPipeline->id,
            'name' => 'Main Stage',
            'slug' => 'main-stage',
            'probability' => 50,
            'sort_order' => 0,
            'is_active' => true,
        ]);

        $opportunity = Opportunity::create([
            'workspace_id' => $data['workspace']->id,
            'business_unit_id' => $unit->id,
            'pipeline_id' => $mainPipeline->id,
            'pipeline_stage_id' => $mainStage->id,
            'title' => 'Main Opportunity',
            'status' => 'open',
        ]);

        $otherUser = User::factory()->create();
        $otherWorkspace = Workspace::create([
            'owner_id' => $otherUser->id,
            'name' => 'Foreign Workspace',
            'slug' => 'foreign-workspace',
        ]);

        WorkspaceMember::create([
            'workspace_id' => $otherWorkspace->id,
            'user_id' => $otherUser->id,
            'role' => 'owner',
            'joined_at' => now(),
        ]);

        $foreignUnit = BusinessUnit::create([
            'workspace_id' => $otherWorkspace->id,
            'name' => 'Foreign Unit',
            'slug' => 'foreign-unit-2',
            'code' => 'FOR2',
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $foreignPipeline = Pipeline::create([
            'workspace_id' => $otherWorkspace->id,
            'business_unit_id' => $foreignUnit->id,
            'name' => 'Foreign Pipeline',
            'is_default' => true,
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $foreignStage = PipelineStage::create([
            'pipeline_id' => $foreignPipeline->id,
            'name' => 'Foreign Stage',
            'slug' => 'foreign-stage-2',
            'probability' => 75,
            'sort_order' => 0,
            'is_active' => true,
        ]);

        $this->actingAs($data['user']);

        $this->post(route('leads.convert', $lead), [
            'pipeline_id' => $foreignPipeline->id,
            'pipeline_stage_id' => $foreignStage->id,
            'title' => 'Converted Lead',
        ])->assertSessionHasErrors(['pipeline_id', 'pipeline_stage_id']);

        $this->post(route('prospects.convert', $prospect), [
            'pipeline_id' => $foreignPipeline->id,
            'pipeline_stage_id' => $foreignStage->id,
            'title' => 'Converted Prospect',
        ])->assertSessionHasErrors(['pipeline_id', 'pipeline_stage_id']);

        $this->post(route('opportunities.move-stage', $opportunity), [
            'pipeline_stage_id' => $foreignStage->id,
        ])->assertSessionHasErrors('pipeline_stage_id');
    }

    public function test_project_update_normalizes_null_progress_to_zero(): void
    {
        $data = $this->createWorkspaceSetup();

        $this->actingAs($data['user']);

        $this->patch(route('projects.update', $data['project']), [
            'name' => 'Updated Project Null Progress',
            'code' => 'UP2',
            'description' => 'Updated project',
            'client_name' => 'Client',
            'manager_id' => $data['user']->id,
            'status' => 'active',
            'priority' => 'high',
            'progress' => null,
        ])->assertRedirect();

        $this->assertDatabaseHas('projects', [
            'id' => $data['project']->id,
            'name' => 'Updated Project Null Progress',
            'progress' => 0,
        ]);
    }

    public function test_task_update_normalizes_null_progress_to_zero(): void
    {
        $data = $this->createWorkspaceSetup();

        $this->actingAs($data['user']);

        $this->patch(route('tasks.update', $data['task']), [
            'title' => 'Task Dengan Progress Null',
            'priority' => 'medium',
            'status' => 'todo',
            'assigned_to' => null,
            'progress' => null,
        ])->assertRedirect();

        $this->assertDatabaseHas('tasks', [
            'id' => $data['task']->id,
            'title' => 'Task Dengan Progress Null',
            'progress' => 0,
        ]);
    }

    public function test_task_attachment_can_be_uploaded_and_deleted(): void
    {
        Storage::fake('public');
        $data = $this->createWorkspaceSetup();
        Permission::findOrCreate('attachment.upload');
        Permission::findOrCreate('attachment.delete');
        $data['user']->givePermissionTo(['attachment.upload', 'attachment.delete']);

        $this->actingAs($data['user']);

        $this->post(route('task-attachments.store', $data['task']), [
            'files' => [
                UploadedFile::fake()->create('brief.pdf', 256, 'application/pdf'),
                UploadedFile::fake()->image('preview.png'),
            ],
        ])->assertCreated()
            ->assertJsonCount(2, 'attachments');

        $attachments = TaskAttachment::query()->orderBy('id')->get();
        $attachment = $attachments->firstOrFail();

        $this->assertCount(2, $attachments);

        $this->assertDatabaseHas('task_attachments', [
            'id' => $attachment->id,
            'task_id' => $data['task']->id,
            'uploaded_by' => $data['user']->id,
            'original_name' => 'brief.pdf',
        ]);

        Storage::disk('public')->assertExists($attachment->path);

        $this->get(route('task-attachments.show', [$data['task'], $attachment]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->delete(route('task-attachments.destroy', [$data['task'], $attachment]))
            ->assertOk();

        $this->assertSoftDeleted('task_attachments', ['id' => $attachment->id]);
        Storage::disk('public')->assertMissing($attachment->path);
    }

    public function test_task_attachment_cannot_be_deleted_through_another_task_route(): void
    {
        Storage::fake('public');
        $data = $this->createWorkspaceSetup();
        Permission::findOrCreate('attachment.delete');
        $data['user']->givePermissionTo('attachment.delete');
        $otherTask = Task::create([
            'project_id' => $data['project']->id,
            'board_id' => $data['board']->id,
            'board_column_id' => $data['column']->id,
            'title' => 'Another Task',
            'status' => 'todo',
            'priority' => 'medium',
            'assigned_to' => $data['user']->id,
            'reporter_id' => $data['user']->id,
            'order' => 1,
        ]);

        $attachment = TaskAttachment::create([
            'task_id' => $data['task']->id,
            'uploaded_by' => $data['user']->id,
            'filename' => 'proof.pdf',
            'original_name' => 'proof.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1024,
            'path' => 'attachments/tasks/'.$data['task']->id.'/proof.pdf',
        ]);

        Storage::disk('public')->put($attachment->path, 'proof');

        $this->actingAs($data['user'])
            ->delete(route('task-attachments.destroy', [$otherTask, $attachment]))
            ->assertNotFound();

        $this->assertDatabaseHas('task_attachments', [
            'id' => $attachment->id,
            'deleted_at' => null,
        ]);
        Storage::disk('public')->assertExists($attachment->path);
    }

    public function test_task_attachment_order_can_be_reordered(): void
    {
        Storage::fake('public');
        $data = $this->createWorkspaceSetup();
        Permission::findOrCreate('attachment.reorder');
        $data['user']->givePermissionTo('attachment.reorder');

        $first = TaskAttachment::create([
            'task_id' => $data['task']->id,
            'uploaded_by' => $data['user']->id,
            'filename' => 'first.pdf',
            'original_name' => 'first.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1024,
            'path' => 'attachments/tasks/'.$data['task']->id.'/first.pdf',
            'sort_order' => 0,
        ]);

        $second = TaskAttachment::create([
            'task_id' => $data['task']->id,
            'uploaded_by' => $data['user']->id,
            'filename' => 'second.pdf',
            'original_name' => 'second.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1024,
            'path' => 'attachments/tasks/'.$data['task']->id.'/second.pdf',
            'sort_order' => 1,
        ]);

        $this->actingAs($data['user'])
            ->post(route('task-attachments.reorder', $data['task']), [
                'ids' => [$second->id, $first->id],
            ])
            ->assertOk();

        $this->assertDatabaseHas('task_attachments', [
            'id' => $second->id,
            'sort_order' => 0,
        ]);

        $this->assertDatabaseHas('task_attachments', [
            'id' => $first->id,
            'sort_order' => 1,
        ]);
    }

    public function test_task_attachment_validation_returns_friendly_message_for_invalid_extension(): void
    {
        Storage::fake('public');
        $data = $this->createWorkspaceSetup();
        Permission::findOrCreate('attachment.upload');
        $data['user']->givePermissionTo('attachment.upload');

        $response = $this->actingAs($data['user'])
            ->post(route('task-attachments.store', $data['task']), [
                'files' => [
                    UploadedFile::fake()->create('script.exe', 10, 'application/octet-stream'),
                ],
            ]);

        $response->assertSessionHasErrors([
            'files.0',
        ]);
    }

    public function test_task_attachment_requires_explicit_permissions(): void
    {
        Storage::fake('public');
        $data = $this->createWorkspaceSetup();
        Permission::findOrCreate('attachment.upload');
        Permission::findOrCreate('attachment.delete');
        Permission::findOrCreate('attachment.reorder');

        $this->actingAs($data['user'])
            ->post(route('task-attachments.store', $data['task']), [
                'files' => [UploadedFile::fake()->create('brief.pdf', 256, 'application/pdf')],
            ])
            ->assertForbidden();

        $attachment = TaskAttachment::create([
            'task_id' => $data['task']->id,
            'uploaded_by' => $data['user']->id,
            'filename' => 'proof.pdf',
            'original_name' => 'proof.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1024,
            'path' => 'attachments/tasks/'.$data['task']->id.'/proof.pdf',
            'sort_order' => 0,
        ]);

        $this->actingAs($data['user'])
            ->delete(route('task-attachments.destroy', [$data['task'], $attachment]))
            ->assertForbidden();

        $this->actingAs($data['user'])
            ->post(route('task-attachments.reorder', $data['task']), [
                'ids' => [$attachment->id],
            ])
            ->assertForbidden();
    }

    public function test_project_delete_can_be_undone_within_allowed_window(): void
    {
        $data = $this->createWorkspaceSetup();

        $this->actingAs($data['user']);

        $this->delete(route('projects.destroy', $data['project']))
            ->assertRedirect(route('projects.index'))
            ->assertSessionHas('undo', fn (array $undo) => ($undo['type'] ?? null) === 'project_delete');

        $this->assertSoftDeleted('projects', ['id' => $data['project']->id]);

        $this->post(route('projects.restore', $data['project']->id))
            ->assertRedirect(route('projects.show', $data['project']->id));

        $this->assertDatabaseHas('projects', [
            'id' => $data['project']->id,
            'deleted_at' => null,
        ]);
    }

    public function test_project_restore_fails_after_undo_window_expires(): void
    {
        $data = $this->createWorkspaceSetup();

        $this->actingAs($data['user']);

        $this->delete(route('projects.destroy', $data['project']))->assertRedirect(route('projects.index'));

        DB::table('projects')
            ->where('id', $data['project']->id)
            ->update([
                'deleted_at' => now()->subMinutes(16),
            ]);

        $this->post(route('projects.restore', $data['project']->id))
            ->assertRedirect(route('projects.index'))
            ->assertSessionHas('error', 'Batas waktu undo project sudah habis.');

        $this->assertSoftDeleted('projects', ['id' => $data['project']->id]);
    }

    public function test_workspace_users_can_be_created_updated_and_removed(): void
    {
        $data = $this->createWorkspaceSetup();

        $this->actingAs($data['user']);

        $this->get(route('team'))->assertOk();

        $this->post(route('users.store'), [
            'name' => 'New Member',
            'email' => 'member@example.com',
            'password' => 'password123',
            'role' => 'member',
        ])->assertRedirect();

        $member = User::where('email', 'member@example.com')->firstOrFail();

        $this->assertDatabaseHas('workspace_members', [
            'workspace_id' => $data['workspace']->id,
            'user_id' => $member->id,
            'role' => 'member',
        ]);

        $this->put(route('users.update', $member), [
            'name' => 'Updated Member',
            'email' => 'updated-member@example.com',
            'password' => '',
            'role' => 'admin',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $member->id,
            'name' => 'Updated Member',
            'email' => 'updated-member@example.com',
        ]);

        $this->assertDatabaseHas('workspace_members', [
            'workspace_id' => $data['workspace']->id,
            'user_id' => $member->id,
            'role' => 'admin',
        ]);

        $this->delete(route('users.destroy', $member))->assertRedirect();

        $this->assertDatabaseMissing('workspace_members', [
            'workspace_id' => $data['workspace']->id,
            'user_id' => $member->id,
        ]);
    }

    public function test_calendar_events_can_be_created_updated_and_deleted(): void
    {
        $data = $this->createWorkspaceSetup();

        $this->actingAs($data['user']);

        $this->get(route('calendar'))->assertOk();

        $this->post(route('calendar-events.store'), [
            'title' => 'Rapat Project',
            'description' => 'Diskusi agenda weekly',
            'location' => 'Ruang Meeting',
            'type' => 'meeting',
            'project_id' => $data['project']->id,
            'start_at' => '2026-07-12 09:00:00',
            'end_at' => '2026-07-12 10:00:00',
            'is_all_day' => false,
            'color' => '#22c55e',
        ])->assertRedirect();

        $event = CalendarEvent::where('title', 'Rapat Project')->firstOrFail();

        $this->assertDatabaseHas('calendar_events', [
            'id' => $event->id,
            'workspace_id' => $data['workspace']->id,
            'project_id' => $data['project']->id,
            'user_id' => $data['user']->id,
            'type' => 'meeting',
        ]);

        $this->put(route('calendar-events.update', $event), [
            'title' => 'Rapat Update',
            'description' => 'Update agenda dan PIC',
            'location' => 'Google Meet',
            'type' => 'agenda',
            'project_id' => $data['project']->id,
            'start_at' => '2026-07-13 13:00:00',
            'end_at' => '2026-07-13 14:00:00',
            'is_all_day' => false,
            'color' => '#6366f1',
        ])->assertRedirect();

        $this->assertDatabaseHas('calendar_events', [
            'id' => $event->id,
            'title' => 'Rapat Update',
            'location' => 'Google Meet',
            'type' => 'agenda',
        ]);

        $this->delete(route('calendar-events.destroy', $event))->assertRedirect();

        $this->assertSoftDeleted('calendar_events', ['id' => $event->id]);
    }

    public function test_crm_menu_pages_and_crud_endpoints_work(): void
    {
        $data = $this->createWorkspaceSetup();

        $unit = BusinessUnit::create([
            'workspace_id' => $data['workspace']->id,
            'name' => 'CRM Unit',
            'slug' => 'crm-unit',
            'code' => 'CRM',
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $leadSource = \App\Models\LeadSource::create([
            'workspace_id' => $data['workspace']->id,
            'name' => 'Website',
            'channel' => 'Website',
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $this->actingAs($data['user']);

        foreach ([
            route('crm.index'),
            route('business-units.index'),
            route('companies.index'),
            route('leads.index'),
            route('prospects.index'),
            route('opportunities.index'),
            route('follow-ups.index'),
            route('pipelines.index'),
            route('kpi.index'),
            route('customers.index'),
            route('content.index'),
            route('campaigns.index'),
            route('reports.index'),
        ] as $url) {
            $response = $this->get($url);

            $this->assertTrue(
                in_array($response->getStatusCode(), [200, 302], true),
                "Expected {$url} to return 200 or 302, got {$response->getStatusCode()}."
            );
        }

        $this->post(route('companies.store'), [
            'name' => 'Acme Corp',
            'type' => 'company',
            'segment' => 'SMB',
            'industry' => 'Technology',
            'status' => 'active',
            'city' => 'Pontianak',
            'website' => 'https://example.com',
            'internal_pic_id' => $data['user']->id,
            'business_unit_ids' => [$unit->id],
        ])->assertRedirect();

        $company = Company::where('name', 'Acme Corp')->firstOrFail();

        $this->get(route('companies.show', $company))->assertOk();

        $this->put(route('companies.update', $company), [
            'name' => 'Acme Updated',
            'type' => 'company',
            'segment' => 'Enterprise',
            'industry' => 'Technology',
            'status' => 'active',
            'city' => 'Jakarta',
            'internal_pic_id' => $data['user']->id,
            'business_unit_ids' => [$unit->id],
        ])->assertRedirect();

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'name' => 'Acme Updated',
            'city' => 'Jakarta',
        ]);

        $this->post(route('contacts.store', $company), [
            'name' => 'Budi Contact',
            'position' => 'Owner',
            'whatsapp' => '081234567890',
            'email' => 'budi@example.com',
            'status' => 'active',
            'consent_to_contact' => true,
        ])->assertRedirect();

        $contact = Contact::where('company_id', $company->id)->firstOrFail();

        $this->put(route('contacts.update', [$company, $contact]), [
            'name' => 'Budi Updated',
            'position' => 'Director',
            'whatsapp' => '081234567891',
            'email' => 'budi.updated@example.com',
            'status' => 'active',
            'consent_to_contact' => true,
        ])->assertRedirect();

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'name' => 'Budi Updated',
        ]);

        $this->post(route('pipelines.store'), [
            'business_unit_id' => $unit->id,
            'name' => 'Sales Pipeline',
            'description' => 'Pipeline test',
            'is_default' => true,
            'is_active' => true,
        ])->assertRedirect();

        $pipeline = Pipeline::where('name', 'Sales Pipeline')->firstOrFail();

        $this->put(route('pipelines.update', $pipeline), [
            'business_unit_id' => $unit->id,
            'name' => 'Sales Pipeline Updated',
            'description' => 'Pipeline updated',
            'is_default' => true,
            'is_active' => true,
        ])->assertRedirect();

        $this->post(route('pipelines.stages.store', $pipeline), [
            'name' => 'Discovery',
            'color' => '#14b8a6',
            'probability' => 30,
            'is_won' => false,
            'is_lost' => false,
        ])->assertRedirect();

        $stage = PipelineStage::where('pipeline_id', $pipeline->id)->where('name', 'Discovery')->firstOrFail();

        $this->put(route('pipelines.stages.update', [$pipeline, $stage]), [
            'name' => 'Proposal',
            'color' => '#2563eb',
            'probability' => 60,
            'is_active' => true,
            'is_won' => false,
            'is_lost' => false,
        ])->assertRedirect();

        $this->assertDatabaseHas('pipeline_stages', [
            'id' => $stage->id,
            'name' => 'Proposal',
            'probability' => 60,
        ]);

        $this->post(route('leads.store'), [
            'business_unit_id' => $unit->id,
            'name' => 'Lead Test',
            'company_id' => $company->id,
            'contact_id' => $contact->id,
            'lead_source_id' => $leadSource->id,
            'pic_id' => $data['user']->id,
            'whatsapp' => '081234567892',
            'email' => 'lead@example.com',
            'need_type' => 'Website',
            'estimated_budget' => 1000000,
            'temperature' => 'warm',
        ])->assertRedirect();

        $lead = Lead::where('name', 'Lead Test')->firstOrFail();

        $this->put(route('leads.update', $lead), [
            'business_unit_id' => $unit->id,
            'name' => 'Lead Updated',
            'company_id' => $company->id,
            'contact_id' => $contact->id,
            'lead_source_id' => $leadSource->id,
            'pic_id' => $data['user']->id,
            'whatsapp' => '081234567893',
            'email' => 'lead.updated@example.com',
            'need_type' => 'System',
            'estimated_budget' => 1500000,
            'temperature' => 'hot',
            'status' => 'qualified',
        ])->assertRedirect();

        $this->assertDatabaseHas('leads', [
            'id' => $lead->id,
            'name' => 'Lead Updated',
            'status' => 'qualified',
        ]);

        $this->post(route('prospects.store'), [
            'business_unit_id' => $unit->id,
            'name' => 'Prospect Test',
            'company_id' => $company->id,
            'contact_id' => $contact->id,
            'lead_source_id' => $leadSource->id,
            'pic_id' => $data['user']->id,
            'city' => 'Pontianak',
            'approach_status' => 'new',
        ])->assertRedirect();

        $prospect = Prospect::where('name', 'Prospect Test')->firstOrFail();

        $this->put(route('prospects.update', $prospect), [
            'business_unit_id' => $unit->id,
            'name' => 'Prospect Updated',
            'company_id' => $company->id,
            'contact_id' => $contact->id,
            'lead_source_id' => $leadSource->id,
            'pic_id' => $data['user']->id,
            'city' => 'Jakarta',
            'approach_status' => 'interested',
        ])->assertRedirect();

        $this->assertDatabaseHas('prospects', [
            'id' => $prospect->id,
            'name' => 'Prospect Updated',
            'approach_status' => 'interested',
        ]);

        $this->post(route('opportunities.store'), [
            'business_unit_id' => $unit->id,
            'pipeline_id' => $pipeline->id,
            'pipeline_stage_id' => $stage->id,
            'title' => 'Opportunity Test',
            'company_id' => $company->id,
            'contact_id' => $contact->id,
            'pic_id' => $data['user']->id,
            'lead_source_id' => $leadSource->id,
            'service_name' => 'Website',
            'estimated_value' => 2500000,
            'probability' => 60,
        ])->assertRedirect();

        $opportunity = Opportunity::where('title', 'Opportunity Test')->firstOrFail();

        $this->put(route('opportunities.update', $opportunity), [
            'business_unit_id' => $unit->id,
            'pipeline_id' => $pipeline->id,
            'pipeline_stage_id' => $stage->id,
            'title' => 'Opportunity Updated',
            'company_id' => $company->id,
            'contact_id' => $contact->id,
            'pic_id' => $data['user']->id,
            'lead_source_id' => $leadSource->id,
            'service_name' => 'System',
            'estimated_value' => 3000000,
            'probability' => 70,
            'status' => 'open',
        ])->assertRedirect();

        $this->assertDatabaseHas('opportunities', [
            'id' => $opportunity->id,
            'title' => 'Opportunity Updated',
        ]);

        $this->post(route('opportunities.move-stage', $opportunity), [
            'pipeline_stage_id' => $stage->id,
        ])->assertOk();

        $this->post(route('leads.convert', $lead), [
            'pipeline_id' => $pipeline->id,
            'pipeline_stage_id' => $stage->id,
            'title' => 'Converted Lead Opportunity',
        ])->assertRedirect(route('opportunities.index'));

        $this->post(route('prospects.convert', $prospect), [
            'pipeline_id' => $pipeline->id,
            'pipeline_stage_id' => $stage->id,
            'title' => 'Converted Prospect Opportunity',
        ])->assertRedirect(route('opportunities.index'));

        $this->post(route('follow-ups.store'), [
            'title' => 'Follow Up Test',
            'due_date' => now()->addDay()->toDateTimeString(),
            'business_unit_id' => $unit->id,
            'company_id' => $company->id,
            'lead_id' => $lead->id,
            'opportunity_id' => $opportunity->id,
            'pic_id' => $data['user']->id,
            'priority' => 'medium',
            'channel' => 'whatsapp',
        ])->assertRedirect();

        $followUp = FollowUp::where('title', 'Follow Up Test')->firstOrFail();

        $this->put(route('follow-ups.update', $followUp), [
            'title' => 'Follow Up Updated',
            'due_date' => now()->addDays(2)->toDateTimeString(),
            'business_unit_id' => $unit->id,
            'company_id' => $company->id,
            'lead_id' => $lead->id,
            'opportunity_id' => $opportunity->id,
            'pic_id' => $data['user']->id,
            'priority' => 'high',
            'channel' => 'phone',
            'status' => 'scheduled',
        ])->assertRedirect();

        $this->post(route('follow-ups.complete', $followUp), [
            'completion_note' => 'Sudah dihubungi',
        ])->assertRedirect();

        $this->assertDatabaseHas('follow_ups', [
            'id' => $followUp->id,
            'title' => 'Follow Up Updated',
            'status' => 'done',
        ]);

        $this->delete(route('follow-ups.destroy', $followUp))->assertRedirect();
        $this->delete(route('opportunities.destroy', $opportunity))->assertRedirect();
        $this->delete(route('prospects.destroy', $prospect))->assertRedirect();
        $this->delete(route('leads.destroy', $lead))->assertRedirect();
        $this->delete(route('pipelines.stages.destroy', [$pipeline, $stage]))->assertRedirect();
        $this->delete(route('pipelines.destroy', $pipeline))->assertRedirect();
        $this->delete(route('contacts.destroy', [$company, $contact]))->assertRedirect();
        $this->delete(route('companies.destroy', $company))->assertRedirect();

        $this->assertSoftDeleted('follow_ups', ['id' => $followUp->id]);
        $this->assertSoftDeleted('opportunities', ['id' => $opportunity->id]);
        $this->assertSoftDeleted('prospects', ['id' => $prospect->id]);
        $this->assertSoftDeleted('leads', ['id' => $lead->id]);
        $this->assertSoftDeleted('pipeline_stages', ['id' => $stage->id]);
        $this->assertSoftDeleted('pipelines', ['id' => $pipeline->id]);
        $this->assertSoftDeleted('contacts', ['id' => $contact->id]);
        $this->assertSoftDeleted('companies', ['id' => $company->id]);
    }
}
