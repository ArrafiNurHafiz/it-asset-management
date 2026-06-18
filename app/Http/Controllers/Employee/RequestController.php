<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAssetRequestRequest;
use App\Models\Asset;
use App\Models\AssetRequest;
use App\Models\Category;

class RequestController extends Controller
{
    public function index()
    {
        $requests = AssetRequest::where('user_id', auth()->id())
            ->with(['asset', 'category', 'approvedBy'])
            ->latest()
            ->paginate(10);

        return view('employee.requests.index', compact('requests'));
    }

    public function create()
    {
        $categories = Category::pluck('name', 'id');
        $assets = Asset::where('status', 'available')->pluck('name', 'id');

        return view('employee.requests.create', compact('categories', 'assets'));
    }

    public function store(StoreAssetRequestRequest $request)
    {
        AssetRequest::create([
            'user_id' => auth()->id(),
            'title' => $request->title,
            'description' => $request->description,
            'priority' => $request->priority,
            'asset_id' => $request->asset_id,
            'category_id' => $request->category_id,
            'status' => 'pending',
        ]);

        return redirect()->route('employee.requests.index')
            ->with('success', 'Asset request submitted successfully.');
    }

    public function show(AssetRequest $assetRequest)
    {
        if ($assetRequest->user_id !== auth()->id()) {
            abort(403);
        }

        $assetRequest->load(['user', 'asset', 'category', 'approvedBy', 'assignedAsset']);

        return view('employee.requests.show', compact('assetRequest'));
    }

    public function cancel(AssetRequest $assetRequest)
    {
        if ($assetRequest->user_id !== auth()->id() || $assetRequest->status !== 'pending') {
            abort(403);
        }

        $assetRequest->update(['status' => 'cancelled']);

        return redirect()->route('employee.requests.index')
            ->with('success', 'Request cancelled successfully.');
    }
}
