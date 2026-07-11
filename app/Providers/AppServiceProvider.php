<?php

namespace App\Providers;

use App\Models\Board;
use App\Models\BoardColumn;
use App\Models\TaskChecklist;
use App\Models\TaskChecklistItem;
use App\Models\TaskComment;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        Gate::before(function ($user) {
            return $user->hasRole('super-admin') ? true : null;
        });

        Route::bind('board', function ($value, $route) {
            $project = $route->parameter('project');
            $projectId = is_object($project) ? $project->id : $project;

            return Board::query()
                ->whereKey($value)
                ->when($projectId, fn ($query) => $query->where('project_id', $projectId))
                ->firstOrFail();
        });

        Route::bind('column', function ($value, $route) {
            $board = $route->parameter('board');
            $boardId = is_object($board) ? $board->id : $board;

            return BoardColumn::query()
                ->whereKey($value)
                ->when($boardId, fn ($query) => $query->where('board_id', $boardId))
                ->firstOrFail();
        });

        Route::bind('comment', function ($value, $route) {
            $task = $route->parameter('task');
            $taskId = is_object($task) ? $task->id : $task;

            return TaskComment::query()
                ->whereKey($value)
                ->when($taskId, fn ($query) => $query->where('task_id', $taskId))
                ->firstOrFail();
        });

        Route::bind('checklist', function ($value, $route) {
            $task = $route->parameter('task');
            $taskId = is_object($task) ? $task->id : $task;

            return TaskChecklist::query()
                ->whereKey($value)
                ->when($taskId, fn ($query) => $query->where('task_id', $taskId))
                ->firstOrFail();
        });

        Route::bind('item', function ($value, $route) {
            $checklist = $route->parameter('checklist');
            $checklistId = is_object($checklist) ? $checklist->id : $checklist;

            return TaskChecklistItem::query()
                ->whereKey($value)
                ->when($checklistId, fn ($query) => $query->where('checklist_id', $checklistId))
                ->firstOrFail();
        });
    }
}
