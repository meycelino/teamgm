<?php

namespace App\Http\Middleware;

use App\Models\Quote;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $user = $request->user();
        $currentWorkspace = null;

        if ($user) {
            $workspaceId = $user->current_workspace_id
                ?? $user->workspaces()->first()?->id;

            if ($workspaceId) {
                $currentWorkspace = Workspace::find($workspaceId);
            }
        }

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? array_merge($user->toArray(), [
                    'avatar_url' => $user->avatar_url,
                    'can_manage_quotes' => $user->can('viewAny', Quote::class),
                ]) : null,
            ],
            'currentWorkspace' => $currentWorkspace,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error'   => fn () => $request->session()->get('error'),
                'undo'    => fn () => $request->session()->get('undo'),
            ],
            'unreadNotificationsCount' => fn () => $user
                ? $user->unreadNotifications()->count()
                : 0,
        ];
    }
}
