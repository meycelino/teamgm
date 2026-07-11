<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $tasks = Task::where('assigned_to', $user->id)
            ->whereNotNull('due_date')
            ->whereNotIn('status', ['cancelled'])
            ->with(['project:id,name,cover_color'])
            ->get(['id', 'title', 'due_date', 'start_date', 'status', 'priority', 'project_id']);

        return Inertia::render('Calendar', [
            'tasks' => $tasks,
            'year'  => (int) $request->get('year', now()->year),
            'month' => (int) $request->get('month', now()->month),
        ]);
    }
}
