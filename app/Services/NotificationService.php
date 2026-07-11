<?php

namespace App\Services;

use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use App\Notifications\SystemActivityNotification;
use Illuminate\Support\Collection;

class NotificationService
{
    public function notifyTaskCreated(Task $task, User $actor): void
    {
        $this->notifyUsers(
            $this->taskAudience($task, $actor)->except([$task->assigned_to]),
            new SystemActivityNotification(
                'Task baru',
                "{$actor->name} membuat task \"{$task->title}\" di project {$task->project?->name}.",
                route('tasks.show', $task),
                ['task_id' => $task->id, 'project_id' => $task->project_id, 'actor_id' => $actor->id]
            )
        );

        if ($task->assigned_to && $task->assigned_to !== $actor->id) {
            $assignee = User::find($task->assigned_to);

            if ($assignee) {
                $assignee->notify(new SystemActivityNotification(
                    'Task ditugaskan',
                    "{$actor->name} menugaskan Anda ke task \"{$task->title}\".",
                    route('tasks.show', $task),
                    ['task_id' => $task->id, 'project_id' => $task->project_id, 'actor_id' => $actor->id]
                ));
            }
        }
    }

    public function notifyTaskUpdated(Task $task, User $actor, ?int $previousAssigneeId, ?string $previousStatus): void
    {
        if ($task->assigned_to && $task->assigned_to !== $previousAssigneeId && $task->assigned_to !== $actor->id) {
            $assignee = User::find($task->assigned_to);

            if ($assignee) {
                $assignee->notify(new SystemActivityNotification(
                    'Task ditugaskan',
                    "{$actor->name} menugaskan Anda ke task \"{$task->title}\".",
                    route('tasks.show', $task),
                    ['task_id' => $task->id, 'project_id' => $task->project_id, 'actor_id' => $actor->id]
                ));
            }
        }

        if ($previousStatus !== $task->status) {
            $this->notifyUsers(
                $this->taskAudience($task, $actor),
                new SystemActivityNotification(
                    'Status task berubah',
                    "{$actor->name} mengubah status task \"{$task->title}\" menjadi {$task->status}.",
                    route('tasks.show', $task),
                    ['task_id' => $task->id, 'project_id' => $task->project_id, 'actor_id' => $actor->id]
                )
            );
        }
    }

    public function notifyTaskCommentAdded(TaskComment $comment, User $actor): void
    {
        $task = $comment->task;

        if (!$task) {
            return;
        }

        $commenterIds = $task->comments()
            ->where('user_id', '!=', $actor->id)
            ->pluck('user_id');

        $recipientIds = collect([
            $task->assigned_to,
            $task->reporter_id,
        ])->merge($commenterIds)->filter()->unique()->reject(fn ($id) => $id === $actor->id);

        $users = User::query()->whereIn('id', $recipientIds)->get();

        $this->notifyUsers(
            $users,
            new SystemActivityNotification(
                'Komentar baru',
                "{$actor->name} menambahkan komentar pada task \"{$task->title}\".",
                route('tasks.show', $task),
                ['task_id' => $task->id, 'comment_id' => $comment->id, 'project_id' => $task->project_id, 'actor_id' => $actor->id]
            )
        );
    }

    private function taskAudience(Task $task, User $actor): Collection
    {
        return User::query()
            ->whereIn('id', array_filter([
                $task->assigned_to,
                $task->reporter_id,
            ]))
            ->where('id', '!=', $actor->id)
            ->get()
            ->keyBy('id');
    }

    private function notifyUsers(iterable $users, SystemActivityNotification $notification): void
    {
        foreach ($users as $user) {
            $user->notify(clone $notification);
        }
    }
}
