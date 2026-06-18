<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLicenseRequest;
use App\Http\Requests\UpdateLicenseRequest;
use App\Models\Category;
use App\Models\LicenseAssignment;
use App\Models\SoftwareLicense;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LicenseController extends Controller
{
    public function index()
    {
        $licenses = SoftwareLicense::query()
            ->with(['vendor', 'category'])
            ->when(request('search'), function ($query, $search) {
                $search = str_replace(['%', '_'], ['\\%', '\\_'], $search);
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%");
                });
            })
            ->when(request('status'), function ($query, $status) {
                $query->where('status', $status);
            })
            ->when(request('license_type'), function ($query, $type) {
                $query->where('license_type', $type);
            })
            ->when(request('vendor_id'), function ($query, $vendorId) {
                $query->where('vendor_id', $vendorId);
            })
            ->paginate(10);

        $vendors = Vendor::pluck('name', 'id');
        $categories = Category::pluck('name', 'id');

        return view('admin.licenses.index', compact('licenses', 'vendors', 'categories'));
    }

    public function create()
    {
        $vendors = Vendor::pluck('name', 'id');
        $categories = Category::pluck('name', 'id');

        return view('admin.licenses.create', compact('vendors', 'categories'));
    }

    public function store(StoreLicenseRequest $request)
    {
        SoftwareLicense::create($request->validated());

        return redirect()->route('admin.licenses.index')
            ->with('success', 'License created successfully.');
    }

    public function show(SoftwareLicense $license)
    {
        $license->load(['vendor', 'category', 'licenseAssignments.user', 'licenseAssignments.assignedBy']);

        return view('admin.licenses.show', compact('license'));
    }

    public function edit(SoftwareLicense $license)
    {
        $vendors = Vendor::pluck('name', 'id');
        $categories = Category::pluck('name', 'id');

        return view('admin.licenses.edit', compact('license', 'vendors', 'categories'));
    }

    public function update(UpdateLicenseRequest $request, SoftwareLicense $license)
    {
        $license->update($request->validated());

        return redirect()->route('admin.licenses.index')
            ->with('success', 'License updated successfully.');
    }

    public function destroy(SoftwareLicense $license)
    {
        $this->authorize('delete', $license);

        $license->delete();

        return redirect()->route('admin.licenses.index')
            ->with('success', 'License deleted successfully.');
    }

    public function assignUser(Request $request, SoftwareLicense $license)
    {
        $request->validate([
            'user_id' => ['required', 'exists:users,id'],
        ]);

        if ($license->used_seats >= $license->seats) {
            return redirect()->back()
                ->withErrors(['user_id' => 'No available seats for this license.']);
        }

        DB::transaction(function () use ($request, $license) {
            LicenseAssignment::create([
                'software_license_id' => $license->id,
                'user_id' => $request->user_id,
                'assigned_by' => auth()->id(),
                'assigned_at' => now(),
                'notes' => $request->notes,
            ]);

            $license->increment('used_seats');
        });

        return redirect()->route('admin.licenses.show', $license)
            ->with('success', 'User assigned to license successfully.');
    }

    public function revokeUser(SoftwareLicense $license, LicenseAssignment $assignment)
    {
        DB::transaction(function () use ($license, $assignment) {
            $assignment->delete();
            $license->decrement('used_seats');
        });

        return redirect()->route('admin.licenses.show', $license)
            ->with('success', 'License assignment revoked successfully.');
    }
}
