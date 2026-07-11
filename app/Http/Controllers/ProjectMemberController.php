<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProjectMemberController extends Controller
{
    public function store(Request $request, Project $project): RedirectResponse
    {
        $this->authorize('manageMembers', $project);

        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'role'    => 'in:manager,member,viewer',
        ]);

        if ($project->members()->where('users.id', $validated['user_id'])->exists()) {
            return back()->with('error', 'User sudah menjadi anggota project ini.');
        }

        ProjectMember::create([
            'project_id' => $project->id,
            'user_id'    => $validated['user_id'],
            'role'       => $validated['role'] ?? 'member',
            'added_by'   => $request->user()->id,
        ]);

        return back()->with('success', 'Member ditambahkan.');
    }

    public function update(Request $request, Project $project, User $member): RedirectResponse
    {
        $this->authorize('manageMembers', $project);

        $project->projectMembers()
            ->where('user_id', $member->id)
            ->update(['role' => $request->validate(['role' => 'required|in:manager,member,viewer'])['role']]);

        return back()->with('success', 'Role diperbarui.');
    }

    public function destroy(Project $project, User $member): RedirectResponse
    {
        $this->authorize('manageMembers', $project);

        $project->projectMembers()->where('user_id', $member->id)->delete();

        return back()->with('success', 'Member dihapus.');
    }
}
