<?php

namespace Database\Seeders;

use App\Models\Board;
use App\Models\BoardColumn;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'admin@mwork.local'],
            [
                'name'     => 'Admin MWork',
                'password' => Hash::make('password'),
            ]
        );

        $workspace = Workspace::firstOrCreate(
            ['owner_id' => $user->id, 'name' => 'My Workspace'],
            ['slug' => 'my-workspace']
        );

        WorkspaceMember::firstOrCreate(
            ['workspace_id' => $workspace->id, 'user_id' => $user->id],
            ['role' => 'owner', 'joined_at' => now()]
        );

        $user->update(['current_workspace_id' => $workspace->id]);

        $project = Project::firstOrCreate(
            ['workspace_id' => $workspace->id, 'name' => 'Demo Project'],
            [
                'status'      => 'active',
                'priority'    => 'medium',
                'cover_color' => '#6366f1',
            ]
        );

        ProjectMember::firstOrCreate(
            ['project_id' => $project->id, 'user_id' => $user->id],
            ['role' => 'manager', 'added_by' => $user->id]
        );

        if (!Board::where('project_id', $project->id)->exists()) {
            $board = Board::create([
                'project_id' => $project->id,
                'name'       => 'Main Board',
                'is_default' => true,
                'order'      => 0,
            ]);

            $columns = [
                ['name' => 'Backlog',     'color' => '#94a3b8', 'order' => 0, 'auto_complete' => false],
                ['name' => 'To Do',       'color' => '#60a5fa', 'order' => 1, 'auto_complete' => false],
                ['name' => 'In Progress', 'color' => '#f59e0b', 'order' => 2, 'auto_complete' => false],
                ['name' => 'Review',      'color' => '#a78bfa', 'order' => 3, 'auto_complete' => false],
                ['name' => 'Done',        'color' => '#34d399', 'order' => 4, 'auto_complete' => true],
            ];

            foreach ($columns as $col) {
                BoardColumn::create(array_merge($col, ['board_id' => $board->id]));
            }
        }
    }
}
