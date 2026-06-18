<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AssetRequest;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $department = $user->managedDepartment;

        if ($department) {
            $departmentUserIds = $department->users()->pluck('id');

            $totalAssetsInDept = Asset::where('department_id', $department->id)->count();

            $pendingRequests = AssetRequest::whereIn('user_id', $departmentUserIds)
                ->where('status', 'pending')
                ->count();

            $approvedRequests = AssetRequest::where('approved_by', $user->id)
                ->where('status', 'approved')
                ->count();

            $recentRequests = AssetRequest::whereIn('user_id', $departmentUserIds)
                ->with(['user:id,name', 'asset:id,name,asset_tag'])
                ->latest()
                ->take(5)
                ->get();
        } else {
            $totalAssetsInDept = 0;
            $pendingRequests = 0;
            $approvedRequests = 0;
            $recentRequests = collect();
        }

        return view('manager.dashboard.index', compact(
            'totalAssetsInDept',
            'pendingRequests',
            'approvedRequests',
            'recentRequests'
        ));
    }
}
