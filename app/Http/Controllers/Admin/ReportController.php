<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Exports\AssetsExport;
use App\Exports\ActivitiesExport;
use App\Models\Category;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function index()
    {
        $categories = Category::pluck('name', 'id');

        return view('admin.reports.index', compact('categories'));
    }

    public function exportAssets()
    {
        $filters = request()->only(['category_id', 'status', 'date_from', 'date_to']);

        return Excel::download(new AssetsExport($filters), 'assets-report.xlsx');
    }

    public function exportAssetsPdf()
    {
        $filters = request()->only(['category_id', 'status', 'date_from', 'date_to']);

        $assets = \App\Models\Asset::query()
            ->with(['category', 'location', 'department', 'vendor'])
            ->when($filters['category_id'] ?? null, function ($query, $categoryId) {
                $query->where('category_id', $categoryId);
            })
            ->when($filters['status'] ?? null, function ($query, $status) {
                $query->where('status', $status);
            })
            ->when($filters['date_from'] ?? null, function ($query, $dateFrom) {
                $query->whereDate('purchase_date', '>=', $dateFrom);
            })
            ->when($filters['date_to'] ?? null, function ($query, $dateTo) {
                $query->whereDate('purchase_date', '<=', $dateTo);
            })
            ->get();

        $pdf = Pdf::loadView('admin.reports.assets-pdf', compact('assets'));

        return $pdf->download('assets-report.pdf');
    }

    public function exportActivities()
    {
        $filters = request()->only(['date_from', 'date_to']);

        return Excel::download(new ActivitiesExport($filters), 'activities-report.xlsx');
    }
}
