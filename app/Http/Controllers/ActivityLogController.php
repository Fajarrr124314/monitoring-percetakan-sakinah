<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Carbon\Carbon;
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

        $dateStart = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
            ? Carbon::createFromFormat('Y-m-d', $date, 'Asia/Jakarta')->startOfDay()
            : null;
        $dateEnd = $dateStart ? $dateStart->copy()->endOfDay() : null;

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
            ->when($dateStart && $dateEnd, fn ($query) => $query->where('created_at', '>=', $dateStart)->where('created_at', '<=', $dateEnd))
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
