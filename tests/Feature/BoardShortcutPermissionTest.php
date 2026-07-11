<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\BoardColumn;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Shortcut;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\TaskCommentReaction;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class BoardShortcutPermissionTest extends TestCase
{
    use RefreshDatabase;

    private function setupWorkspace(): array
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $moderator = User::factory()->create();

        $workspace = Workspace::create([
            'owner_id' => $owner->id,
            'name' => 'Workspace Test',
            'slug' => 'workspace-test',
        ]);

        foreach ([$owner, $member, $moderator] as $user) {
            WorkspaceMember::create([
                'workspace_id' => $workspace->id,
                'user_id' => $user->id,
                'role' => $user->id === $owner->id ? 'owner' : 'member',
                'joined_at' => now(),
            ]);

            $user->update(['current_workspace_id' => $workspace->id]);
        }

        $project = Project::create([
            'workspace_id' => $workspace->id,
            'manager_id' => $owner->id,
            'name' => 'Project Test',
            'status' => 'active',
            'priority' => 'medium',
            'cover_color' => '#6366f1',
        ]);

        ProjectMember::create([
            'project_id' => $project->id,
            'user_id' => $owner->id,
            'role' => 'manager',
            'added_by' => $owner->id,
        ]);

        ProjectMember::create([
            'project_id' => $project->id,
            'user_id' => $member->id,
            'role' => 'member',
            'added_by' => $owner->id,
        ]);

        ProjectMember::create([
            'project_id' => $project->id,
            'user_id' => $moderator->id,
            'role' => 'member',
            'added_by' => $owner->id,
        ]);

        $board = Board::create([
            'project_id' => $project->id,
            'name' => 'Main Board',
            'is_default' => true,
            'order' => 0,
        ]);

        $todo = BoardColumn::create([
            'board_id' => $board->id,
            'name' => 'To Do',
            'order' => 0,
            'color' => '#60a5fa',
        ]);

        $done = BoardColumn::create([
            'board_id' => $board->id,
            'name' => 'Done',
            'order' => 1,
            'color' => '#34d399',
            'is_completed' => true,
            'auto_complete' => true,
        ]);

        $task = Task::create([
            'project_id' => $project->id,
            'board_id' => $board->id,
            'board_column_id' => $todo->id,
            'title' => 'Task Test',
            'status' => 'todo',
            'priority' => 'medium',
            'assigned_to' => $owner->id,
            'reporter_id' => $owner->id,
            'order' => 0,
        ]);

        $comment = TaskComment::create([
            'task_id' => $task->id,
            'user_id' => $owner->id,
            'content' => 'Initial comment',
        ]);

        Shortcut::create([
            'workspace_id' => $workspace->id,
            'user_id' => $owner->id,
            'name' => 'Visible shortcut',
            'url' => 'https://example.com/visible',
            'category' => 'Website',
            'scope' => 'workspace',
            'order' => 0,
            'sort_order' => 0,
            'is_active' => true,
            'show_on_dashboard' => true,
        ]);

        Shortcut::create([
            'workspace_id' => $workspace->id,
            'user_id' => $owner->id,
            'name' => 'Hidden shortcut',
            'url' => 'https://example.com/hidden',
            'category' => 'Website',
            'scope' => 'workspace',
            'order' => 1,
            'sort_order' => 1,
            'is_active' => true,
            'show_on_dashboard' => false,
        ]);

        Shortcut::create([
            'workspace_id' => $workspace->id,
            'user_id' => $owner->id,
            'name' => 'Inactive shortcut',
            'url' => 'https://example.com/inactive',
            'category' => 'Website',
            'scope' => 'workspace',
            'order' => 2,
            'sort_order' => 2,
            'is_active' => false,
            'show_on_dashboard' => true,
        ]);

        return compact('owner', 'member', 'moderator', 'workspace', 'project', 'board', 'todo', 'done', 'task', 'comment');
    }

    public function test_dashboard_only_shows_active_dashboard_shortcuts(): void
    {
        $data = $this->setupWorkspace();

        $this->actingAs($data['owner'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('quickShortcuts', fn ($shortcuts) => count($shortcuts) === 1 && $shortcuts[0]['name'] === 'Visible shortcut')
            );
    }

    public function test_dashboard_keeps_later_active_categories_visible(): void
    {
        $data = $this->setupWorkspace();

        for ($index = 0; $index < 14; $index++) {
            Shortcut::create([
                'workspace_id' => $data['workspace']->id,
                'user_id' => $data['owner']->id,
                'name' => "Shortcut {$index}",
                'url' => "https://example.com/{$index}",
                'category' => "Category {$index}",
                'scope' => 'workspace',
                'order' => $index + 10,
                'sort_order' => $index + 10,
                'is_active' => true,
                'show_on_dashboard' => true,
            ]);
        }

        Shortcut::create([
            'workspace_id' => $data['workspace']->id,
            'user_id' => $data['owner']->id,
            'name' => 'List Kerja Magang',
            'url' => 'https://example.com/internship',
            'category' => 'Internship',
            'scope' => 'workspace',
            'order' => 100,
            'sort_order' => 100,
            'is_active' => true,
            'show_on_dashboard' => true,
        ]);

        $this->actingAs($data['owner'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('quickShortcuts', fn ($shortcuts) => collect($shortcuts)->contains(fn ($shortcut) => $shortcut['category'] === 'Internship' && $shortcut['name'] === 'List Kerja Magang'))
            );
    }

    public function test_board_column_can_be_renamed_reordered_and_move_tasks_before_delete(): void
    {
        $data = $this->setupWorkspace();

        $newColumn = BoardColumn::create([
            'board_id' => $data['board']->id,
            'name' => 'Review',
            'order' => 2,
            'color' => '#a78bfa',
        ]);

        $this->actingAs($data['owner']);

        $this->patch(route('columns.update', [$data['project']->id, $data['board']->id, $data['todo']->id]), [
            'name' => 'To Do Updated',
            'color' => '#60a5fa',
        ])->assertOk();

        $this->assertDatabaseHas('board_columns', [
            'id' => $data['todo']->id,
            'name' => 'To Do Updated',
        ]);

        $this->post(route('columns.reorder', [$data['project']->id, $data['board']->id]), [
            'ids' => [$newColumn->id, $data['todo']->id, $data['done']->id],
        ])->assertOk();

        $this->assertDatabaseHas('board_columns', [
            'id' => $newColumn->id,
            'order' => 0,
        ]);

        $this->assertDatabaseHas('board_columns', [
            'id' => $data['todo']->id,
            'order' => 1,
        ]);

        $this->patch(route('columns.update', [$data['project']->id, $data['board']->id, $data['todo']->id]), [
            'name' => 'To Do Updated Again',
        ])->assertOk();

        $this->assertDatabaseHas('tasks', [
            'id' => $data['task']->id,
            'board_column_id' => $data['todo']->id,
        ]);

        $this->delete(route('columns.destroy', [$data['project']->id, $data['board']->id, $data['todo']->id]), [
            'move_to_column_id' => $newColumn->id,
        ])->assertRedirect();

        $this->assertSoftDeleted('board_columns', ['id' => $data['todo']->id]);
        $this->assertDatabaseHas('tasks', [
            'id' => $data['task']->id,
            'board_column_id' => $newColumn->id,
        ]);
    }

    public function test_comment_owner_can_update_and_moderator_can_delete(): void
    {
        $data = $this->setupWorkspace();

        Permission::findOrCreate('comment.manage-all');
        $data['moderator']->givePermissionTo('comment.manage-all');

        $this->actingAs($data['owner'])
            ->patch(route('task-comments.update', [$data['task']->id, $data['comment']->id]), [
                'content' => 'Updated comment',
            ])->assertOk();

        $this->assertDatabaseHas('task_comments', [
            'id' => $data['comment']->id,
            'content' => 'Updated comment',
        ]);

        $this->actingAs($data['member'])
            ->patch(route('task-comments.update', [$data['task']->id, $data['comment']->id]), [
                'content' => 'Not allowed',
            ])->assertForbidden();

        $this->actingAs($data['moderator'])
            ->delete(route('task-comments.destroy', [$data['task']->id, $data['comment']->id]), [
                'reason' => 'Moderation',
            ])->assertOk();

        $this->assertSoftDeleted('task_comments', ['id' => $data['comment']->id]);
        $this->assertDatabaseHas('task_comments', [
            'id' => $data['comment']->id,
            'deleted_by' => $data['moderator']->id,
            'deleted_reason' => 'Moderation',
        ]);
    }

    public function test_project_member_can_toggle_comment_reaction(): void
    {
        $data = $this->setupWorkspace();

        $this->actingAs($data['member'])
            ->post(route('task-comment-reactions.toggle', [$data['task']->id, $data['comment']->id]), [
                'emoji' => '👍',
            ])
            ->assertOk()
            ->assertJsonPath('reactions.0.emoji', '👍');

        $this->assertDatabaseHas('task_comment_reactions', [
            'task_comment_id' => $data['comment']->id,
            'user_id' => $data['member']->id,
            'emoji' => '👍',
        ]);

        $this->actingAs($data['member'])
            ->post(route('task-comment-reactions.toggle', [$data['task']->id, $data['comment']->id]), [
                'emoji' => '👍',
            ])
            ->assertOk();

        $this->assertDatabaseMissing('task_comment_reactions', [
            'task_comment_id' => $data['comment']->id,
            'user_id' => $data['member']->id,
            'emoji' => '👍',
        ]);
    }

    public function test_comment_addition_creates_notification_for_related_user(): void
    {
        $data = $this->setupWorkspace();

        $this->actingAs($data['member'])
            ->post(route('task-comments.store', $data['task']->id), [
                'content' => 'Komentar dari member',
            ])
            ->assertCreated();

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $data['owner']->id,
            'notifiable_type' => User::class,
        ]);

        $notification = DatabaseNotification::query()
            ->where('notifiable_id', $data['owner']->id)
            ->latest()
            ->first();

        $this->assertSame('Komentar baru', $notification?->data['title']);
    }
}
