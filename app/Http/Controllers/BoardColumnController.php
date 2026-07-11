<?php

namespace App\Http\Controllers;

use App\Models\Board;
use App\Models\BoardColumn;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BoardColumnController extends Controller
{
    public function store(Request $request, Project $project, Board $board): RedirectResponse
    {
        $this->authorize('update', $project);

        $validated = $request->validate([
            'name'  => 'required|string|max:100',
            'color' => 'nullable|string|max:7',
        ]);

        $order = BoardColumn::where('board_id', $board->id)->max('order') + 1;

        BoardColumn::create([
            'board_id' => $board->id,
            'name'     => $validated['name'],
            'color'    => $validated['color'] ?? '#94a3b8',
            'order'    => $order,
        ]);

        return back()->with('success', 'Kolom ditambahkan.');
    }

    public function update(Request $request, Project $project, Board $board, BoardColumn $column): JsonResponse
    {
        $this->authorize('update', $project);

        $column->update($request->validate([
            'name'  => 'sometimes|required|string|max:100',
            'color' => 'nullable|string|max:7',
            'auto_complete' => 'boolean',
        ]));

        return response()->json($column);
    }

    public function destroy(Project $project, Board $board, BoardColumn $column): RedirectResponse
    {
        $this->authorize('update', $project);

        if ($column->tasks()->exists()) {
            return back()->with('error', 'Kolom masih memiliki task. Pindahkan task terlebih dahulu.');
        }

        $column->delete();

        return back()->with('success', 'Kolom dihapus.');
    }

    public function reorder(Request $request, Project $project, Board $board): JsonResponse
    {
        $this->authorize('update', $project);

        $request->validate(['ids' => 'required|array', 'ids.*' => 'exists:board_columns,id']);

        foreach ($request->ids as $index => $id) {
            BoardColumn::where('id', $id)->where('board_id', $board->id)->update(['order' => $index]);
        }

        return response()->json(['ok' => true]);
    }
}
