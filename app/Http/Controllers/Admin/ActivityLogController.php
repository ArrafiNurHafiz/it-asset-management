<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Spatie\Activitylog\Models\Activity;

class ActivityLogController extends Controller
{
    public function index()
    {
        $query = Activity::query()->with('causer');

        if ($search = request('search')) {
            $searchEscaped = str_replace(['%', '_'], ['\\%', '\\_'], $search);
            $query->where(function ($q) use ($searchEscaped) {
                $q->where('description', 'like', "%{$searchEscaped}%")
                  ->orWhere('subject_type', 'like', "%{$searchEscaped}%")
                  ->orWhere('properties', 'like', "%{$searchEscaped}%");
            });
        }

        $query->when(request('log_name'), function ($q, $logName) {
            $q->where('log_name', $logName);
        });

        $query->when(request('causer_id'), function ($q, $causerId) {
            $q->where('causer_id', $causerId);
        });

        $query->when(request('date_from'), function ($q, $dateFrom) {
            $q->whereDate('created_at', '>=', $dateFrom);
        });

        $query->when(request('date_to'), function ($q, $dateTo) {
            $q->whereDate('created_at', '<=', $dateTo);
        });

        $activities = $query->latest()->paginate(20);

        $logNames = Activity::distinct()->pluck('log_name')->filter()->values();
        $users = User::pluck('name', 'id');

        return view('admin.activity-logs.index', compact('activities', 'logNames', 'users'));
    }
}
