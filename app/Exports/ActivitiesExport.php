<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Spatie\Activitylog\Models\Activity;

class ActivitiesExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    protected $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function collection()
    {
        return Activity::query()
            ->with('causer')
            ->when($this->filters['date_from'] ?? null, function ($query, $dateFrom) {
                $query->whereDate('created_at', '>=', $dateFrom);
            })
            ->when($this->filters['date_to'] ?? null, function ($query, $dateTo) {
                $query->whereDate('created_at', '<=', $dateTo);
            })
            ->latest()
            ->get();
    }

    public function headings(): array
    {
        return [
            'Date',
            'User',
            'Description',
            'Subject Type',
            'Subject ID',
            'Properties',
        ];
    }

    public function map($activity): array
    {
        return [
            $activity->created_at->format('d/m/Y H:i'),
            $activity->causer?->name ?? 'System',
            $activity->description,
            class_basename($activity->subject_type ?? 'N/A'),
            $activity->subject_id ?? '-',
            $activity->properties ? $activity->properties->toJson() : '-',
        ];
    }
}
