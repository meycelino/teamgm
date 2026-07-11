<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\BoardColumn;
use App\Models\CalendarEvent;
use App\Models\Document;
use App\Models\Project;
use App\Models\ProjectMember;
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
}
