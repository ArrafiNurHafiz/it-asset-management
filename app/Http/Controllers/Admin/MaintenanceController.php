<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMaintenanceRequest;
use App\Http\Requests\UpdateMaintenanceRequest;
use App\Models\Asset;
use App\Models\Maintenance;
use App\Models\Vendor;
use App\Services\AssetStatusManager;
use Illuminate\Support\Facades\DB;

class MaintenanceController extends Controller
{
    public function index()
    {
        $maintenances = Maintenance::query()
            ->with(['asset', 'vendor'])
            ->when(request('search'), function ($query, $search) {
                $search = str_replace(['%', '_'], ['\\%', '\\_'], $search);
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                      ->orWhereHas('asset', function ($assetQuery) use ($search) {
                          $assetQuery->where('name', 'like', "%{$search}%");
                      });
                });
            })
            ->when(request('type'), function ($query, $type) {
                $query->where('type', $type);
            })
            ->when(request('status'), function ($query, $status) {
                $query->where('status', $status);
            })
            ->when(request('priority'), function ($query, $priority) {
                $query->where('priority', $priority);
            })
            ->when(request('date_from'), function ($query, $dateFrom) {
                $query->whereDate('maintenance_date', '>=', $dateFrom);
            })
            ->when(request('date_to'), function ($query, $dateTo) {
                $query->whereDate('maintenance_date', '<=', $dateTo);
            })
            ->latest()
            ->paginate(10);

        return view('admin.maintenances.index', compact('maintenances'));
    }

    public function create()
    {
        $assets = Asset::pluck('name', 'id');
        $vendors = Vendor::pluck('name', 'id');

        return view('admin.maintenances.create', compact('assets', 'vendors'));
    }

    public function store(StoreMaintenanceRequest $request)
    {
        $data = $request->validated();

        $maintenance = Maintenance::create($data);

        if ($maintenance->status === 'in_progress') {
            $statusManager = app(AssetStatusManager::class);

            DB::transaction(function () use ($maintenance, $statusManager) {
                $statusManager->transition($maintenance->asset, 'maintenance');
            });
        }

        return redirect()->route('admin.maintenances.index')
            ->with('success', 'Maintenance created successfully.');
    }

    public function show(Maintenance $maintenance)
    {
        $maintenance->load(['asset', 'vendor']);

        return view('admin.maintenances.show', compact('maintenance'));
    }

    public function edit(Maintenance $maintenance)
    {
        $assets = Asset::pluck('name', 'id');
        $vendors = Vendor::pluck('name', 'id');

        return view('admin.maintenances.edit', compact('maintenance', 'assets', 'vendors'));
    }

    public function update(UpdateMaintenanceRequest $request, Maintenance $maintenance)
    {
        $data = $request->validated();

        $maintenance->load('asset');
        $statusManager = app(AssetStatusManager::class);

        DB::transaction(function () use ($data, $maintenance, $statusManager) {
            $oldStatus = $maintenance->status;
            $maintenance->update($data);

            if ($data['status'] === 'in_progress' && $oldStatus !== 'in_progress') {
                $statusManager->transition($maintenance->asset, 'maintenance');
            }

            $terminalStatuses = ['completed', 'cancelled'];
            if (in_array($data['status'], $terminalStatuses) && !in_array($oldStatus, $terminalStatuses)) {
                $hasOtherActive = Maintenance::where('asset_id', $maintenance->asset_id)
                    ->where('id', '!=', $maintenance->id)
                    ->whereIn('status', ['scheduled', 'in_progress'])
                    ->exists();

                if (!$hasOtherActive) {
                    $statusManager->transition($maintenance->asset, 'available');
                }
            }
        });

        return redirect()->route('admin.maintenances.index')
            ->with('success', 'Maintenance updated successfully.');
    }

    public function destroy(Maintenance $maintenance)
    {
        $this->authorize('delete', $maintenance);

        $maintenance->delete();

        return redirect()->route('admin.maintenances.index')
            ->with('success', 'Maintenance deleted successfully.');
    }
}
