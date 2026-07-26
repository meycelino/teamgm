<?php

namespace App\Http\Controllers;

use App\Models\BusinessUnit;
use App\Models\Company;
use App\Models\LeadSource;
use App\Models\Opportunity;
use App\Models\Pipeline;
use App\Models\Prospect;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProspectController extends Controller
{
    public function index(Request $request): Response
    {
        $workspaceId = $this->currentWorkspaceId($request);

        $query = Prospect::where('workspace_id', $workspaceId)
            ->with(['businessUnit:id,name,color,code', 'company:id,name', 'pic:id,name', 'leadSource:id,name']);

        if ($search = $request->get('search')) {
            $query->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('contact_name', 'like', "%{$search}%")
                ->orWhere('city', 'like', "%{$search}%")
            );
        }

        if ($status = $request->get('approach_status')) {
            $query->where('approach_status', $status);
        }

        if ($buId = $request->get('business_unit_id')) {
            $query->where('business_unit_id', $buId);
        }

        if ($picId = $request->get('pic_id')) {
            $query->where('pic_id', $picId);
        }

        $prospects = $query->orderByDesc('created_at')->paginate(25)->withQueryString();

        $businessUnits = BusinessUnit::where('workspace_id', $workspaceId)
            ->where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'color', 'code']);

        $leadSources = LeadSource::where('workspace_id', $workspaceId)
            ->where('is_active', true)->orderBy('sort_order')->get(['id', 'name']);

        $companies = Company::where('workspace_id', $workspaceId)
            ->orderBy('name')->get(['id', 'name']);

        $members = User::whereHas('workspaces', fn ($q) => $q->where('workspaces.id', $workspaceId))
            ->orderBy('name')->get(['id', 'name']);

        $pipelines = Pipeline::where('workspace_id', $workspaceId)
            ->where('is_active', true)
            ->with(['stages' => fn ($query) => $query
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->select(['id', 'pipeline_id', 'name', 'color', 'sort_order'])
            ])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'business_unit_id', 'name']);

        return Inertia::render('CRM/Prospects', [
            'prospects' => $prospects,
            'businessUnits' => $businessUnits,
            'leadSources' => $leadSources,
            'companies' => $companies,
            'members' => $members,
            'pipelines' => $pipelines,
            'filters' => $request->only(['search', 'approach_status', 'business_unit_id', 'pic_id']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $workspaceId = $this->currentWorkspaceId($request);

        $validated = $request->validate([
            'business_unit_id' => ['required', $this->workspaceScopedExists('business_units', $workspaceId)],
            'name' => 'required|string|max:255',
            'company_id' => ['nullable', $this->workspaceScopedExists('companies', $workspaceId)],
            'contact_id' => ['nullable', $this->workspaceScopedExists('contacts', $workspaceId)],
            'lead_source_id' => ['nullable', $this->workspaceScopedExists('lead_sources', $workspaceId)],
            'pic_id' => ['nullable', $this->workspaceMemberExists($workspaceId)],
            'segment' => 'nullable|string|max:100',
            'industry' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'website' => 'nullable|string|max:255',
            'contact_name' => 'nullable|string|max:255',
            'contact_position' => 'nullable|string|max:120',
            'contact_phone' => 'nullable|string|max:40',
            'contact_email' => 'nullable|email|max:255',
            'potential_problem' => 'nullable|string',
            'relevant_service' => 'nullable|string',
            'why_potential' => 'nullable|string',
            'source_name' => 'nullable|string|max:100',
            'approach_status' => 'nullable|string|max:50',
            'next_action' => 'nullable|string',
            'next_follow_up_at' => 'nullable|date',
            'notes' => 'nullable|string',
            'tags' => 'nullable|array',
        ]);

        Prospect::create([
            'workspace_id' => $workspaceId,
            'approach_status' => 'new',
            ...$validated,
        ]);

        return back()->with('success', 'Prospect berhasil ditambahkan.');
    }

    public function update(Request $request, Prospect $prospect): RedirectResponse
    {
        $workspaceId = $this->currentWorkspaceId($request);
        abort_if($prospect->workspace_id !== $workspaceId, 403);

        $validated = $request->validate([
            'business_unit_id' => ['required', $this->workspaceScopedExists('business_units', $workspaceId)],
            'name' => 'required|string|max:255',
            'company_id' => ['nullable', $this->workspaceScopedExists('companies', $workspaceId)],
            'contact_id' => ['nullable', $this->workspaceScopedExists('contacts', $workspaceId)],
            'lead_source_id' => ['nullable', $this->workspaceScopedExists('lead_sources', $workspaceId)],
            'pic_id' => ['nullable', $this->workspaceMemberExists($workspaceId)],
            'segment' => 'nullable|string|max:100',
            'industry' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'website' => 'nullable|string|max:255',
            'contact_name' => 'nullable|string|max:255',
            'contact_position' => 'nullable|string|max:120',
            'contact_phone' => 'nullable|string|max:40',
            'contact_email' => 'nullable|email|max:255',
            'potential_problem' => 'nullable|string',
            'relevant_service' => 'nullable|string',
            'why_potential' => 'nullable|string',
            'source_name' => 'nullable|string|max:100',
            'approach_status' => 'nullable|string|max:50',
            'last_approach_at' => 'nullable|date',
            'result' => 'nullable|string',
            'next_action' => 'nullable|string',
            'next_follow_up_at' => 'nullable|date',
            'notes' => 'nullable|string',
            'tags' => 'nullable|array',
        ]);

        $prospect->update($validated);

        return back()->with('success', 'Prospect berhasil diperbarui.');
    }

    public function destroy(Request $request, Prospect $prospect): RedirectResponse
    {
        abort_if($prospect->workspace_id !== $this->currentWorkspaceId($request), 403);
        $prospect->delete();

        return back()->with('success', 'Prospect berhasil dihapus.');
    }

    public function convert(Request $request, Prospect $prospect): RedirectResponse
    {
        $workspaceId = $this->currentWorkspaceId($request);
        abort_if($prospect->workspace_id !== $workspaceId, 403);

        $validated = $request->validate([
            'pipeline_id' => ['required', $this->workspaceScopedExists('pipelines', $workspaceId)],
            'pipeline_stage_id' => [
                'nullable',
                $this->workspacePipelineStageExists($workspaceId, $request->integer('pipeline_id') ?: null),
            ],
            'title' => 'required|string|max:255',
            'estimated_value' => 'nullable|numeric|min:0',
            'expected_closing_date' => 'nullable|date',
        ]);

        Opportunity::create([
            'workspace_id' => $prospect->workspace_id,
            'business_unit_id' => $prospect->business_unit_id,
            'company_id' => $prospect->company_id,
            'contact_id' => $prospect->contact_id,
            'prospect_id' => $prospect->id,
            'lead_source_id' => $prospect->lead_source_id,
            'pic_id' => $prospect->pic_id,
            'title' => $validated['title'],
            'need_description' => $prospect->potential_problem,
            'estimated_value' => $validated['estimated_value'] ?? null,
            'pipeline_id' => $validated['pipeline_id'],
            'pipeline_stage_id' => $validated['pipeline_stage_id'] ?? null,
            'expected_closing_date' => $validated['expected_closing_date'] ?? null,
            'status' => 'open',
        ]);

        $prospect->update(['approach_status' => 'converted']);

        return redirect()->route('opportunities.index')->with('success', 'Prospect berhasil dikonversi menjadi opportunity.');
    }
}
