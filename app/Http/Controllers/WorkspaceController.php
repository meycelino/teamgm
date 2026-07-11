<?php

namespace App\Http\Controllers;

use App\Models\Workspace;
use App\Models\WorkspaceMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class WorkspaceController extends Controller
{
    public function index(Request $request): Response
    {
        $workspaces = $request->user()->workspaces()
            ->withPivot('role')
            ->withCount('projects', 'members')
            ->get();

        return Inertia::render('Workspace/Index', [
            'workspaces' => $workspaces,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Workspace/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
        ]);

        $workspace = Workspace::create([
            'owner_id'    => $request->user()->id,
            'name'        => $validated['name'],
            'slug'        => Str::slug($validated['name']) . '-' . Str::random(4),
            'description' => $validated['description'] ?? null,
        ]);

        WorkspaceMember::create([
            'workspace_id' => $workspace->id,
            'user_id'      => $request->user()->id,
            'role'         => 'owner',
            'joined_at'    => now(),
        ]);

        $request->user()->update(['current_workspace_id' => $workspace->id]);

        return redirect()->route('dashboard')->with('success', 'Workspace berhasil dibuat.');
    }

    public function show(Request $request, Workspace $workspace): Response
    {
        $this->authorize('view', $workspace);

        $members = $workspace->members()
            ->select('users.id', 'users.name', 'users.avatar', 'users.email')
            ->withPivot('role')
            ->get()
            ->map(fn ($u) => array_merge($u->toArray(), ['avatar_url' => $u->avatar_url]));

        $userMember = $workspace->workspaceMembers()->where('user_id', $request->user()->id)->first();
        $canManage = in_array($userMember?->role, ['owner', 'admin']);

        return Inertia::render('Workspace/Show', [
            'workspace' => $workspace,
            'members'   => $members,
            'canManage' => $canManage,
            'canDelete' => $workspace->owner_id === $request->user()->id,
        ]);
    }

    public function edit(Workspace $workspace): Response
    {
        $this->authorize('update', $workspace);

        return Inertia::render('Workspace/Settings', [
            'workspace' => $workspace,
        ]);
    }

    public function update(Request $request, Workspace $workspace): RedirectResponse
    {
        $this->authorize('update', $workspace);

        $validated = $request->validate([
            'name'        => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
        ]);

        $workspace->update($validated);

        return back()->with('success', 'Workspace diperbarui.');
    }

    public function switch(Request $request, Workspace $workspace): RedirectResponse
    {
        $this->authorize('view', $workspace);

        $request->user()->update(['current_workspace_id' => $workspace->id]);

        return back()->with('success', "Beralih ke workspace {$workspace->name}.");
    }

    public function destroy(Workspace $workspace): RedirectResponse
    {
        $this->authorize('delete', $workspace);

        $workspace->delete();

        return redirect()->route('workspaces.index')->with('success', 'Workspace dihapus.');
    }
}
