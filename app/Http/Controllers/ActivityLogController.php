<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ActivityLogController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->toString();
        $action = $request->string('action')->toString();
        $userId = $request->input('user_id');

        $logs = ActivityLog::with('user:id,name,role')
            ->when($search !== '', fn ($q) => $q->where('description', 'like', "%{$search}%"))
            ->when($action !== '', fn ($q) => $q->where('action', 'like', "{$action}%"))
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('ActivityLogs/Index', [
            'logs' => $logs,
            'users' => User::orderBy('name')->get(['id', 'name', 'role']),
            'filters' => [
                'search' => $search,
                'action' => $action,
                'user_id' => $userId,
            ],
        ]);
    }
}
