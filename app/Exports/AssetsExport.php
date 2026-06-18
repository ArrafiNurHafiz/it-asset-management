<?php

namespace App\Exports;

use App\Models\Asset;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class AssetsExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    protected $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function collection()
    {
        return Asset::query()
            ->with(['category', 'location', 'department', 'vendor'])
            ->when($this->filters['category_id'] ?? null, function ($query, $categoryId) {
                $query->where('category_id', $categoryId);
            })
            ->when($this->filters['status'] ?? null, function ($query, $status) {
                $query->where('status', $status);
            })
            ->when($this->filters['date_from'] ?? null, function ($query, $dateFrom) {
                $query->whereDate('purchase_date', '>=', $dateFrom);
            })
            ->when($this->filters['date_to'] ?? null, function ($query, $dateTo) {
                $query->whereDate('purchase_date', '<=', $dateTo);
            })
            ->get();
    }

    public function headings(): array
    {
        return [
            'Asset Tag',
            'Name',
            'Model',
            'Serial Number',
            'Category',
            'Location',
            'Department',
            'Vendor',
            'Purchase Date',
            'Purchase Price',
            'Warranty Expiry',
            'Status',
        ];
    }

    public function map($asset): array
    {
        return [
            $asset->asset_tag,
            $asset->name,
            $asset->model,
            $asset->serial_number,
            $asset->category?->name ?? '-',
            $asset->location?->name ?? '-',
            $asset->department?->name ?? '-',
            $asset->vendor?->name ?? '-',
            $asset->purchase_date?->format('d/m/Y') ?? '-',
            $asset->purchase_price ? 'Rp ' . number_format($asset->purchase_price, 0, ',', '.') : '-',
            $asset->warranty_expiry?->format('d/m/Y') ?? '-',
            ucfirst($asset->status),
        ];
    }
}
