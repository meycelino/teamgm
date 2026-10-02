<?php

namespace App\Http\Controllers;

use App\Models\Board;
use App\Models\BoardColumn;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BoardColumnController extends Controller
{
    public function store(Request $request, Project $project, Board $board): RedirectResponse
    {
        $this->authorize('update', $project);
        $this->ensureBelongsToProject($project, $board);

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'color' => 'nullable|string|max:7',
            'wip_limit' => 'nullable|integer|min:1|max:99',
            'is_active' => 'boolean',
            'is_completed' => 'boolean',
            'auto_complete' => 'boolean',
        ]);

        $order = BoardColumn::where('board_id', $board->id)->max('order') + 1;

        BoardColumn::create([
            'board_id' => $board->id,
            'name' => $validated['name'],
            'color' => $validated['color'] ?? '#94a3b8',
            'wip_limit' => $validated['wip_limit'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
            'is_completed' => $validated['is_completed'] ?? ($validated['auto_complete'] ?? false),
            'auto_complete' => $validated['auto_complete'] ?? false,
            'order' => $order,
        ]);

        return back()->with('success', 'Kolom ditambahkan.');
    }

    public function update(Request $request, Project $project, Board $board, BoardColumn $column): JsonResponse
    {
        $this->authorize('update', $project);
        $this->ensureBelongsToProject($project, $board, $column);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'color' => 'nullable|string|max:7',
            'wip_limit' => 'nullable|integer|min:1|max:99',
            'is_active' => 'boolean',
            'is_completed' => 'boolean',
            'auto_complete' => 'boolean',
        ]);

        if (array_key_exists('is_completed', $validated) && !array_key_exists('auto_complete', $validated)) {
            $validated['auto_complete'] = $validated['is_completed'];
        }

        $column->update($validated);

        return response()->json($column->fresh());
    }

    public function destroy(Request $request, Project $project, Board $board, BoardColumn $column): RedirectResponse
    {
        $this->authorize('update', $project);
        $this->ensureBelongsToProject($project, $board, $column);

        $validated = $request->validate([
            'move_to_column_id' => ['nullable', Rule::exists('board_columns', 'id')->where(fn ($query) => $query->where('board_id', $board->id))],
        ]);

        if ($column->tasks()->exists() && empty($validated['move_to_column_id'])) {
            return back()->with('error', 'Kolom masih memiliki task. Pindahkan task terlebih dahulu.');
        }

        if (!empty($validated['move_to_column_id'])) {
            $targetColumn = BoardColumn::where('board_id', $board->id)->findOrFail($validated['move_to_column_id']);

            $column->tasks()->update([
                'board_column_id' => $targetColumn->id,
            ]);
        }

        $column->delete();

        return back()->with('success', 'Kolom dihapus.');
    }

    public function reorder(Request $request, Project $project, Board $board): JsonResponse
    {
        $this->authorize('update', $project);
        $this->ensureBelongsToProject($project, $board);

        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => ['integer', Rule::exists('board_columns', 'id')->where(fn ($query) => $query->where('board_id', $board->id))],
        ]);

        foreach ($validated['ids'] as $index => $id) {
            BoardColumn::whereKey($id)->update(['order' => $index]);
        }

        return response()->json(['ok' => true]);
    }

    private function ensureBelongsToProject(Project $project, Board $board, ?BoardColumn $column = null): void
    {
        abort_unless($board->project_id === $project->id, 404);
        abort_if($column && $column->board_id !== $board->id, 404);
    }
}
