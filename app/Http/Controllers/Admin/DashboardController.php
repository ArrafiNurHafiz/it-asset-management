<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AssetRequest;
use App\Models\Maintenance;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $totalAssets = Asset::count();
        $availableAssets = Asset::where('status', 'available')->count();
        $assignedAssets = Asset::where('status', 'assigned')->count();
        $maintenanceAssets = Asset::where('status', 'maintenance')->count();
        $retiredAssets = Asset::where('status', 'retired')->count();

        $assetsByCategory = Asset::selectRaw('category_id, count(*) as total')
            ->with('category:id,name')
            ->groupBy('category_id')
            ->get()
            ->mapWithKeys(fn($item) => [$item->category?->name ?? 'Uncategorized' => $item->total]);

        $assetsByStatus = Asset::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $recentAssignments = AssetAssignment::with(['asset:id,name,asset_tag', 'assignedUser:id,name'])
            ->latest()
            ->take(5)
            ->get();

        $recentMaintenance = Maintenance::with(['asset:id,name,asset_tag'])
            ->latest()
            ->take(5)
            ->get();

        $pendingRequests = AssetRequest::where('status', 'pending')->count();

        $lowWarrantyAssets = Asset::whereNotNull('warranty_expiry')
            ->where('warranty_expiry', '<=', Carbon::now()->addDays(30))
            ->where('warranty_expiry', '>=', Carbon::now())
            ->count();

        return view('admin.dashboard.index', compact(
            'totalAssets',
            'availableAssets',
            'assignedAssets',
            'maintenanceAssets',
            'retiredAssets',
            'assetsByCategory',
            'assetsByStatus',
            'recentAssignments',
            'recentMaintenance',
            'pendingRequests',
            'lowWarrantyAssets'
        ));
    }
}
