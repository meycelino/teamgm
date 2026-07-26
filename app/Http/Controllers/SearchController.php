<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\BusinessUnit;
use App\Models\Company;
use App\Models\Contact;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\Project;
use App\Models\Prospect;
use App\Models\Opportunity;
use App\Models\Shortcut;
use App\Models\Task;
use App\Models\WorkspaceMember;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class SearchController extends Controller
{
    public function index(Request $request): Response
    {
        $q = $request->get('q', '');
        $user = $request->user();
        $workspaceId = $user->current_workspace_id ?? $user->workspaces()->first()?->id;
        $isWorkspaceAdmin = WorkspaceMember::where('workspace_id', $workspaceId)
            ->where('user_id', $user->id)
            ->whereIn('role', ['owner', 'admin'])
            ->exists();

        $results = null;

        if (strlen($q) >= 2) {
            $results = [
                'projects' => [],
                'tasks' => [],
                'shortcuts' => [],
                'documents' => [],
                'business_units' => [],
                'companies' => [],
                'contacts' => [],
                'leads' => [],
                'prospects' => [],
                'opportunities' => [],
                'follow_ups' => [],
            ];

            $results['projects'] = Project::where('workspace_id', $workspaceId)
                ->when(!$isWorkspaceAdmin, fn ($sq) => $sq->where(function ($projectQuery) use ($user) {
                    $projectQuery->where('manager_id', $user->id)
                        ->orWhereHas('members', fn ($memberQuery) => $memberQuery->where('users.id', $user->id));
                }))
                ->where(fn ($sq) => $sq->where('name', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%"))
                ->limit(5)->get(['id', 'name', 'status', 'cover_color']);

            $results['tasks'] = Task::whereHas('project', fn ($sq) => $sq->where('workspace_id', $workspaceId))
                ->when(!$isWorkspaceAdmin, fn ($sq) => $sq->whereHas('project', function ($projectQuery) use ($user) {
                    $projectQuery->where('manager_id', $user->id)
                        ->orWhereHas('members', fn ($memberQuery) => $memberQuery->where('users.id', $user->id));
                }))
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

            if (Schema::hasTable('business_units')) {
                $results['business_units'] = BusinessUnit::where('workspace_id', $workspaceId)
                    ->where(fn ($sq) => $sq->where('name', 'like', "%{$q}%")
                        ->orWhere('code', 'like', "%{$q}%"))
                    ->limit(5)->get(['id', 'name', 'code', 'color', 'is_active']);

                $results['companies'] = Company::where('workspace_id', $workspaceId)
                    ->where(fn ($sq) => $sq->where('name', 'like', "%{$q}%")
                        ->orWhere('industry', 'like', "%{$q}%")
                        ->orWhere('city', 'like', "%{$q}%"))
                    ->limit(5)->get(['id', 'name', 'industry', 'city', 'status']);

                $results['contacts'] = Contact::where('workspace_id', $workspaceId)
                    ->where(fn ($sq) => $sq->where('name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhere('whatsapp', 'like', "%{$q}%"))
                    ->with('company:id,name')
                    ->limit(5)->get(['id', 'company_id', 'name', 'position', 'email', 'whatsapp']);

                $results['leads'] = Lead::where('workspace_id', $workspaceId)
                    ->where(fn ($sq) => $sq->where('name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhere('whatsapp', 'like', "%{$q}%")
                        ->orWhere('need_type', 'like', "%{$q}%"))
                    ->with('company:id,name')
                    ->limit(5)->get(['id', 'company_id', 'name', 'status', 'temperature', 'pic_id']);

                $results['prospects'] = Prospect::where('workspace_id', $workspaceId)
                    ->where(fn ($sq) => $sq->where('name', 'like', "%{$q}%")
                        ->orWhere('contact_name', 'like', "%{$q}%")
                        ->orWhere('city', 'like', "%{$q}%"))
                    ->with('company:id,name')
                    ->limit(5)->get(['id', 'company_id', 'name', 'approach_status', 'pic_id']);

                $results['opportunities'] = Opportunity::where('workspace_id', $workspaceId)
                    ->where(fn ($sq) => $sq->where('title', 'like', "%{$q}%")
                        ->orWhere('service_name', 'like', "%{$q}%")
                        ->orWhere('competitor', 'like', "%{$q}%"))
                    ->with('company:id,name')
                    ->limit(5)->get(['id', 'company_id', 'title', 'status', 'probability', 'pic_id']);

                $results['follow_ups'] = FollowUp::where('workspace_id', $workspaceId)
                    ->where(fn ($sq) => $sq->where('title', 'like', "%{$q}%")
                        ->orWhere('description', 'like', "%{$q}%"))
                    ->limit(5)->get(['id', 'title', 'status', 'due_date', 'pic_id']);
            }
        }

        return Inertia::render('Search', [
            'query'   => $q,
            'results' => $results,
        ]);
    }
}
