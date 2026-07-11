<?php

namespace App\Http\Controllers;

use App\Models\CalendarEvent;
use App\Models\Project;
use App\Models\WorkspaceMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CalendarEventController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $workspaceId = $user->current_workspace_id ?? $user->workspaces()->first()?->id;

        abort_unless($this->isWorkspaceMember($user->id, $workspaceId), 403);

        $validated = $this->validateEvent($request, $workspaceId);

        CalendarEvent::create(array_merge($validated, [
            'workspace_id' => $workspaceId,
            'user_id' => $user->id,
        ]));

        return back()->with('success', 'Agenda berhasil ditambahkan.');
    }

    public function update(Request $request, CalendarEvent $event): RedirectResponse
    {
        $this->authorizeEvent($request, $event);

        $event->update($this->validateEvent($request, $event->workspace_id));

        return back()->with('success', 'Agenda diperbarui.');
    }

    public function destroy(Request $request, CalendarEvent $event): RedirectResponse
    {
        $this->authorizeEvent($request, $event);

        $event->delete();

        return back()->with('success', 'Agenda dihapus.');
    }

    private function validateEvent(Request $request, ?int $workspaceId): array
    {
        $validated = $request->validate([
            'title' => 'required|string|max:150',
            'description' => 'nullable|string|max:2000',
            'location' => 'nullable|string|max:150',
            'type' => 'required|in:meeting,agenda,visit,deadline,other',
            'start_at' => 'required|date',
            'end_at' => 'nullable|date|after_or_equal:start_at',
            'is_all_day' => 'boolean',
            'color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'project_id' => 'nullable|exists:projects,id',
        ]);

        if (!empty($validated['project_id'])) {
            $project = Project::where('workspace_id', $workspaceId)->findOrFail($validated['project_id']);
            $this->authorize('view', $project);
        }

        $validated['color'] = $validated['color'] ?? '#6366f1';
        $validated['is_all_day'] = $validated['is_all_day'] ?? false;

        return $validated;
    }

    private function authorizeEvent(Request $request, CalendarEvent $event): void
    {
        $user = $request->user();

        abort_unless($this->isWorkspaceMember($user->id, $event->workspace_id), 403);

        $canManage = $event->user_id === $user->id
            || WorkspaceMember::where('workspace_id', $event->workspace_id)
                ->where('user_id', $user->id)
                ->whereIn('role', ['owner', 'admin'])
                ->exists();

        abort_unless($canManage, 403);
    }

    private function isWorkspaceMember(int $userId, ?int $workspaceId): bool
    {
        return $workspaceId
            && WorkspaceMember::where('workspace_id', $workspaceId)
                ->where('user_id', $userId)
                ->exists();
    }
}
