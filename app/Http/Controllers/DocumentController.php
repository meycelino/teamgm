<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DocumentController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $workspaceId = $user->current_workspace_id ?? $user->workspaces()->first()?->id;

        $documents = Document::where('workspace_id', $workspaceId)
            ->with(['project:id,name', 'user:id,name'])
            ->orderByDesc('created_at')
            ->paginate(20)
            ->through(fn ($d) => array_merge($d->toArray(), ['title' => $d->name]));

        return Inertia::render('Document/Index', [
            'documents' => $documents,
        ]);
    }

    public function create(Request $request): Response
    {
        $user = $request->user();
        $workspaceId = $user->current_workspace_id ?? $user->workspaces()->first()?->id;

        $projects = Project::where('workspace_id', $workspaceId)->select('id', 'name')->get();

        return Inertia::render('Document/Create', [
            'projects' => $projects,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $workspaceId = $user->current_workspace_id ?? $user->workspaces()->first()?->id;

        $validated = $request->validate([
            'title'      => 'required|string|max:200',
            'url'        => 'nullable|url|max:2048',
            'description'=> 'nullable|string',
            'type'       => 'in:link,file,embed,note',
            'project_id' => 'nullable|exists:projects,id',
        ]);

        Document::create([
            'name'         => $validated['title'],
            'url'          => $validated['url'] ?? null,
            'description'  => $validated['description'] ?? null,
            'type'         => $validated['type'] ?? 'link',
            'project_id'   => $validated['project_id'] ?? null,
            'workspace_id' => $workspaceId,
            'user_id'      => $user->id,
        ]);

        return redirect()->route('documents.index')->with('success', 'Dokumen ditambahkan.');
    }

    public function show(Document $document): Response
    {
        return Inertia::render('Document/Show', [
            'document' => $document->load(['project:id,name', 'user:id,name']),
        ]);
    }

    public function edit(Document $document): Response
    {
        $user = auth()->user();
        $workspaceId = $user->current_workspace_id ?? $user->workspaces()->first()?->id;

        $projects = Project::where('workspace_id', $workspaceId)->select('id', 'name')->get();

        return Inertia::render('Document/Create', [
            'editDocument' => array_merge($document->toArray(), ['title' => $document->name]),
            'projects'     => $projects,
        ]);
    }

    public function update(Request $request, Document $document): RedirectResponse
    {
        $validated = $request->validate([
            'title'      => 'required|string|max:200',
            'url'        => 'nullable|url|max:2048',
            'description'=> 'nullable|string',
            'type'       => 'in:link,file,embed,note',
            'project_id' => 'nullable|exists:projects,id',
        ]);

        $document->update([
            'name'       => $validated['title'],
            'url'        => $validated['url'] ?? null,
            'description'=> $validated['description'] ?? null,
            'type'       => $validated['type'],
            'project_id' => $validated['project_id'] ?? null,
        ]);

        return redirect()->route('documents.index')->with('success', 'Dokumen diperbarui.');
    }

    public function destroy(Document $document): RedirectResponse
    {
        $document->delete();

        return back()->with('success', 'Dokumen dihapus.');
    }
}
