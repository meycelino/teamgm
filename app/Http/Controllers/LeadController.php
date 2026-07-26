<?php

namespace App\Http\Controllers;

use App\Models\BusinessUnit;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\LeadSource;
use App\Models\Opportunity;
use App\Models\Pipeline;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LeadController extends Controller
{
    public function index(Request $request): Response
    {
        $workspaceId = $this->currentWorkspaceId($request);

        $query = Lead::where('workspace_id', $workspaceId)
            ->with(['businessUnit:id,name,color,code', 'company:id,name', 'contact:id,name', 'pic:id,name', 'leadSource:id,name']);

        if ($search = $request->get('search')) {
            $query->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('whatsapp', 'like', "%{$search}%")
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

        if ($temp = $request->get('temperature')) {
            $query->where('temperature', $temp);
        }

        $leads = $query->orderByDesc('created_at')->paginate(25)->withQueryString();

        $businessUnits = BusinessUnit::where('workspace_id', $workspaceId)
            ->where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'color', 'code']);

        $leadSources = LeadSource::where('workspace_id', $workspaceId)
            ->where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'channel']);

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

        return Inertia::render('CRM/Leads', [
            'leads' => $leads,
            'businessUnits' => $businessUnits,
            'leadSources' => $leadSources,
            'companies' => $companies,
            'members' => $members,
            'pipelines' => $pipelines,
            'filters' => $request->only(['search', 'status', 'business_unit_id', 'pic_id', 'temperature']),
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
            'whatsapp' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:255',
            'need_type' => 'nullable|string|max:120',
            'need_description' => 'nullable|string',
            'estimated_budget' => 'nullable|numeric|min:0',
            'urgency' => 'nullable|string|max:20',
            'temperature' => 'nullable|string|max:20',
            'status' => 'nullable|string|max:50',
            'next_action' => 'nullable|string',
            'next_follow_up_at' => 'nullable|date',
            'notes' => 'nullable|string',
            'tags' => 'nullable|array',
        ]);

        Lead::create([
            'workspace_id' => $workspaceId,
            'status' => 'new',
            'temperature' => 'warm',
            'entered_at' => now(),
            ...$validated,
        ]);

        return back()->with('success', 'Lead berhasil ditambahkan.');
    }

    public function update(Request $request, Lead $lead): RedirectResponse
    {
        $workspaceId = $this->currentWorkspaceId($request);
        abort_if($lead->workspace_id !== $workspaceId, 403);

        $validated = $request->validate([
            'business_unit_id' => ['required', $this->workspaceScopedExists('business_units', $workspaceId)],
            'name' => 'required|string|max:255',
            'company_id' => ['nullable', $this->workspaceScopedExists('companies', $workspaceId)],
            'contact_id' => ['nullable', $this->workspaceScopedExists('contacts', $workspaceId)],
            'lead_source_id' => ['nullable', $this->workspaceScopedExists('lead_sources', $workspaceId)],
            'pic_id' => ['nullable', $this->workspaceMemberExists($workspaceId)],
            'whatsapp' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:255',
            'need_type' => 'nullable|string|max:120',
            'need_description' => 'nullable|string',
            'estimated_budget' => 'nullable|numeric|min:0',
            'urgency' => 'nullable|string|max:20',
            'temperature' => 'nullable|string|max:20',
            'status' => 'nullable|string|max:50',
            'next_action' => 'nullable|string',
            'next_follow_up_at' => 'nullable|date',
            'notes' => 'nullable|string',
            'tags' => 'nullable|array',
        ]);

        $lead->update($validated);

        return back()->with('success', 'Lead berhasil diperbarui.');
    }

    public function destroy(Request $request, Lead $lead): RedirectResponse
    {
        abort_if($lead->workspace_id !== $this->currentWorkspaceId($request), 403);
        $lead->delete();

        return back()->with('success', 'Lead berhasil dihapus.');
    }

    public function convert(Request $request, Lead $lead): RedirectResponse
    {
        $workspaceId = $this->currentWorkspaceId($request);
        abort_if($lead->workspace_id !== $workspaceId, 403);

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

        $opportunity = Opportunity::create([
            'workspace_id' => $lead->workspace_id,
            'business_unit_id' => $lead->business_unit_id,
            'company_id' => $lead->company_id,
            'contact_id' => $lead->contact_id,
            'lead_id' => $lead->id,
            'lead_source_id' => $lead->lead_source_id,
            'pic_id' => $lead->pic_id,
            'title' => $validated['title'],
            'need_description' => $lead->need_description,
            'estimated_value' => $validated['estimated_value'] ?? $lead->estimated_budget,
            'pipeline_id' => $validated['pipeline_id'],
            'pipeline_stage_id' => $validated['pipeline_stage_id'] ?? null,
            'expected_closing_date' => $validated['expected_closing_date'] ?? null,
            'status' => 'open',
        ]);

        $lead->update([
            'status' => 'converted',
            'converted_opportunity_id' => $opportunity->id,
        ]);

        return redirect()->route('opportunities.index')->with('success', 'Lead berhasil dikonversi menjadi opportunity.');
    }
}
