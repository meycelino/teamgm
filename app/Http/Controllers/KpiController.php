<?php

namespace App\Http\Controllers;

use App\Models\BusinessUnit;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\Opportunity;
use App\Models\Prospect;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class KpiController extends Controller
{
    public function index(Request $request): Response
    {
        $workspaceId = $this->workspaceId($request);
        $buId = $request->get('business_unit_id');
        $period = $request->get('period', 'month');

        [$startDate, $endDate] = $this->periodRange($period);

        $buQuery = fn ($q) => $buId ? $q->where('business_unit_id', $buId) : $q;

        $leadsTotal = Lead::where('workspace_id', $workspaceId)
            ->tap($buQuery)->whereBetween('created_at', [$startDate, $endDate])->count();

        $leadsConverted = Lead::where('workspace_id', $workspaceId)
            ->tap($buQuery)->where('status', 'converted')
            ->whereBetween('created_at', [$startDate, $endDate])->count();

        $prospectsTotal = Prospect::where('workspace_id', $workspaceId)
            ->tap($buQuery)->whereBetween('created_at', [$startDate, $endDate])->count();

        $opportunitiesOpen = Opportunity::where('workspace_id', $workspaceId)
            ->tap($buQuery)->where('status', 'open')->count();

        $opportunitiesWon = Opportunity::where('workspace_id', $workspaceId)
            ->tap($buQuery)->where('status', 'won')
            ->whereBetween('won_at', [$startDate, $endDate])->count();

        $opportunitiesLost = Opportunity::where('workspace_id', $workspaceId)
            ->tap($buQuery)->where('status', 'lost')
            ->whereBetween('lost_at', [$startDate, $endDate])->count();

        $pipelineValue = Opportunity::where('workspace_id', $workspaceId)
            ->tap($buQuery)->where('status', 'open')
            ->sum('estimated_value');

        $wonValue = Opportunity::where('workspace_id', $workspaceId)
            ->tap($buQuery)->where('status', 'won')
            ->whereBetween('won_at', [$startDate, $endDate])
            ->sum('estimated_value');

        $wonGrossProfit = Opportunity::where('workspace_id', $workspaceId)
            ->tap($buQuery)->where('status', 'won')
            ->whereBetween('won_at', [$startDate, $endDate])
            ->sum('estimated_gross_profit');

        $followUpsDone = FollowUp::where('workspace_id', $workspaceId)
            ->tap($buQuery)->where('status', 'done')
            ->whereBetween('completed_at', [$startDate, $endDate])->count();

        $followUpsOverdue = FollowUp::where('workspace_id', $workspaceId)
            ->tap($buQuery)->where('due_date', '<', now())
            ->whereNotIn('status', ['done', 'cancelled'])->count();

        $totalOpportunities = $opportunitiesWon + $opportunitiesLost;
        $winRate = $totalOpportunities > 0 ? round(($opportunitiesWon / $totalOpportunities) * 100, 1) : 0;
        $conversionRate = $leadsTotal > 0 ? round(($leadsConverted / $leadsTotal) * 100, 1) : 0;

        $leadsByMonth = Lead::where('workspace_id', $workspaceId)
            ->tap($buQuery)
            ->where('created_at', '>=', now()->subMonths(5)->startOfMonth())
            ->selectRaw("strftime('%Y-%m', created_at) as month, COUNT(*) as total")
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        $opportunitiesByStage = Opportunity::where('workspace_id', $workspaceId)
            ->tap($buQuery)->where('status', 'open')
            ->with('pipelineStage:id,name,color')
            ->selectRaw('pipeline_stage_id, COUNT(*) as total, SUM(estimated_value) as value')
            ->groupBy('pipeline_stage_id')
            ->get();

        $teamPerformance = Opportunity::where('workspace_id', $workspaceId)
            ->tap($buQuery)->where('status', 'won')
            ->whereBetween('won_at', [$startDate, $endDate])
            ->with('pic:id,name')
            ->selectRaw('pic_id, COUNT(*) as wins, SUM(estimated_value) as value')
            ->groupBy('pic_id')
            ->get();

        $businessUnits = BusinessUnit::where('workspace_id', $workspaceId)
            ->where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'color', 'code']);

        $buBreakdown = BusinessUnit::where('workspace_id', $workspaceId)
            ->where('is_active', true)
            ->get(['id', 'name', 'color', 'code'])
            ->map(function ($bu) use ($workspaceId, $startDate, $endDate) {
                return [
                    'id' => $bu->id,
                    'name' => $bu->name,
                    'color' => $bu->color,
                    'code' => $bu->code,
                    'leads' => Lead::where('workspace_id', $workspaceId)->where('business_unit_id', $bu->id)->whereBetween('created_at', [$startDate, $endDate])->count(),
                    'opportunities' => Opportunity::where('workspace_id', $workspaceId)->where('business_unit_id', $bu->id)->where('status', 'open')->count(),
                    'won' => Opportunity::where('workspace_id', $workspaceId)->where('business_unit_id', $bu->id)->where('status', 'won')->whereBetween('won_at', [$startDate, $endDate])->count(),
                    'pipeline_value' => Opportunity::where('workspace_id', $workspaceId)->where('business_unit_id', $bu->id)->where('status', 'open')->sum('estimated_value'),
                    'won_value' => Opportunity::where('workspace_id', $workspaceId)->where('business_unit_id', $bu->id)->where('status', 'won')->whereBetween('won_at', [$startDate, $endDate])->sum('estimated_value'),
                ];
            });

        return Inertia::render('CRM/Kpi', [
            'metrics' => [
                'leads_total' => $leadsTotal,
                'leads_converted' => $leadsConverted,
                'conversion_rate' => $conversionRate,
                'prospects_total' => $prospectsTotal,
                'opportunities_open' => $opportunitiesOpen,
                'opportunities_won' => $opportunitiesWon,
                'opportunities_lost' => $opportunitiesLost,
                'pipeline_value' => (float) $pipelineValue,
                'won_value' => (float) $wonValue,
                'won_gross_profit' => (float) $wonGrossProfit,
                'win_rate' => $winRate,
                'follow_ups_done' => $followUpsDone,
                'follow_ups_overdue' => $followUpsOverdue,
            ],
            'charts' => [
                'leads_by_month' => $leadsByMonth,
                'opportunities_by_stage' => $opportunitiesByStage,
                'team_performance' => $teamPerformance,
            ],
            'bu_breakdown' => $buBreakdown,
            'businessUnits' => $businessUnits,
            'filters' => $request->only(['business_unit_id', 'period']),
            'period' => $period,
            'startDate' => $startDate->toDateString(),
            'endDate' => $endDate->toDateString(),
        ]);
    }

    private function periodRange(string $period): array
    {
        return match ($period) {
            'week' => [now()->startOfWeek(), now()->endOfWeek()],
            'quarter' => [now()->startOfQuarter(), now()->endOfQuarter()],
            'year' => [now()->startOfYear(), now()->endOfYear()],
            default => [now()->startOfMonth(), now()->endOfMonth()],
        };
    }

    private function workspaceId(Request $request): ?int
    {
        return $request->user()->current_workspace_id
            ?? $request->user()->workspaces()->first()?->id;
    }
}
