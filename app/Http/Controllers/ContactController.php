<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Contact;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function store(Request $request, Company $company): RedirectResponse
    {
        $workspaceId = $this->currentWorkspaceId($request);
        abort_if($company->workspace_id !== $workspaceId, 403);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'position' => 'nullable|string|max:120',
            'whatsapp' => 'nullable|string|max:40',
            'phone' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:255',
            'preferred_contact_method' => 'nullable|string|max:30',
            'status' => 'nullable|string|max:30',
            'consent_to_contact' => 'boolean',
            'notes' => 'nullable|string',
        ]);

        Contact::create([
            'workspace_id' => $workspaceId,
            'company_id' => $company->id,
            'status' => 'active',
            ...$validated,
        ]);

        return back()->with('success', 'Kontak berhasil ditambahkan.');
    }

    public function update(Request $request, Company $company, Contact $contact): RedirectResponse
    {
        abort_if($company->workspace_id !== $this->currentWorkspaceId($request), 403);
        abort_if($contact->company_id !== $company->id, 403);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'position' => 'nullable|string|max:120',
            'whatsapp' => 'nullable|string|max:40',
            'phone' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:255',
            'preferred_contact_method' => 'nullable|string|max:30',
            'status' => 'nullable|string|max:30',
            'consent_to_contact' => 'boolean',
            'notes' => 'nullable|string',
        ]);

        $contact->update($validated);

        return back()->with('success', 'Kontak berhasil diperbarui.');
    }

    public function destroy(Request $request, Company $company, Contact $contact): RedirectResponse
    {
        abort_if($company->workspace_id !== $this->currentWorkspaceId($request), 403);
        abort_if($contact->company_id !== $company->id, 403);
        $contact->delete();

        return back()->with('success', 'Kontak berhasil dihapus.');
    }
}
