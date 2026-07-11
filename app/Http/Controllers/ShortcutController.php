<?php

namespace App\Http\Controllers;

use App\Models\Shortcut;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ShortcutController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $workspaceId = $user->current_workspace_id ?? $user->workspaces()->first()?->id;
        $scope = $request->get('scope', 'personal');

        $shortcuts = Shortcut::where(function ($q) use ($user, $workspaceId, $scope) {
            if ($scope === 'personal') {
                $q->where('scope', 'personal')->where('user_id', $user->id);
            } else {
                $q->where('scope', 'workspace')->where('workspace_id', $workspaceId);
            }
        })
        ->orderBy('order')
        ->get();

        return Inertia::render('Shortcut/Index', [
            'shortcuts' => $shortcuts,
            'scope'     => $scope,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Shortcut/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $workspaceId = $user->current_workspace_id ?? $user->workspaces()->first()?->id;

        $validated = $request->validate([
            'name'        => 'required|string|max:100',
            'url'         => 'required|url|max:2048',
            'description' => 'nullable|string|max:255',
            'icon'        => 'nullable|string|max:10',
            'color'       => 'nullable|string|max:7',
            'scope'       => 'in:personal,workspace',
            'is_favorite' => 'boolean',
        ]);

        $maxOrder = Shortcut::where('user_id', $user->id)->max('order') ?? -1;

        Shortcut::create(array_merge($validated, [
            'user_id'      => $user->id,
            'workspace_id' => $workspaceId,
            'order'        => $maxOrder + 1,
        ]));

        return redirect()->route('shortcuts.index')->with('success', 'Shortcut berhasil ditambahkan.');
    }

    public function edit(Shortcut $shortcut): Response
    {
        $this->authorize('update', $shortcut);

        return Inertia::render('Shortcut/Create', [
            'editShortcut' => $shortcut,
        ]);
    }

    public function update(Request $request, Shortcut $shortcut): RedirectResponse
    {
        $this->authorize('update', $shortcut);

        $shortcut->update($request->validate([
            'name'        => 'required|string|max:100',
            'url'         => 'required|url|max:2048',
            'description' => 'nullable|string|max:255',
            'icon'        => 'nullable|string|max:10',
            'color'       => 'nullable|string|max:7',
            'scope'       => 'in:personal,workspace',
            'is_favorite' => 'boolean',
        ]));

        return redirect()->route('shortcuts.index')->with('success', 'Shortcut diperbarui.');
    }

    public function destroy(Shortcut $shortcut): RedirectResponse
    {
        $this->authorize('delete', $shortcut);

        $shortcut->delete();

        return back()->with('success', 'Shortcut dihapus.');
    }

    public function reorder(Request $request): JsonResponse
    {
        $request->validate(['ids' => 'required|array', 'ids.*' => 'exists:shortcuts,id']);

        foreach ($request->ids as $index => $id) {
            Shortcut::where('id', $id)->where('user_id', $request->user()->id)->update(['order' => $index]);
        }

        return response()->json(['ok' => true]);
    }

    public function toggleFavorite(Request $request, Shortcut $shortcut): JsonResponse
    {
        $this->authorize('update', $shortcut);

        $shortcut->update(['is_favorite' => !$shortcut->is_favorite]);

        return response()->json(['is_favorite' => $shortcut->is_favorite]);
    }
}
