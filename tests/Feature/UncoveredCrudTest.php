<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\BoardColumn;
use App\Models\Document;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Shortcut;
use App\Models\Task;
use App\Models\TaskChecklist;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UncoveredCrudTest extends TestCase
{
    use RefreshDatabase;

    private function setupProject(?User $user = null): array
    {
        $user ??= User::factory()->create();

        $workspace = Workspace::create(['owner_id' => $user->id, 'name' => 'WS', 'slug' => 'ws-'.uniqid()]);
        WorkspaceMember::create(['workspace_id' => $workspace->id, 'user_id' => $user->id, 'role' => 'owner', 'joined_at' => now()]);
        $user->update(['current_workspace_id' => $workspace->id]);

        $project = Project::create([
            'workspace_id' => $workspace->id, 'manager_id' => $user->id, 'name' => 'P',
            'status' => 'active', 'priority' => 'medium', 'cover_color' => '#6366f1',
        ]);
        ProjectMember::create(['project_id' => $project->id, 'user_id' => $user->id, 'role' => 'manager', 'added_by' => $user->id]);

        $board = Board::create(['project_id' => $project->id, 'name' => 'Main', 'is_default' => true, 'order' => 0]);
        $column = BoardColumn::create(['board_id' => $board->id, 'name' => 'To Do', 'order' => 0]);
        $task = Task::create([
            'project_id' => $project->id, 'board_id' => $board->id, 'board_column_id' => $column->id,
            'title' => 'T', 'status' => 'todo', 'priority' => 'medium',
            'assigned_to' => $user->id, 'reporter_id' => $user->id, 'order' => 0,
        ]);

        return compact('user', 'workspace', 'project', 'board', 'column', 'task');
    }

    public function test_workspace_crud_and_switch(): void
    {
        $d = $this->setupProject();
        $this->actingAs($d['user']);

        $this->get(route('workspaces.index'))->assertOk();
        $this->get(route('workspaces.create'))->assertOk();
        $this->post(route('workspaces.store'), ['name' => 'Kedua'])->assertSessionHasNoErrors()->assertRedirect();

        $second = Workspace::where('name', 'Kedua')->firstOrFail();
        $this->put(route('workspaces.update', $second), ['name' => 'Kedua Edit'])->assertSessionHasNoErrors();
        $this->assertSame('Kedua Edit', $second->fresh()->name);

        $this->post(route('workspaces.switch', $second))->assertRedirect();
        $this->delete(route('workspaces.destroy', $second))->assertRedirect(route('workspaces.index'));
        $this->assertSoftDeleted($second);
    }

    public function test_workspace_and_project_members_crud(): void
    {
        $d = $this->setupProject();
        $other = User::factory()->create();
        $this->actingAs($d['user']);

        $this->post(route('workspace-members.store', $d['workspace']), ['email' => $other->email, 'role' => 'member'])->assertSessionHasNoErrors();
        $this->put(route('workspace-members.update', [$d['workspace'], $other]), ['role' => 'admin'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('workspace_members', ['user_id' => $other->id, 'role' => 'admin']);

        $this->post(route('project-members.store', $d['project']), ['user_id' => $other->id, 'role' => 'member'])->assertSessionHasNoErrors();
        $this->put(route('project-members.update', [$d['project'], $other]), ['role' => 'viewer'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('project_members', ['user_id' => $other->id, 'role' => 'viewer']);
        $this->delete(route('project-members.destroy', [$d['project'], $other]))->assertRedirect();
        $this->assertDatabaseMissing('project_members', ['user_id' => $other->id]);

        $this->delete(route('workspace-members.destroy', [$d['workspace'], $other]))->assertRedirect();
        $this->assertDatabaseMissing('workspace_members', ['user_id' => $other->id]);
    }

    public function test_project_create_and_archive(): void
    {
        $d = $this->setupProject();
        $this->actingAs($d['user']);

        $this->post(route('projects.store'), ['name' => 'Baru', 'priority' => 'high'])->assertSessionHasNoErrors()->assertRedirect();
        $project = Project::where('name', 'Baru')->firstOrFail();

        $this->post(route('projects.archive', $project))->assertRedirect();
        $this->assertSame('archived', $project->fresh()->status);
    }

    public function test_board_and_column_crud(): void
    {
        $d = $this->setupProject();
        $this->actingAs($d['user']);

        $this->get(route('boards.show', [$d['project'], $d['board']]))->assertOk();
        $this->post(route('boards.store', $d['project']), ['name' => 'Board 2'])->assertSessionHasNoErrors();
        $board = Board::where('name', 'Board 2')->firstOrFail();

        $this->put(route('boards.update', [$d['project'], $board]), ['name' => 'Board 2b'])->assertSessionHasNoErrors();
        $this->assertSame('Board 2b', $board->fresh()->name);

        $this->post(route('columns.store', [$d['project'], $board]), ['name' => 'Done'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('board_columns', ['board_id' => $board->id, 'name' => 'Done']);

        $this->delete(route('boards.destroy', [$d['project'], $board]))->assertRedirect();
        $this->assertSoftDeleted($board);
    }

    public function test_column_routes_reject_foreign_project_resources(): void
    {
        $d = $this->setupProject();
        $foreign = $this->setupProject(User::factory()->create());
        $this->actingAs($d['user']);

        $this->putJson(route('columns.update', [$d['project'], $d['board'], $foreign['column']]), ['name' => 'Hack'])->assertNotFound();
        $this->putJson(route('columns.update', [$d['project'], $foreign['board'], $foreign['column']]), ['name' => 'Hack'])->assertNotFound();
        $this->delete(route('columns.destroy', [$d['project'], $d['board'], $foreign['column']]))->assertNotFound();
        $this->post(route('columns.store', [$d['project'], $foreign['board']]), ['name' => 'Hack'])->assertNotFound();

        $this->assertSame('To Do', $foreign['column']->fresh()->name);
    }

    public function test_task_move_and_my_tasks(): void
    {
        $d = $this->setupProject();
        $target = BoardColumn::create(['board_id' => $d['board']->id, 'name' => 'Doing', 'order' => 1]);
        $this->actingAs($d['user']);

        $this->get(route('my-tasks'))->assertOk();
        $this->postJson(route('tasks.move', $d['task']), ['board_column_id' => $target->id, 'order' => 0])->assertOk();
        $this->assertSame($target->id, $d['task']->fresh()->board_column_id);
    }

    public function test_checklist_and_item_crud(): void
    {
        $d = $this->setupProject();
        $this->actingAs($d['user']);

        $checklistId = $this->postJson(route('checklists.store', $d['task']), ['title' => 'CL'])->assertCreated()->json('id');
        $checklist = TaskChecklist::findOrFail($checklistId);
        $this->putJson(route('checklists.update', [$d['task'], $checklist]), ['title' => 'CL2'])->assertOk();
        $this->assertSame('CL2', $checklist->fresh()->title);

        $itemId = $this->postJson(route('checklist-items.store', [$d['task'], $checklist]), ['content' => 'Item'])->assertCreated()->json('id');
        $this->putJson(route('checklist-items.update', [$d['task'], $checklist, $itemId]), ['is_completed' => true])->assertOk();
        $this->assertDatabaseHas('task_checklist_items', ['id' => $itemId, 'is_completed' => true]);
        $this->deleteJson(route('checklist-items.destroy', [$d['task'], $checklist, $itemId]))->assertOk();
        $this->assertDatabaseMissing('task_checklist_items', ['id' => $itemId]);

        $this->deleteJson(route('checklists.destroy', [$d['task'], $checklist]))->assertOk();
        $this->assertDatabaseMissing('task_checklists', ['id' => $checklistId]);
    }

    public function test_checklist_routes_reject_foreign_task_resources(): void
    {
        $d = $this->setupProject();
        $foreign = $this->setupProject(User::factory()->create());
        $foreignChecklist = TaskChecklist::create(['task_id' => $foreign['task']->id, 'title' => 'Asing', 'order' => 0]);
        $foreignItem = $foreignChecklist->items()->create(['content' => 'x', 'order' => 0, 'is_completed' => false]);
        $ownChecklist = TaskChecklist::create(['task_id' => $d['task']->id, 'title' => 'Milik', 'order' => 0]);
        $this->actingAs($d['user']);

        $this->putJson(route('checklists.update', [$d['task'], $foreignChecklist]), ['title' => 'Hack'])->assertNotFound();
        $this->deleteJson(route('checklists.destroy', [$d['task'], $foreignChecklist]))->assertNotFound();
        $this->postJson(route('checklist-items.store', [$d['task'], $foreignChecklist]), ['content' => 'Hack'])->assertNotFound();
        $this->deleteJson(route('checklist-items.destroy', [$d['task'], $ownChecklist, $foreignItem]))->assertNotFound();

        $this->assertSame('Asing', $foreignChecklist->fresh()->title);
        $this->assertDatabaseHas('task_checklist_items', ['id' => $foreignItem->id]);
    }

    public function test_document_show_and_destroy(): void
    {
        $d = $this->setupProject();
        $document = Document::create([
            'workspace_id' => $d['workspace']->id, 'project_id' => $d['project']->id, 'user_id' => $d['user']->id,
            'name' => 'Doc', 'type' => 'website', 'url' => 'https://example.com',
        ]);
        $this->actingAs($d['user']);

        $this->get(route('documents.show', $document))->assertOk();
        $this->delete(route('documents.destroy', $document))->assertRedirect();
        $this->assertSoftDeleted($document);
    }

    public function test_notifications_and_shortcut_toggles(): void
    {
        $d = $this->setupProject();
        $shortcut = Shortcut::create([
            'workspace_id' => $d['workspace']->id, 'user_id' => $d['user']->id, 'name' => 'S',
            'url' => 'https://example.com', 'category' => 'Website', 'scope' => 'workspace', 'order' => 0, 'is_active' => true,
        ]);
        $this->actingAs($d['user']);

        $this->get(route('notifications.index'))->assertOk();
        $this->post(route('notifications.mark-all-read'))->assertRedirect();

        $this->patchJson(route('shortcuts.toggle-dashboard', $shortcut))->assertOk();
        $this->postJson(route('shortcuts.toggle-favorite', $shortcut))->assertOk()->assertJson(['is_favorite' => true]);
        $this->postJson(route('shortcuts.reorder'), ['ids' => [$shortcut->id]])->assertOk();
    }

    public function test_storage_fallback_serves_public_files_without_symlink(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('avatars/a.txt', 'isi');
        $this->get('/storage/avatars/a.txt')->assertOk();
        $this->get('/storage/avatars/tidak-ada.txt')->assertNotFound();
        $this->get('/storage/../.env')->assertNotFound();
    }
}
