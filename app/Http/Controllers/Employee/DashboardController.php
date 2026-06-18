<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\AssetAssignment;
use App\Models\AssetRequest;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $assignedAssetsCount = AssetAssignment::where('user_id', $user->id)
            ->whereNull('returned_at')
            ->count();

        $pendingRequestsCount = AssetRequest::where('user_id', $user->id)
            ->where('status', 'pending')
            ->count();

        $recentRequests = AssetRequest::where('user_id', $user->id)
            ->with(['asset:id,name,asset_tag'])
            ->latest()
            ->take(5)
            ->get();

        $approvedRequestsCount = AssetRequest::where('user_id', $user->id)
            ->where('status', 'approved')
            ->count();

        $rejectedRequestsCount = AssetRequest::where('user_id', $user->id)
            ->where('status', 'rejected')
            ->count();

        return view('employee.dashboard.index', compact(
            'assignedAssetsCount',
            'pendingRequestsCount',
            'recentRequests',
            'approvedRequestsCount',
            'rejectedRequestsCount'
        ));
    }
}
