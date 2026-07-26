<?php

namespace App\Http\Controllers;

use App\Models\BusinessUnit;
use App\Models\Pipeline;
use App\Models\PipelineStage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PipelineController extends Controller
{
    public function index(Request $request): Response
    {
        $workspaceId = $this->currentWorkspaceId($request);

        $pipelines = Pipeline::where('workspace_id', $workspaceId)
            ->with(['businessUnit:id,name,color,code', 'stages' => fn ($q) => $q->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();

        $businessUnits = BusinessUnit::where('workspace_id', $workspaceId)
            ->where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'color', 'code']);

        return Inertia::render('CRM/Pipeline', [
            'pipelines' => $pipelines,
            'businessUnits' => $businessUnits,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $workspaceId = $this->currentWorkspaceId($request);

        $validated = $request->validate([
            'business_unit_id' => ['required', $this->workspaceScopedExists('business_units', $workspaceId)],
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ]);

        Pipeline::create([
            'workspace_id' => $workspaceId,
            'sort_order' => (Pipeline::where('workspace_id', $workspaceId)->max('sort_order') ?? -1) + 1,
            ...$validated,
        ]);

        return back()->with('success', 'Pipeline berhasil ditambahkan.');
    }

    public function update(Request $request, Pipeline $pipeline): RedirectResponse
    {
        $workspaceId = $this->currentWorkspaceId($request);
        abort_if($pipeline->workspace_id !== $workspaceId, 403);

        $validated = $request->validate([
            'business_unit_id' => ['required', $this->workspaceScopedExists('business_units', $workspaceId)],
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ]);

        $pipeline->update($validated);

        return back()->with('success', 'Pipeline berhasil diperbarui.');
    }

    public function destroy(Request $request, Pipeline $pipeline): RedirectResponse
    {
        abort_if($pipeline->workspace_id !== $this->currentWorkspaceId($request), 403);
        $pipeline->delete();

        return back()->with('success', 'Pipeline berhasil dihapus.');
    }

    public function storeStage(Request $request, Pipeline $pipeline): RedirectResponse
    {
        abort_if($pipeline->workspace_id !== $this->currentWorkspaceId($request), 403);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'color' => 'nullable|string|max:20',
            'probability' => 'nullable|integer|min:0|max:100',
            'is_won' => 'boolean',
            'is_lost' => 'boolean',
        ]);

        $slug = $this->uniqueStageSlug($pipeline->id, $validated['name']);

        PipelineStage::create([
            'pipeline_id' => $pipeline->id,
            'slug' => $slug,
            'is_active' => true,
            'sort_order' => (PipelineStage::where('pipeline_id', $pipeline->id)->max('sort_order') ?? -1) + 1,
            ...$validated,
        ]);

        return back()->with('success', 'Stage berhasil ditambahkan.');
    }

    public function updateStage(Request $request, Pipeline $pipeline, PipelineStage $stage): RedirectResponse
    {
        abort_if($stage->pipeline_id !== $pipeline->id, 403);
        abort_if($pipeline->workspace_id !== $this->currentWorkspaceId($request), 403);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'color' => 'nullable|string|max:20',
            'probability' => 'nullable|integer|min:0|max:100',
            'is_active' => 'boolean',
            'is_won' => 'boolean',
            'is_lost' => 'boolean',
        ]);

        $stage->update([
            'slug' => $this->uniqueStageSlug($pipeline->id, $validated['name'], $stage->id),
            ...$validated,
        ]);

        return back()->with('success', 'Stage berhasil diperbarui.');
    }

    public function destroyStage(Request $request, Pipeline $pipeline, PipelineStage $stage): RedirectResponse
    {
        abort_if($stage->pipeline_id !== $pipeline->id, 403);
        abort_if($pipeline->workspace_id !== $this->currentWorkspaceId($request), 403);
        $stage->delete();

        return back()->with('success', 'Stage berhasil dihapus.');
    }
    private function uniqueStageSlug(int $pipelineId, string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'stage';
        $slug = $base;
        $counter = 1;

        while (
            PipelineStage::where('pipeline_id', $pipelineId)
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
