<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAssignmentRequest;
use App\Http\Requests\UpdateAssignmentRequest;
use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\User;
use App\Services\AssetStatusManager;
use Illuminate\Support\Facades\DB;

class AssignmentController extends Controller
{
    public function index()
    {
        $assignments = AssetAssignment::query()
            ->with(['asset', 'assignedUser', 'assignedBy'])
            ->when(request('search'), function ($query, $search) {
                $search = str_replace(['%', '_'], ['\\%', '\\_'], $search);
                $query->where(function ($q) use ($search) {
                    $q->whereHas('asset', function ($assetQuery) use ($search) {
                        $assetQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('asset_tag', 'like', "%{$search}%");
                    })->orWhereHas('assignedUser', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%");
                    });
                });
            })
            ->when(request('status'), function ($query, $status) {
                if ($status === 'active') {
                    $query->whereNull('returned_at');
                } elseif ($status === 'returned') {
                    $query->whereNotNull('returned_at');
                }
            })
            ->latest()
            ->paginate(10);

        return view('admin.assignments.index', compact('assignments'));
    }

    public function create()
    {
        $assets = Asset::where('status', 'available')->pluck('name', 'id');
        $users = User::all()->pluck('name', 'id');

        return view('admin.assignments.create', compact('assets', 'users'));
    }

    public function store(StoreAssignmentRequest $request)
    {
        $data = $request->validated();

        $asset = Asset::findOrFail($data['asset_id']);

        $statusManager = app(AssetStatusManager::class);

        DB::transaction(function () use ($data, $asset, $statusManager) {
            $statusManager->transition($asset, 'assigned');

            AssetAssignment::create([
                'asset_id' => $asset->id,
                'user_id' => $data['user_id'],
                'assigned_by' => auth()->id(),
                'assigned_at' => now(),
                'expected_return_at' => $data['expected_return_at'] ?? null,
                'condition_on_assign' => $data['condition_on_assign'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);
        });

        return redirect()->route('admin.assignments.index')
            ->with('success', 'Asset assigned successfully.');
    }

    public function show(AssetAssignment $assignment)
    {
        $assignment->load(['asset', 'assignedUser', 'assignedBy']);

        return view('admin.assignments.show', compact('assignment'));
    }

    public function edit(AssetAssignment $assignment)
    {
        $assignment->load(['asset', 'assignedUser']);
        $assets = Asset::pluck('name', 'id');
        $users = User::pluck('name', 'id');

        return view('admin.assignments.edit', compact('assignment', 'assets', 'users'));
    }

    public function update(UpdateAssignmentRequest $request, AssetAssignment $assignment)
    {
        $data = $request->validated();

        $assignment->update($data);

        return redirect()->route('admin.assignments.index')
            ->with('success', 'Assignment updated successfully.');
    }

    public function destroy(AssetAssignment $assignment)
    {
        $this->authorize('delete', $assignment);

        $assignment->delete();

        return redirect()->route('admin.assignments.index')
            ->with('success', 'Assignment deleted successfully.');
    }

    public function returnAsset(AssetAssignment $assignment)
    {
        if ($assignment->returned_at) {
            return redirect()->back()
                ->withErrors('This asset has already been returned.');
        }

        $asset = $assignment->asset;
        $statusManager = app(AssetStatusManager::class);

        DB::transaction(function () use ($assignment, $asset, $statusManager) {
            $assignment->update([
                'returned_at' => now(),
                'condition_on_return' => request('condition_on_return'),
            ]);

            $statusManager->transition($asset, 'available');
        });

        return redirect()->route('admin.assignments.index')
            ->with('success', 'Asset returned successfully.');
    }
}
