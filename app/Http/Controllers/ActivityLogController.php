<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $module = trim((string) $request->query('module', ''));
        $actor = trim((string) $request->query('actor', ''));
        $date = trim((string) $request->query('date', ''));

        $logs = ActivityLog::with('user:id,name,username,role')
            ->when($q !== '', function ($query) use ($q): void {
                $query->where(function ($sub) use ($q): void {
                    $sub->where('description', 'like', "%{$q}%")
                        ->orWhere('actor_name', 'like', "%{$q}%")
                        ->orWhere('subject_label', 'like', "%{$q}%");
                });
            })
            ->when($module !== '', fn ($query) => $query->where('module', $module))
            ->when($actor !== '', fn ($query) => $query->where('actor_name', $actor))
            ->when($date !== '', fn ($query) => $query->whereDate('created_at', $date))
            ->latest('created_at')
            ->latest('id')
            ->paginate(40)
            ->withQueryString();

        $actors = ActivityLog::query()
            ->select('actor_name')
            ->distinct()
            ->orderBy('actor_name')
            ->pluck('actor_name');

        return view('activity_logs.index', [
            'logs' => $logs,
            'modules' => ActivityLog::MODULES,
            'actors' => $actors,
            'roles' => User::ROLES,
            'filters' => compact('q', 'module', 'actor', 'date'),
        ]);
    }
}
