<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $workspace = $this->currentWorkspace($request);
        $this->authorize('manageMembers', $workspace);

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => 'required|in:admin,member,viewer',
            'system_role' => 'nullable|in:super-admin,user',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'current_workspace_id' => $workspace->id,
        ]);

        WorkspaceMember::create([
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'role' => $validated['role'],
            'invited_by' => $request->user()->id,
            'joined_at' => now(),
        ]);

        $this->syncSystemRole($request, $user, $validated['system_role'] ?? 'user');

        return back()->with('success', 'Pengguna berhasil dibuat.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $workspace = $this->currentWorkspace($request);
        $this->authorize('manageMembers', $workspace);

        $member = $workspace->workspaceMembers()->where('user_id', $user->id)->firstOrFail();

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => 'nullable|string|min:8',
            'role' => [
                'required',
                Rule::when($member->role === 'owner', ['in:owner'], ['in:admin,member,viewer']),
            ],
            'system_role' => 'nullable|in:super-admin,user',
        ]);

        $user->update(array_filter([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'] ?? null,
        ], fn ($value) => $value !== null));

        if ($member->role !== 'owner') {
            $member->update(['role' => $validated['role']]);
        }

        $this->syncSystemRole($request, $user, $validated['system_role'] ?? ($user->hasRole('super-admin') ? 'super-admin' : 'user'));

        return back()->with('success', 'Pengguna diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $workspace = $this->currentWorkspace($request);
        $this->authorize('manageMembers', $workspace);

        $member = $workspace->workspaceMembers()->where('user_id', $user->id)->first();

        if (!$member || $member->role === 'owner') {
            return back()->with('error', 'Owner workspace tidak dapat dihapus.');
        }

        $member->delete();

        if ($user->current_workspace_id === $workspace->id) {
            $nextWorkspaceId = $user->workspaces()->where('workspaces.id', '!=', $workspace->id)->value('workspaces.id');
            $user->update(['current_workspace_id' => $nextWorkspaceId]);
        }

        return back()->with('success', 'Pengguna dihapus dari workspace.');
    }

    private function currentWorkspace(Request $request): Workspace
    {
        $workspaceId = $request->user()->current_workspace_id ?? $request->user()->workspaces()->first()?->id;

        return Workspace::findOrFail($workspaceId);
    }

    private function syncSystemRole(Request $request, User $user, string $systemRole): void
    {
        if (!$request->user()->hasRole('super-admin')) {
            return;
        }

        if ($systemRole === 'super-admin') {
            $role = Role::findOrCreate('super-admin');
            if (!$user->hasRole($role)) {
                $user->assignRole($role);
            }

            return;
        }

        if ($user->hasRole('super-admin')) {
            $user->removeRole('super-admin');
        }
    }
}
