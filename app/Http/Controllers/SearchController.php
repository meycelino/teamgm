<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Project;
use App\Models\Shortcut;
use App\Models\Task;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SearchController extends Controller
{
    public function index(Request $request): Response
    {
        $q = $request->get('q', '');
        $user = $request->user();
        $workspaceId = $user->current_workspace_id ?? $user->workspaces()->first()?->id;

        $results = [];

        if (strlen($q) >= 2) {
            $results['projects'] = Project::where('workspace_id', $workspaceId)
                ->where(fn ($sq) => $sq->where('name', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%"))
                ->limit(5)->get(['id', 'name', 'status', 'cover_color']);

            $results['tasks'] = Task::whereHas('project', fn ($sq) => $sq->where('workspace_id', $workspaceId))
                ->where(fn ($sq) => $sq->where('title', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%"))
                ->with(['project:id,name'])
                ->limit(8)->get(['id', 'title', 'status', 'priority', 'project_id']);

            $results['shortcuts'] = Shortcut::where(function ($sq) use ($user, $workspaceId) {
                    $sq->where('user_id', $user->id)
                       ->orWhere('workspace_id', $workspaceId);
                })
                ->where('name', 'like', "%{$q}%")
                ->limit(5)->get(['id', 'name', 'url', 'icon', 'color']);

            $results['documents'] = Document::where('workspace_id', $workspaceId)
                ->where(fn ($sq) => $sq->where('name', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%"))
                ->limit(5)->get(['id', 'name', 'type', 'url']);
        }

        return Inertia::render('Search', [
            'query'   => $q,
            'results' => $results,
        ]);
    }
}
