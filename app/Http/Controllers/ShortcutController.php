<?php

namespace App\Http\Controllers;

use App\Models\Shortcut;
use App\Models\Project;
use App\Models\WorkspaceMember;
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
        $scope = $request->get('scope', 'workspace');
        $query = $request->get('q');
        $category = $request->get('category');
        $status = $request->get('status', 'all');

        $isWorkspaceAdmin = WorkspaceMember::where('workspace_id', $workspaceId)
            ->where('user_id', $user->id)
            ->whereIn('role', ['owner', 'admin'])
            ->exists();

        $projectIds = Project::query()
            ->where('workspace_id', $workspaceId)
            ->when(!$isWorkspaceAdmin, fn ($q) => $q->where(function ($sq) use ($user) {
                $sq->where('manager_id', $user->id)
                    ->orWhereHas('members', fn ($memberQuery) => $memberQuery->where('users.id', $user->id));
            }))
            ->pluck('id');

        $shortcuts = Shortcut::where(function ($q) use ($user, $workspaceId, $scope) {
            if ($scope === 'personal') {
                $q->where('scope', 'personal')->where('user_id', $user->id);
            } elseif ($scope === 'workspace') {
                $q->where('scope', 'workspace')->where('workspace_id', $workspaceId);
            } else {
                $q->where('scope', 'project');
            }
        })
        ->when($scope === 'project', fn ($q) => $q->whereIn('project_id', $projectIds))
        ->when($query, fn ($q) => $q->where(fn ($sq) => $sq
            ->where('name', 'like', "%{$query}%")
            ->orWhere('description', 'like', "%{$query}%")
            ->orWhere('url', 'like', "%{$query}%")))
        ->when($category, fn ($q) => $q->where('category', $category))
        ->when($status === 'active', fn ($q) => $q->where('is_active', true))
        ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
        ->orderBy('sort_order')
        ->orderBy('order')
        ->orderBy('name')
        ->get();

        $categories = Shortcut::query()
            ->where(function ($q) use ($user, $workspaceId, $projectIds) {
                $q->where(fn ($sq) => $sq->where('scope', 'personal')->where('user_id', $user->id))
                    ->orWhere(fn ($sq) => $sq->where('scope', 'workspace')->where('workspace_id', $workspaceId))
                    ->orWhere(fn ($sq) => $sq->where('scope', 'project')->whereIn('project_id', $projectIds));
            })
            ->whereNotNull('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return Inertia::render('Shortcut/Index', [
            'shortcuts' => $shortcuts,
            'scope'     => $scope,
            'filters'   => [
                'q' => $query,
                'category' => $category,
                'status' => $status,
            ],
            'categories' => $categories,
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Shortcut/Create', [
            'projects' => $this->visibleProjects($request)->get(['id', 'name']),
            'categories' => $this->shortcutCategories(),
            'defaults' => [
                'scope' => $request->get('scope', 'personal'),
                'project_id' => $request->integer('project_id') ?: null,
                'category' => $request->get('category', 'Other'),
                'show_on_dashboard' => true,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $workspaceId = $user->current_workspace_id ?? $user->workspaces()->first()?->id;

        $validated = $request->validate([
            'name'        => 'sometimes|required|string|max:100',
            'url'         => 'sometimes|required|url|max:2048',
            'description' => 'nullable|string|max:255',
            'icon'        => 'nullable|string|max:50',
            'color'       => 'nullable|string|max:7',
            'category'    => 'nullable|string|max:80',
            'type'        => 'nullable|in:card,button',
            'target'      => 'nullable|in:_blank,_self',
            'scope'       => 'nullable|in:personal,workspace,project',
            'project_id'  => 'nullable|exists:projects,id',
            'is_active'   => 'boolean',
            'show_on_dashboard' => 'boolean',
            'is_favorite' => 'boolean',
        ]);

        $scope = $validated['scope'] ?? 'personal';
        $projectId = $scope === 'project' ? $validated['project_id'] ?? null : null;

        if ($scope === 'project') {
            abort_unless($projectId, 422, 'Project wajib dipilih untuk shortcut project.');
            $project = Project::where('workspace_id', $workspaceId)->findOrFail($projectId);
            $this->authorize('view', $project);
        }

        $maxOrder = Shortcut::query()
            ->where('scope', $scope)
            ->when($scope === 'personal', fn ($q) => $q->where('user_id', $user->id))
            ->when($scope === 'workspace', fn ($q) => $q->where('workspace_id', $workspaceId))
            ->when($scope === 'project', fn ($q) => $q->where('project_id', $projectId))
            ->max('sort_order') ?? -1;

        Shortcut::create(array_merge($validated, [
            'user_id'      => $user->id,
            'workspace_id' => $scope === 'personal' ? null : $workspaceId,
            'project_id'   => $projectId,
            'category'     => $validated['category'] ?? 'Other',
            'type'         => $validated['type'] ?? 'card',
            'target'       => $validated['target'] ?? '_blank',
            'scope'        => $scope,
            'is_active'    => $validated['is_active'] ?? true,
            'show_on_dashboard' => $validated['show_on_dashboard'] ?? true,
            'sort_order'   => $maxOrder + 1,
            'order'        => $maxOrder + 1,
        ]));

        return redirect()->route('shortcuts.index')->with('success', 'Shortcut berhasil ditambahkan.');
    }

    public function edit(Shortcut $shortcut): Response
    {
        $this->authorize('update', $shortcut);

        return Inertia::render('Shortcut/Create', [
            'editShortcut' => $shortcut,
            'projects' => $this->visibleProjects(request())->get(['id', 'name']),
            'categories' => $this->shortcutCategories(),
            'defaults' => [
                'scope' => $shortcut->scope,
                'project_id' => $shortcut->project_id,
                'category' => $shortcut->category,
                'show_on_dashboard' => $shortcut->show_on_dashboard,
            ],
        ]);
    }

    public function update(Request $request, Shortcut $shortcut): RedirectResponse
    {
        $this->authorize('update', $shortcut);
        $user = $request->user();
        $workspaceId = $user->current_workspace_id ?? $user->workspaces()->first()?->id;

        $validated = $request->validate([
            'name'        => 'required|string|max:100',
            'url'         => 'required|url|max:2048',
            'description' => 'nullable|string|max:255',
            'icon'        => 'nullable|string|max:50',
            'color'       => 'nullable|string|max:7',
            'category'    => 'nullable|string|max:80',
            'type'        => 'nullable|in:card,button',
            'target'      => 'nullable|in:_blank,_self',
            'scope'       => 'nullable|in:personal,workspace,project',
            'project_id'  => 'nullable|exists:projects,id',
            'is_active'   => 'boolean',
            'show_on_dashboard' => 'boolean',
            'is_favorite' => 'boolean',
        ]);

        $scope = $validated['scope'] ?? $shortcut->scope;
        $projectId = $scope === 'project' ? $validated['project_id'] ?? $shortcut->project_id : null;

        if ($scope === 'project') {
            abort_unless($projectId, 422, 'Project wajib dipilih untuk shortcut project.');
            $project = Project::where('workspace_id', $workspaceId)->findOrFail($projectId);
            $this->authorize('view', $project);
        }

        $validated['scope'] = $scope;
        $validated['workspace_id'] = $scope === 'personal' ? null : $workspaceId;
        $validated['project_id'] = $projectId;
        $validated['show_on_dashboard'] = $validated['show_on_dashboard'] ?? $shortcut->show_on_dashboard;

        $shortcut->update($validated);

        return redirect()->route('shortcuts.index')->with('success', 'Shortcut diperbarui.');
    }

    public function toggleDashboard(Request $request, Shortcut $shortcut): JsonResponse
    {
        $this->authorize('update', $shortcut);

        $shortcut->update([
            'show_on_dashboard' => ! $shortcut->show_on_dashboard,
        ]);

        return response()->json([
            'show_on_dashboard' => $shortcut->show_on_dashboard,
        ]);
    }

    public function destroy(Shortcut $shortcut): RedirectResponse
    {
        $this->authorize('delete', $shortcut);

        $shortcut->delete();

        return back()->with('success', 'Shortcut dihapus.');
    }

    public function reorder(Request $request): JsonResponse
    {
        $validated = $request->validate(['ids' => 'required|array', 'ids.*' => 'exists:shortcuts,id']);

        foreach ($validated['ids'] as $index => $id) {
            $shortcut = Shortcut::findOrFail($id);
            $this->authorize('update', $shortcut);
            $shortcut->update(['sort_order' => $index, 'order' => $index]);
        }

        return response()->json(['ok' => true]);
    }

    public function toggleFavorite(Request $request, Shortcut $shortcut): JsonResponse
    {
        $this->authorize('update', $shortcut);

        $shortcut->update(['is_favorite' => !$shortcut->is_favorite]);

        return response()->json(['is_favorite' => $shortcut->is_favorite]);
    }

    private function visibleProjects(Request $request)
    {
        $user = $request->user();
        $workspaceId = $user->current_workspace_id ?? $user->workspaces()->first()?->id;
        $isWorkspaceAdmin = WorkspaceMember::where('workspace_id', $workspaceId)
            ->where('user_id', $user->id)
            ->whereIn('role', ['owner', 'admin'])
            ->exists();

        return Project::query()
            ->where('workspace_id', $workspaceId)
            ->when(!$isWorkspaceAdmin, fn ($q) => $q->where(function ($sq) use ($user) {
                $sq->where('manager_id', $user->id)
                    ->orWhereHas('members', fn ($memberQuery) => $memberQuery->where('users.id', $user->id));
            }))
            ->orderBy('name');
    }

    private function shortcutCategories(): array
    {
        return [
            'Google Drive',
            'Google Docs',
            'Google Sheets',
            'GitHub',
            'Hosting',
            'Website',
            'Communication',
            'Finance',
            'Administration',
            'Sales & Service',
            'HRD',
            'Content',
            'Internship',
            'Customer',
            'Other',
        ];
    }
}
