<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AssetRequest;
use App\Models\Department;

class RequestController extends Controller
{
    public function index()
    {
        $requests = AssetRequest::with(['user.department', 'asset', 'category', 'approvedBy'])
            ->when(request('status'), function ($query, $status) {
                $query->where('status', $status);
            })
            ->when(request('priority'), function ($query, $priority) {
                $query->where('priority', $priority);
            })
            ->when(request('department_id'), function ($query, $departmentId) {
                $query->whereHas('user', function ($q) use ($departmentId) {
                    $q->where('department_id', $departmentId);
                });
            })
            ->latest()
            ->paginate(10);

        $departments = Department::pluck('name', 'id');

        return view('admin.requests.index', compact('requests', 'departments'));
    }

    public function show(AssetRequest $assetRequest)
    {
        $assetRequest->load(['user.department', 'asset', 'category', 'approvedBy', 'assignedAsset']);

        return view('admin.requests.show', compact('assetRequest'));
    }
}
