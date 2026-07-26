<?php

namespace App\Http\Controllers;

use App\Models\BusinessUnit;
use App\Models\WorkspaceMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Str;

class BusinessUnitController extends Controller
{
    public function index(Request $request): Response
    {
        $workspaceId = $this->currentWorkspaceId($request);

        $units = BusinessUnit::where('workspace_id', $workspaceId)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return Inertia::render('BusinessUnit/Index', [
            'units' => $units,
            'workspaceId' => $workspaceId,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $workspaceId = $this->currentWorkspaceId($request);
        $this->authorizeManage($request, $workspaceId);

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'code' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('business_units', 'code')
                    ->where(fn ($query) => $query->where('workspace_id', $workspaceId)),
            ],
            'description' => 'nullable|string|max:255',
            'color' => 'nullable|string|max:20',
            'is_active' => 'boolean',
        ]);

        $validated['code'] = filled($validated['code'] ?? null) ? $validated['code'] : null;

        $slug = $this->uniqueSlug($workspaceId, $validated['name']);

        BusinessUnit::create([
            'workspace_id' => $workspaceId,
            'name' => $validated['name'],
            'slug' => $slug,
            'code' => $validated['code'] ?? null,
            'description' => $validated['description'] ?? null,
            'color' => $validated['color'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
            'sort_order' => (BusinessUnit::where('workspace_id', $workspaceId)->max('sort_order') ?? -1) + 1,
        ]);

        return back()->with('success', 'Business unit ditambahkan.');
    }

    public function update(Request $request, BusinessUnit $businessUnit): RedirectResponse
    {
        $this->authorizeManage($request, $businessUnit->workspace_id);

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'code' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('business_units', 'code')
                    ->where(fn ($query) => $query->where('workspace_id', $businessUnit->workspace_id))
                    ->ignore($businessUnit->id),
            ],
            'description' => 'nullable|string|max:255',
            'color' => 'nullable|string|max:20',
            'is_active' => 'boolean',
        ]);

        $validated['code'] = filled($validated['code'] ?? null) ? $validated['code'] : null;

        $businessUnit->update([
            'name' => $validated['name'],
            'slug' => $this->uniqueSlug($businessUnit->workspace_id, $validated['name'], $businessUnit->id),
            'code' => $validated['code'] ?? null,
            'description' => $validated['description'] ?? null,
            'color' => $validated['color'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return back()->with('success', 'Business unit diperbarui.');
    }

    public function destroy(Request $request, BusinessUnit $businessUnit): RedirectResponse
    {
        $this->authorizeManage($request, $businessUnit->workspace_id);

        $businessUnit->delete();

        return back()->with('success', 'Business unit dihapus.');
    }

    private function authorizeManage(Request $request, ?int $workspaceId): void
    {
        abort_unless($workspaceId, 404);

        $member = WorkspaceMember::where('workspace_id', $workspaceId)
            ->where('user_id', $request->user()->id)
            ->first();

        abort_unless(
            $request->user()->hasRole('super-admin')
            || in_array($member?->role, ['owner', 'admin']),
            403
        );
    }

    private function uniqueSlug(int $workspaceId, string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'business-unit';
        $slug = $base;
        $counter = 1;

        while (
            BusinessUnit::withTrashed()
                ->where('workspace_id', $workspaceId)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
