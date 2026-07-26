<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

abstract class Controller
{
    use AuthorizesRequests;

    protected function currentWorkspaceId(Request $request): ?int
    {
        return $request->user()->current_workspace_id
            ?? $request->user()->workspaces()->first()?->id;
    }

    protected function workspaceScopedExists(string $table, int $workspaceId, string $column = 'id'): Exists
    {
        return Rule::exists($table, $column)->where(
            fn ($query) => $query->where('workspace_id', $workspaceId)
        );
    }

    protected function workspaceMemberExists(int $workspaceId, string $column = 'user_id'): Exists
    {
        return Rule::exists('workspace_members', $column)->where(
            fn ($query) => $query->where('workspace_id', $workspaceId)
        );
    }

    protected function workspacePipelineStageExists(int $workspaceId, ?int $pipelineId = null): Exists
    {
        return Rule::exists('pipeline_stages', 'id')->where(function ($query) use ($workspaceId, $pipelineId) {
            $query->whereIn('pipeline_id', function ($pipelineQuery) use ($workspaceId, $pipelineId) {
                $pipelineQuery->select('id')
                    ->from('pipelines')
                    ->where('workspace_id', $workspaceId);

                if ($pipelineId) {
                    $pipelineQuery->where('id', $pipelineId);
                }
            });
        });
    }
}
