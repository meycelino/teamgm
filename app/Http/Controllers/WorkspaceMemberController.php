<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WorkspaceMemberController extends Controller
{
    public function team(Request $request): Response
    {
        $user = $request->user();
        $workspaceId = $user->current_workspace_id ?? $user->workspaces()->first()?->id;
        $workspace = $workspaceId ? Workspace::find($workspaceId) : null;

        $members = $workspaceId
            ? $workspace?->members()
                ->select('users.id', 'users.name', 'users.email', 'users.avatar')
                ->withPivot('role', 'joined_at')
                ->get()
                ->map(fn ($u) => array_merge($u->toArray(), [
                    'avatar_url' => $u->avatar_url,
                    'system_roles' => $u->getRoleNames()->values(),
                    'is_super_admin' => $u->hasRole('super-admin'),
                ]))
            : collect();

        $memberRole = $workspace?->workspaceMembers()->where('user_id', $user->id)->value('role');

        return Inertia::render('Team/Index', [
            'members' => $members,
            'workspace' => $workspace,
            'canManage' => in_array($memberRole, ['owner', 'admin']),
            'canManageSystemRoles' => $user->hasRole('super-admin'),
            'currentUserWorkspaceRole' => $memberRole,
        ]);
    }

    public function store(Request $request, Workspace $workspace): RedirectResponse
    {
        $this->authorize('manageMembers', $workspace);

        $validated = $request->validate([
            'email' => 'required|email|exists:users,email',
            'role'  => 'in:admin,member,viewer',
        ]);

        $user = User::where('email', $validated['email'])->firstOrFail();

        if ($workspace->workspaceMembers()->where('user_id', $user->id)->exists()) {
            return back()->with('error', 'User sudah menjadi anggota workspace ini.');
        }

        WorkspaceMember::create([
            'workspace_id' => $workspace->id,
            'user_id'      => $user->id,
            'role'         => $validated['role'] ?? 'member',
            'joined_at'    => now(),
        ]);

        return back()->with('success', "{$user->name} berhasil ditambahkan.");
    }

    public function update(Request $request, Workspace $workspace, User $member): RedirectResponse
    {
        $this->authorize('manageMembers', $workspace);

        $validated = $request->validate(['role' => 'required|in:admin,member,viewer']);

        $workspace->workspaceMembers()
            ->where('user_id', $member->id)
            ->update(['role' => $validated['role']]);

        return back()->with('success', 'Role diperbarui.');
    }

    public function destroy(Workspace $workspace, User $member): RedirectResponse
    {
        $this->authorize('manageMembers', $workspace);

        $workspaceMember = $workspace->workspaceMembers()->where('user_id', $member->id)->first();

        if (!$workspaceMember || $workspaceMember->role === 'owner') {
            return back()->with('error', 'Tidak dapat menghapus owner workspace.');
        }

        $workspaceMember->delete();

        return back()->with('success', 'Member dihapus dari workspace.');
    }
}
