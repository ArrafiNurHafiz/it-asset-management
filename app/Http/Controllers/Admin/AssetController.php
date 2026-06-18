<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAssetRequest;
use App\Http\Requests\UpdateAssetRequest;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Department;
use App\Models\Location;
use App\Models\Vendor;
use App\Services\AssetTagGenerator;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class AssetController extends Controller
{
    public function index()
    {
        $assets = Asset::query()
            ->with(['category', 'location', 'department'])
            ->when(request('search'), function ($query, $search) {
                $search = str_replace(['%', '_'], ['\\%', '\\_'], $search);
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('asset_tag', 'like', "%{$search}%")
                      ->orWhere('model', 'like', "%{$search}%")
                      ->orWhere('serial_number', 'like', "%{$search}%");
                });
            })
            ->when(request('status'), function ($query, $status) {
                $query->where('status', $status);
            })
            ->when(request('category_id'), function ($query, $categoryId) {
                $query->where('category_id', $categoryId);
            })
            ->when(request('location_id'), function ($query, $locationId) {
                $query->where('location_id', $locationId);
            })
            ->when(request('department_id'), function ($query, $departmentId) {
                $query->where('department_id', $departmentId);
            })
            ->paginate(10);

        $categories = Category::pluck('name', 'id');
        $locations = Location::pluck('name', 'id');
        $departments = Department::pluck('name', 'id');

        return view('admin.assets.index', compact('assets', 'categories', 'locations', 'departments'));
    }

    public function create()
    {
        $categories = Category::pluck('name', 'id');
        $locations = Location::pluck('name', 'id');
        $departments = Department::pluck('name', 'id');
        $vendors = Vendor::pluck('name', 'id');

        return view('admin.assets.create', compact('categories', 'locations', 'departments', 'vendors'));
    }

    public function store(StoreAssetRequest $request)
    {
        $data = $request->validated();

        $tagGenerator = app(AssetTagGenerator::class);
        $assetTag = $tagGenerator->generate();
        $data['asset_tag'] = $assetTag;

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('assets/photos', 'public');
        }

        $qrCodeSvg = QrCode::format('svg')
            ->size(200)
            ->errorCorrection('M')
            ->generate($assetTag);

        $qrPath = 'assets/qrcodes/' . $assetTag . '.svg';
        Storage::disk('public')->put($qrPath, $qrCodeSvg);
        $data['qr_code'] = $qrPath;

        Asset::create($data);

        return redirect()->route('admin.assets.index')
            ->with('success', 'Asset created successfully.');
    }

    public function show(Asset $asset)
    {
        $asset->load(['category', 'location', 'department', 'vendor']);

        return view('admin.assets.show', compact('asset'));
    }

    public function edit(Asset $asset)
    {
        $categories = Category::pluck('name', 'id');
        $locations = Location::pluck('name', 'id');
        $departments = Department::pluck('name', 'id');
        $vendors = Vendor::pluck('name', 'id');

        return view('admin.assets.edit', compact('asset', 'categories', 'locations', 'departments', 'vendors'));
    }

    public function update(UpdateAssetRequest $request, Asset $asset)
    {
        $data = $request->validated();

        if ($request->hasFile('photo')) {
            if ($asset->photo) {
                Storage::disk('public')->delete($asset->photo);
            }
            $data['photo'] = $request->file('photo')->store('assets/photos', 'public');
        }

        $asset->update($data);

        return redirect()->route('admin.assets.index')
            ->with('success', 'Asset updated successfully.');
    }

    public function destroy(Asset $asset)
    {
        $this->authorize('delete', $asset);

        $asset->delete();

        return redirect()->route('admin.assets.index')
            ->with('success', 'Asset deleted successfully.');
    }

    public function downloadQr(Asset $asset)
    {
        if (!$asset->qr_code || !Storage::disk('public')->exists($asset->qr_code)) {
            abort(404);
        }

        return Storage::disk('public')->download($asset->qr_code, $asset->asset_tag . '_qr.svg');
    }
}
