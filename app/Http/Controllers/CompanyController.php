<?php

namespace App\Http\Controllers;

use App\Models\BusinessUnit;
use App\Models\Company;
use App\Models\Contact;
use App\Models\User;
use App\Models\WorkspaceMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CompanyController extends Controller
{
    public function index(Request $request): Response
    {
        $workspaceId = $this->currentWorkspaceId($request);

        $query = Company::where('workspace_id', $workspaceId)
            ->with(['internalPic:id,name', 'businessUnits:id,name,color,code', 'contacts' => fn ($q) => $q->select('id', 'company_id', 'name', 'position', 'whatsapp', 'status')])
            ->withCount(['leads', 'opportunities']);

        if ($search = $request->get('search')) {
            $query->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('city', 'like', "%{$search}%")
                ->orWhere('industry', 'like', "%{$search}%")
            );
        }

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }

        if ($buId = $request->get('business_unit_id')) {
            $query->whereHas('businessUnits', fn ($q) => $q->where('business_units.id', $buId));
        }

        $companies = $query->orderBy('name')->paginate(25)->withQueryString();

        $businessUnits = BusinessUnit::where('workspace_id', $workspaceId)
            ->where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'color', 'code']);

        $members = User::whereHas('workspaces', fn ($q) => $q->where('workspaces.id', $workspaceId))
            ->orderBy('name')->get(['id', 'name']);

        return Inertia::render('CRM/Companies', [
            'companies' => $companies,
            'businessUnits' => $businessUnits,
            'members' => $members,
            'filters' => $request->only(['search', 'status', 'business_unit_id']),
        ]);
    }

    public function show(Request $request, Company $company): Response
    {
        abort_if($company->workspace_id !== $this->currentWorkspaceId($request), 403);

        $company->load(['internalPic:id,name', 'businessUnits:id,name,color,code', 'contacts']);

        $businessUnits = BusinessUnit::where('workspace_id', $company->workspace_id)
            ->where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'color', 'code']);

        $members = User::whereHas('workspaces', fn ($q) => $q->where('workspaces.id', $company->workspace_id))
            ->orderBy('name')->get(['id', 'name']);

        return Inertia::render('CRM/CompanyDetail', [
            'company' => $company,
            'members' => $members,
            'businessUnits' => $businessUnits,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $workspaceId = $this->currentWorkspaceId($request);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'nullable|string|max:50',
            'segment' => 'nullable|string|max:100',
            'industry' => 'nullable|string|max:100',
            'status' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'website' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'tags' => 'nullable|array',
            'internal_pic_id' => ['nullable', $this->workspaceMemberExists($workspaceId)],
            'business_unit_ids' => 'nullable|array',
            'business_unit_ids.*' => [$this->workspaceScopedExists('business_units', $workspaceId)],
        ]);

        $buIds = $validated['business_unit_ids'] ?? [];
        unset($validated['business_unit_ids']);

        $company = Company::create([
            'workspace_id' => $workspaceId,
            ...$validated,
            'status' => $validated['status'] ?? 'active',
        ]);

        if ($buIds) {
            $company->businessUnits()->sync($buIds);
        }

        return back()->with('success', 'Perusahaan berhasil ditambahkan.');
    }

    public function update(Request $request, Company $company): RedirectResponse
    {
        $workspaceId = $this->currentWorkspaceId($request);
        abort_if($company->workspace_id !== $workspaceId, 403);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'nullable|string|max:50',
            'segment' => 'nullable|string|max:100',
            'industry' => 'nullable|string|max:100',
            'status' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'website' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'tags' => 'nullable|array',
            'internal_pic_id' => ['nullable', $this->workspaceMemberExists($workspaceId)],
            'business_unit_ids' => 'nullable|array',
            'business_unit_ids.*' => [$this->workspaceScopedExists('business_units', $workspaceId)],
        ]);

        $buIds = $validated['business_unit_ids'] ?? null;
        unset($validated['business_unit_ids']);

        $company->update($validated);

        if ($buIds !== null) {
            $company->businessUnits()->sync($buIds);
        }

        return back()->with('success', 'Perusahaan berhasil diperbarui.');
    }

    public function destroy(Request $request, Company $company): RedirectResponse
    {
        abort_if($company->workspace_id !== $this->currentWorkspaceId($request), 403);
        $company->delete();

        return back()->with('success', 'Perusahaan berhasil dihapus.');
    }
}
