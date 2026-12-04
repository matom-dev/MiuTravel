<?php

namespace App\Services;

use App\Models\Agency;
use App\Models\BookTour;
use Illuminate\Database\Eloquent\Builder;

class BookingOwnershipReport
{
    public function applyFilter(Builder $query, ?string $owner): Builder
    {
        return match ($owner) {
            'agency' => $query->whereNotNull('agency_id'),
            'unassigned' => $query->whereNull('agency_id')->whereHas('tour', fn ($tour) => $tour->whereNotNull('agency_id')),
            'platform' => $query->whereNull('agency_id')->whereHas('tour', fn ($tour) => $tour->whereNull('agency_id')),
            null, '' => $query,
            default => $query->where('agency_id', (int) $owner),
        };
    }

    public function completed(): array
    {
        $query = BookTour::where('b_status', BookTour::STATUS_COMPLETED);
        $counts = (clone $query)->select('agency_id')->selectRaw('COUNT(*) AS total')->groupBy('agency_id')->get();
        $agencies = Agency::whereIn('id', $counts->pluck('agency_id')->filter())->get(['id', 'name'])->keyBy('id');
        $rows = $counts->whereNotNull('agency_id')->map(fn ($row) => [
            'agency_id' => (int) $row->agency_id,
            'name' => $agencies->get($row->agency_id)?->name ?? 'Đại lý #'.$row->agency_id,
            'count' => (int) $row->total,
        ])->sortBy('name')->values();
        $unassigned = $this->applyFilter(clone $query, 'unassigned')->count();
        $withoutAgency = (int) ($counts->firstWhere('agency_id', null)?->total ?? 0);

        return [
            'total' => (int) $counts->sum('total'),
            'agency_total' => (int) $rows->sum('count'),
            'unassigned' => $unassigned,
            'platform' => $withoutAgency - $unassigned,
            'agencies' => $rows,
        ];
    }
}
