<?php

namespace App\Http\Controllers;

use App\Models\BusinessUnit;
use App\Models\Company;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FollowUpController extends Controller
{
    public function index(Request $request): Response
    {
        $workspaceId = $this->currentWorkspaceId($request);

        $query = FollowUp::where('workspace_id', $workspaceId)
            ->with(['businessUnit:id,name,color', 'company:id,name', 'lead:id,name', 'opportunity:id,title', 'pic:id,name']);

        if ($search = $request->get('search')) {
            $query->where('title', 'like', "%{$search}%");
        }

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }

        if ($period = $request->get('period')) {
            match ($period) {
                'today' => $query->whereDate('due_date', today()),
                'overdue' => $query->where('due_date', '<', now())->whereNotIn('status', ['done', 'cancelled']),
                'upcoming' => $query->whereBetween('due_date', [now(), now()->addDays(7)]),
                default => null,
            };
        }

        if ($buId = $request->get('business_unit_id')) {
            $query->where('business_unit_id', $buId);
        }

        if ($picId = $request->get('pic_id')) {
            $query->where('pic_id', $picId);
        }

        $followUps = $query->orderBy('due_date')->paginate(30)->withQueryString();

        $businessUnits = BusinessUnit::where('workspace_id', $workspaceId)
            ->where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'color', 'code']);

        $companies = Company::where('workspace_id', $workspaceId)
            ->orderBy('name')->get(['id', 'name']);

        $leads = Lead::where('workspace_id', $workspaceId)
            ->whereNotIn('status', ['converted', 'disqualified'])
            ->orderBy('name')->get(['id', 'name']);

        $opportunities = Opportunity::where('workspace_id', $workspaceId)
            ->where('status', 'open')
            ->orderBy('title')->get(['id', 'title']);

        $members = User::whereHas('workspaces', fn ($q) => $q->where('workspaces.id', $workspaceId))
            ->orderBy('name')->get(['id', 'name']);

        $counts = [
            'today' => FollowUp::where('workspace_id', $workspaceId)->whereDate('due_date', today())->count(),
            'overdue' => FollowUp::where('workspace_id', $workspaceId)->where('due_date', '<', now())->whereNotIn('status', ['done', 'cancelled'])->count(),
            'upcoming' => FollowUp::where('workspace_id', $workspaceId)->whereBetween('due_date', [now(), now()->addDays(7)])->count(),
        ];

        return Inertia::render('CRM/FollowUps', [
            'followUps' => $followUps,
            'businessUnits' => $businessUnits,
            'companies' => $companies,
            'leads' => $leads,
            'opportunities' => $opportunities,
            'members' => $members,
            'counts' => $counts,
            'filters' => $request->only(['search', 'status', 'period', 'business_unit_id', 'pic_id']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $workspaceId = $this->currentWorkspaceId($request);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'due_date' => 'required|date',
            'business_unit_id' => ['nullable', $this->workspaceScopedExists('business_units', $workspaceId)],
            'company_id' => ['nullable', $this->workspaceScopedExists('companies', $workspaceId)],
            'lead_id' => ['nullable', $this->workspaceScopedExists('leads', $workspaceId)],
            'opportunity_id' => ['nullable', $this->workspaceScopedExists('opportunities', $workspaceId)],
            'pic_id' => ['nullable', $this->workspaceMemberExists($workspaceId)],
            'priority' => 'nullable|string|max:20',
            'channel' => 'nullable|string|max:40',
            'description' => 'nullable|string',
        ]);

        FollowUp::create([
            'workspace_id' => $workspaceId,
            'status' => 'scheduled',
            'priority' => 'medium',
            ...$validated,
        ]);

        return back()->with('success', 'Follow-up berhasil ditambahkan.');
    }

    public function update(Request $request, FollowUp $followUp): RedirectResponse
    {
        $workspaceId = $this->currentWorkspaceId($request);
        abort_if($followUp->workspace_id !== $workspaceId, 403);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'due_date' => 'required|date',
            'business_unit_id' => ['nullable', $this->workspaceScopedExists('business_units', $workspaceId)],
            'company_id' => ['nullable', $this->workspaceScopedExists('companies', $workspaceId)],
            'lead_id' => ['nullable', $this->workspaceScopedExists('leads', $workspaceId)],
            'opportunity_id' => ['nullable', $this->workspaceScopedExists('opportunities', $workspaceId)],
            'pic_id' => ['nullable', $this->workspaceMemberExists($workspaceId)],
            'priority' => 'nullable|string|max:20',
            'channel' => 'nullable|string|max:40',
            'description' => 'nullable|string',
            'status' => 'nullable|string|max:30',
            'completion_note' => 'nullable|string',
        ]);

        if (($validated['status'] ?? null) === 'done' && !$followUp->completed_at) {
            $validated['completed_at'] = now();
        }

        $followUp->update($validated);

        return back()->with('success', 'Follow-up berhasil diperbarui.');
    }

    public function complete(Request $request, FollowUp $followUp): RedirectResponse
    {
        abort_if($followUp->workspace_id !== $this->currentWorkspaceId($request), 403);

        $validated = $request->validate([
            'completion_note' => 'nullable|string',
        ]);

        $followUp->update([
            'status' => 'done',
            'completed_at' => now(),
            'completion_note' => $validated['completion_note'] ?? null,
        ]);

        return back()->with('success', 'Follow-up ditandai selesai.');
    }

    public function destroy(Request $request, FollowUp $followUp): RedirectResponse
    {
        abort_if($followUp->workspace_id !== $this->currentWorkspaceId($request), 403);
        $followUp->delete();

        return back()->with('success', 'Follow-up berhasil dihapus.');
    }
}
