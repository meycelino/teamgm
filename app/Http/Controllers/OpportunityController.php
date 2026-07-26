<?php

namespace App\Http\Controllers;

use App\Models\BusinessUnit;
use App\Models\Company;
use App\Models\Contact;
use App\Models\LeadSource;
use App\Models\Opportunity;
use App\Models\Pipeline;
use App\Models\PipelineStage;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OpportunityController extends Controller
{
    public function index(Request $request): Response
    {
        $workspaceId = $this->currentWorkspaceId($request);

        $pipelines = Pipeline::where('workspace_id', $workspaceId)
            ->where('is_active', true)
            ->with(['stages' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();

        $pipelineId = $request->get('pipeline_id', $pipelines->first()?->id);

        $query = Opportunity::where('workspace_id', $workspaceId)
            ->with(['businessUnit:id,name,color,code', 'company:id,name', 'contact:id,name', 'pic:id,name', 'pipelineStage:id,name,color,sort_order,is_won,is_lost']);

        if ($pipelineId) {
            $query->where('pipeline_id', $pipelineId);
        }

        if ($search = $request->get('search')) {
            $query->where(fn ($q) => $q
                ->where('title', 'like', "%{$search}%")
                ->orWhere('service_name', 'like', "%{$search}%")
            );
        }

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }

        if ($buId = $request->get('business_unit_id')) {
            $query->where('business_unit_id', $buId);
        }

        if ($picId = $request->get('pic_id')) {
            $query->where('pic_id', $picId);
        }

        $opportunities = $query->orderByDesc('created_at')->paginate(50)->withQueryString();

        $businessUnits = BusinessUnit::where('workspace_id', $workspaceId)
            ->where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'color', 'code']);

        $companies = Company::where('workspace_id', $workspaceId)
            ->orderBy('name')->get(['id', 'name']);

        $leadSources = LeadSource::where('workspace_id', $workspaceId)
            ->where('is_active', true)->orderBy('sort_order')->get(['id', 'name']);

        $members = User::whereHas('workspaces', fn ($q) => $q->where('workspaces.id', $workspaceId))
            ->orderBy('name')->get(['id', 'name']);

        return Inertia::render('CRM/Opportunities', [
            'opportunities' => $opportunities,
            'pipelines' => $pipelines,
            'businessUnits' => $businessUnits,
            'companies' => $companies,
            'leadSources' => $leadSources,
            'members' => $members,
            'filters' => $request->only(['search', 'status', 'business_unit_id', 'pic_id', 'pipeline_id']),
            'selectedPipelineId' => (int) $pipelineId,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $workspaceId = $this->currentWorkspaceId($request);

        $validated = $request->validate([
            'business_unit_id' => ['required', $this->workspaceScopedExists('business_units', $workspaceId)],
            'pipeline_id' => ['required', $this->workspaceScopedExists('pipelines', $workspaceId)],
            'pipeline_stage_id' => [
                'nullable',
                $this->workspacePipelineStageExists($workspaceId, $request->integer('pipeline_id') ?: null),
            ],
            'title' => 'required|string|max:255',
            'company_id' => ['nullable', $this->workspaceScopedExists('companies', $workspaceId)],
            'contact_id' => ['nullable', $this->workspaceScopedExists('contacts', $workspaceId)],
            'pic_id' => ['nullable', $this->workspaceMemberExists($workspaceId)],
            'lead_source_id' => ['nullable', $this->workspaceScopedExists('lead_sources', $workspaceId)],
            'service_name' => 'nullable|string|max:255',
            'need_description' => 'nullable|string',
            'estimated_value' => 'nullable|numeric|min:0',
            'estimated_gross_profit' => 'nullable|numeric|min:0',
            'probability' => 'nullable|integer|min:0|max:100',
            'expected_closing_date' => 'nullable|date',
            'priority' => 'nullable|string|max:20',
            'next_action' => 'nullable|string',
            'next_follow_up_at' => 'nullable|date',
            'proposal_url' => 'nullable|string|max:500',
            'competitor' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        Opportunity::create([
            'workspace_id' => $workspaceId,
            'status' => 'open',
            'priority' => 'medium',
            ...$validated,
        ]);

        return back()->with('success', 'Opportunity berhasil ditambahkan.');
    }

    public function update(Request $request, Opportunity $opportunity): RedirectResponse
    {
        $workspaceId = $this->currentWorkspaceId($request);
        abort_if($opportunity->workspace_id !== $workspaceId, 403);

        $validated = $request->validate([
            'business_unit_id' => ['required', $this->workspaceScopedExists('business_units', $workspaceId)],
            'pipeline_id' => ['required', $this->workspaceScopedExists('pipelines', $workspaceId)],
            'pipeline_stage_id' => [
                'nullable',
                $this->workspacePipelineStageExists($workspaceId, $request->integer('pipeline_id') ?: null),
            ],
            'title' => 'required|string|max:255',
            'company_id' => ['nullable', $this->workspaceScopedExists('companies', $workspaceId)],
            'contact_id' => ['nullable', $this->workspaceScopedExists('contacts', $workspaceId)],
            'pic_id' => ['nullable', $this->workspaceMemberExists($workspaceId)],
            'lead_source_id' => ['nullable', $this->workspaceScopedExists('lead_sources', $workspaceId)],
            'service_name' => 'nullable|string|max:255',
            'need_description' => 'nullable|string',
            'estimated_value' => 'nullable|numeric|min:0',
            'estimated_gross_profit' => 'nullable|numeric|min:0',
            'probability' => 'nullable|integer|min:0|max:100',
            'expected_closing_date' => 'nullable|date',
            'priority' => 'nullable|string|max:20',
            'next_action' => 'nullable|string',
            'next_follow_up_at' => 'nullable|date',
            'proposal_url' => 'nullable|string|max:500',
            'competitor' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'status' => 'nullable|string|max:20',
            'lost_reason' => 'nullable|string',
        ]);

        if (isset($validated['status'])) {
            if ($validated['status'] === 'won' && !$opportunity->won_at) {
                $validated['won_at'] = now();
            } elseif ($validated['status'] === 'lost' && !$opportunity->lost_at) {
                $validated['lost_at'] = now();
            }
        }

        $opportunity->update($validated);

        return back()->with('success', 'Opportunity berhasil diperbarui.');
    }

    public function moveStage(Request $request, Opportunity $opportunity): JsonResponse
    {
        abort_if($opportunity->workspace_id !== $this->currentWorkspaceId($request), 403);

        $validated = $request->validate([
            'pipeline_stage_id' => [
                'required',
                \Illuminate\Validation\Rule::exists('pipeline_stages', 'id')->where(
                    fn ($query) => $query->where('pipeline_id', $opportunity->pipeline_id)
                ),
            ],
        ]);

        $stage = PipelineStage::find($validated['pipeline_stage_id']);

        $data = ['pipeline_stage_id' => $stage->id, 'probability' => $stage->probability];

        if ($stage->is_won) {
            $data['status'] = 'won';
            $data['won_at'] = now();
        } elseif ($stage->is_lost) {
            $data['status'] = 'lost';
            $data['lost_at'] = now();
        } else {
            $data['status'] = 'open';
        }

        $opportunity->update($data);

        return response()->json(['ok' => true]);
    }

    public function destroy(Request $request, Opportunity $opportunity): RedirectResponse
    {
        abort_if($opportunity->workspace_id !== $this->currentWorkspaceId($request), 403);
        $opportunity->delete();

        return back()->with('success', 'Opportunity berhasil dihapus.');
    }
}
