<?php

namespace App\Http\Controllers;

use App\Models\Board;
use App\Models\Project;
use Spatie\Activitylog\Models\Activity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BoardController extends Controller
{
    public function show(Project $project, Board $board): Response
    {
        $this->authorize('view', $project);
        abort_unless($board->project_id === $project->id, 404);

        $board->load([
            'columns' => fn ($q) => $q->orderBy('order'),
            'columns.tasks' => fn ($q) => $q->whereNull('parent_task_id')->orderBy('order'),
            'columns.tasks.assignee:id,name,avatar',
            'columns.tasks.labels',
        ]);

        $members = $project->members()->select('users.id', 'users.name', 'users.avatar')->get();

        $activities = Activity::query()
            ->where(function ($q) use ($project) {
                $q->where(fn ($sq) => $sq
                    ->where('subject_type', Board::class)
                    ->whereIn('subject_id', $project->boards()->pluck('id')))
                  ->orWhere('properties->project_id', $project->id);
            })
            ->with('causer:id,name,avatar')
            ->latest()
            ->limit(20)
            ->get();

        return Inertia::render('Project/Board', [
            'project' => $project->load('boards'),
            'board'   => $board,
            'members' => $members,
            'activities' => $activities,
        ]);
    }

    public function store(Request $request, Project $project): RedirectResponse
    {
        $this->authorize('update', $project);

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
        ]);

        $order = Board::where('project_id', $project->id)->max('order') + 1;

        Board::create([
            'project_id' => $project->id,
            'name'       => $validated['name'],
            'description'=> $validated['description'] ?? null,
            'order'      => $order,
        ]);

        return back()->with('success', 'Board ditambahkan.');
    }

    public function update(Request $request, Project $project, Board $board): RedirectResponse
    {
        $this->authorize('update', $project);
        abort_unless($board->project_id === $project->id, 404);

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
        ]);

        $board->update($validated);

        return back()->with('success', 'Board diperbarui.');
    }

    public function destroy(Project $project, Board $board): RedirectResponse
    {
        $this->authorize('update', $project);
        abort_unless($board->project_id === $project->id, 404);

        if ($board->is_default) {
            return back()->with('error', 'Board default tidak dapat dihapus.');
        }

        $board->delete();

        return back()->with('success', 'Board dihapus.');
    }
}
