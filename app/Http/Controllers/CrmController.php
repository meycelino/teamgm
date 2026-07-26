<?php

namespace App\Http\Controllers;

use App\Models\BusinessUnit;
use App\Models\Company;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\Opportunity;
use App\Models\Prospect;
use App\Models\WorkspaceMember;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class CrmController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $workspaceId = $user->current_workspace_id ?? $user->workspaces()->first()?->id;
        $section = $request->get('section', 'overview');

        $isWorkspaceAdmin = $workspaceId
            ? WorkspaceMember::where('workspace_id', $workspaceId)
                ->where('user_id', $user->id)
                ->whereIn('role', ['owner', 'admin'])
                ->exists()
            : false;

        $baseCounts = [
            'business_units' => 0,
            'companies' => 0,
            'contacts' => 0,
            'leads' => 0,
            'prospects' => 0,
            'opportunities' => 0,
            'follow_ups' => 0,
        ];

        if ($workspaceId && Schema::hasTable('business_units')) {
            $baseCounts['business_units'] = BusinessUnit::where('workspace_id', $workspaceId)->count();
            $baseCounts['companies'] = Company::where('workspace_id', $workspaceId)->count();
            $baseCounts['contacts'] = \App\Models\Contact::where('workspace_id', $workspaceId)->count();
            $baseCounts['leads'] = Lead::where('workspace_id', $workspaceId)->count();
            $baseCounts['prospects'] = Prospect::where('workspace_id', $workspaceId)->count();
            $baseCounts['opportunities'] = Opportunity::where('workspace_id', $workspaceId)->count();
            $baseCounts['follow_ups'] = FollowUp::where('workspace_id', $workspaceId)->count();
        }

        $businessUnits = $workspaceId && Schema::hasTable('business_units')
            ? BusinessUnit::where('workspace_id', $workspaceId)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'name', 'slug', 'code', 'color', 'is_active', 'sort_order'])
            : collect();

        $leadWithoutPic = $workspaceId && Schema::hasTable('leads')
            ? Lead::where('workspace_id', $workspaceId)
                ->whereNull('pic_id')
                ->count()
            : 0;

        $opportunityWithoutAction = $workspaceId && Schema::hasTable('opportunities')
            ? Opportunity::where('workspace_id', $workspaceId)
                ->where(function ($query) {
                    $query->whereNull('next_action')
                        ->orWhere('next_action', '');
                })
                ->count()
            : 0;

        $followUpsToday = $workspaceId && Schema::hasTable('follow_ups')
            ? FollowUp::where('workspace_id', $workspaceId)
                ->whereDate('due_date', today())
                ->count()
            : 0;

        $overdueFollowUps = $workspaceId && Schema::hasTable('follow_ups')
            ? FollowUp::where('workspace_id', $workspaceId)
                ->where('due_date', '<', now())
                ->whereNotIn('status', ['done', 'cancelled'])
                ->count()
            : 0;

        return Inertia::render('CRM/Index', [
            'section' => $section,
            'workspaceId' => $workspaceId,
            'isWorkspaceAdmin' => $isWorkspaceAdmin,
            'counts' => $baseCounts,
            'businessUnits' => $businessUnits,
            'leadWithoutPic' => $leadWithoutPic,
            'opportunityWithoutAction' => $opportunityWithoutAction,
            'followUpsToday' => $followUpsToday,
            'overdueFollowUps' => $overdueFollowUps,
        ]);
    }
}
