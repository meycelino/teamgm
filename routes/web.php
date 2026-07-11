<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Controllers\WorkspaceMemberController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectMemberController;
use App\Http\Controllers\BoardController;
use App\Http\Controllers\BoardColumnController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaskMoveController;
use App\Http\Controllers\TaskCommentController;
use App\Http\Controllers\TaskCommentReactionController;
use App\Http\Controllers\TaskAttachmentController;
use App\Http\Controllers\ChecklistController;
use App\Http\Controllers\ChecklistItemController;
use App\Http\Controllers\ShortcutController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CalendarEventController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuoteController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware(['auth', 'verified'])->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // My Tasks
    Route::get('/my-tasks', [TaskController::class, 'index'])->name('my-tasks');

    // Calendar
    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar');
    Route::post('/calendar/events', [CalendarEventController::class, 'store'])->name('calendar-events.store');
    Route::put('/calendar/events/{event}', [CalendarEventController::class, 'update'])->name('calendar-events.update');
    Route::delete('/calendar/events/{event}', [CalendarEventController::class, 'destroy'])->name('calendar-events.destroy');

    // Global Search
    Route::get('/search', [SearchController::class, 'index'])->name('search');

    // Team
    Route::get('/team', [WorkspaceMemberController::class, 'team'])->name('team');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

    // Workspaces
    Route::post('/workspaces/{workspace}/switch', [WorkspaceController::class, 'switch'])->name('workspaces.switch');
    Route::resource('workspaces', WorkspaceController::class);

    // Workspace Members
    Route::post('/workspaces/{workspace}/members', [WorkspaceMemberController::class, 'store'])->name('workspace-members.store');
    Route::put('/workspaces/{workspace}/members/{member}', [WorkspaceMemberController::class, 'update'])->name('workspace-members.update');
    Route::delete('/workspaces/{workspace}/members/{member}', [WorkspaceMemberController::class, 'destroy'])->name('workspace-members.destroy');

    // Projects
    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/projects/create', [ProjectController::class, 'create'])->name('projects.create');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::get('/projects/{project}/edit', [ProjectController::class, 'edit'])->name('projects.edit');
    Route::put('/projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
    Route::patch('/projects/{project}', [ProjectController::class, 'update']);
    Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');
    Route::post('/projects/{projectId}/restore', [ProjectController::class, 'restore'])->name('projects.restore');
    Route::post('/projects/{project}/archive', [ProjectController::class, 'archive'])->name('projects.archive');

    // Project Members
    Route::post('/projects/{project}/members', [ProjectMemberController::class, 'store'])->name('project-members.store');
    Route::put('/projects/{project}/members/{member}', [ProjectMemberController::class, 'update'])->name('project-members.update');
    Route::delete('/projects/{project}/members/{member}', [ProjectMemberController::class, 'destroy'])->name('project-members.destroy');

    // Boards
    Route::get('/projects/{project}/boards/{board}', [BoardController::class, 'show'])->name('boards.show');
    Route::post('/projects/{project}/boards', [BoardController::class, 'store'])->name('boards.store');
    Route::put('/projects/{project}/boards/{board}', [BoardController::class, 'update'])->name('boards.update');
    Route::delete('/projects/{project}/boards/{board}', [BoardController::class, 'destroy'])->name('boards.destroy');

    // Board Columns (nested under project + board for authorization)
    Route::post('/projects/{project}/boards/{board}/columns', [BoardColumnController::class, 'store'])->name('columns.store');
    Route::put('/projects/{project}/boards/{board}/columns/{column}', [BoardColumnController::class, 'update'])->name('columns.update');
    Route::patch('/projects/{project}/boards/{board}/columns/{column}', [BoardColumnController::class, 'update']);
    Route::delete('/projects/{project}/boards/{board}/columns/{column}', [BoardColumnController::class, 'destroy'])->name('columns.destroy');
    Route::post('/projects/{project}/boards/{board}/columns/reorder', [BoardColumnController::class, 'reorder'])->name('columns.reorder');

    // Tasks
    Route::get('/tasks/create', [TaskController::class, 'create'])->name('tasks.create');
    Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::get('/tasks/{task}', [TaskController::class, 'show'])->name('tasks.show');
    Route::get('/tasks/{task}/edit', [TaskController::class, 'edit'])->name('tasks.edit');
    Route::put('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::patch('/tasks/{task}', [TaskController::class, 'update']);
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');
    Route::post('/tasks/{task}/move', TaskMoveController::class)->name('tasks.move');

    // Task Comments
    Route::post('/tasks/{task}/comments', [TaskCommentController::class, 'store'])->name('task-comments.store');
    Route::put('/tasks/{task}/comments/{comment}', [TaskCommentController::class, 'update'])->name('task-comments.update');
    Route::patch('/tasks/{task}/comments/{comment}', [TaskCommentController::class, 'update']);
    Route::delete('/tasks/{task}/comments/{comment}', [TaskCommentController::class, 'destroy'])->name('task-comments.destroy');
    Route::post('/tasks/{task}/comments/{comment}/reactions/toggle', [TaskCommentReactionController::class, 'toggle'])->name('task-comment-reactions.toggle');

    // Task Attachments
    Route::get('/tasks/{task}/attachments/{attachment}', [TaskAttachmentController::class, 'show'])->name('task-attachments.show');
    Route::post('/tasks/{task}/attachments', [TaskAttachmentController::class, 'store'])->name('task-attachments.store');
    Route::post('/tasks/{task}/attachments/reorder', [TaskAttachmentController::class, 'reorder'])->name('task-attachments.reorder');
    Route::delete('/tasks/{task}/attachments/{attachment}', [TaskAttachmentController::class, 'destroy'])->name('task-attachments.destroy');

    // Checklists
    Route::post('/tasks/{task}/checklists', [ChecklistController::class, 'store'])->name('checklists.store');
    Route::put('/tasks/{task}/checklists/{checklist}', [ChecklistController::class, 'update'])->name('checklists.update');
    Route::delete('/tasks/{task}/checklists/{checklist}', [ChecklistController::class, 'destroy'])->name('checklists.destroy');

    // Checklist Items
    Route::post('/tasks/{task}/checklists/{checklist}/items', [ChecklistItemController::class, 'store'])->name('checklist-items.store');
    Route::put('/tasks/{task}/checklists/{checklist}/items/{item}', [ChecklistItemController::class, 'update'])->name('checklist-items.update');
    Route::delete('/tasks/{task}/checklists/{checklist}/items/{item}', [ChecklistItemController::class, 'destroy'])->name('checklist-items.destroy');

    // Shortcuts
    Route::get('/shortcuts', [ShortcutController::class, 'index'])->name('shortcuts.index');
    Route::get('/shortcuts/create', [ShortcutController::class, 'create'])->name('shortcuts.create');
    Route::post('/shortcuts', [ShortcutController::class, 'store'])->name('shortcuts.store');
    Route::get('/shortcuts/{shortcut}/edit', [ShortcutController::class, 'edit'])->name('shortcuts.edit');
    Route::put('/shortcuts/{shortcut}', [ShortcutController::class, 'update'])->name('shortcuts.update');
    Route::patch('/shortcuts/{shortcut}', [ShortcutController::class, 'update']);
    Route::delete('/shortcuts/{shortcut}', [ShortcutController::class, 'destroy'])->name('shortcuts.destroy');
    Route::post('/shortcuts/reorder', [ShortcutController::class, 'reorder'])->name('shortcuts.reorder');
    Route::patch('/shortcuts/{shortcut}/toggle-dashboard', [ShortcutController::class, 'toggleDashboard'])->name('shortcuts.toggle-dashboard');
    Route::post('/shortcuts/{shortcut}/toggle-favorite', [ShortcutController::class, 'toggleFavorite'])->name('shortcuts.toggle-favorite');

    // Quotes
    Route::get('/quotes', [QuoteController::class, 'index'])->name('quotes.index');
    Route::post('/quotes', [QuoteController::class, 'store'])->name('quotes.store');
    Route::put('/quotes/{quote}', [QuoteController::class, 'update'])->name('quotes.update');
    Route::delete('/quotes/{quote}', [QuoteController::class, 'destroy'])->name('quotes.destroy');

    // Documents
    Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index');
    Route::get('/documents/create', [DocumentController::class, 'create'])->name('documents.create');
    Route::post('/documents', [DocumentController::class, 'store'])->name('documents.store');
    Route::get('/documents/{document}', [DocumentController::class, 'show'])->name('documents.show');
    Route::get('/documents/{document}/edit', [DocumentController::class, 'edit'])->name('documents.edit');
    Route::put('/documents/{document}', [DocumentController::class, 'update'])->name('documents.update');
    Route::patch('/documents/{document}', [DocumentController::class, 'update']);
    Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/mark-read', [NotificationController::class, 'markRead'])->name('notifications.mark-read');
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead'])->name('notifications.mark-all-read');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
