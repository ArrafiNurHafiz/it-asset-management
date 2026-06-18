<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Http\Requests\ApproveRejectRequestRequest;
use App\Models\AssetRequest;

class RequestApprovalController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $departmentIds = [$user->department_id];
        if ($user->managedDepartment) {
            $departmentIds[] = $user->managedDepartment->id;
        }

        $requests = AssetRequest::where('status', 'pending')
            ->whereHas('user', function ($query) use ($departmentIds) {
                $query->whereIn('department_id', array_filter($departmentIds));
            })
            ->with(['user', 'asset', 'category'])
            ->latest()
            ->paginate(10);

        return view('manager.requests.index', compact('requests'));
    }

    public function show(AssetRequest $assetRequest)
    {
        $this->authorize('approve', $assetRequest);

        $assetRequest->load(['user', 'asset', 'category', 'approvedBy', 'assignedAsset']);

        $availableAssets = \App\Models\Asset::where('status', 'available')->pluck('name', 'id');

        return view('manager.requests.show', compact('assetRequest', 'availableAssets'));
    }

    public function approve(ApproveRejectRequestRequest $request, AssetRequest $assetRequest)
    {
        $this->authorize('approve', $assetRequest);

        $data = [
            'status' => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ];

        if ($request->filled('assigned_asset_id')) {
            $data['assigned_asset_id'] = $request->assigned_asset_id;
        }

        $assetRequest->update($data);

        return redirect()->route('manager.requests.index')
            ->with('success', 'Request approved successfully.');
    }

    public function reject(ApproveRejectRequestRequest $request, AssetRequest $assetRequest)
    {
        $this->authorize('reject', $assetRequest);

        $assetRequest->update([
            'status' => 'rejected',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'rejection_reason' => $request->rejection_reason,
        ]);

        return redirect()->route('manager.requests.index')
            ->with('success', 'Request rejected.');
    }
}
