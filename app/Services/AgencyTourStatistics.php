<?php

namespace App\Services;

use App\Models\BookTour;
use App\Models\TourSchedule;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;

class AgencyTourStatistics
{
    private const GUESTS_SQL = 'COALESCE(b_number_adults, 0) + COALESCE(b_number_children, 0) + COALESCE(b_number_child6, 0) + COALESCE(b_number_child2, 0)';

    public function build(int $agencyId, array $filters, Builder $rankingQuery, Builder $revenueQuery, Collection $tours): array
    {
        $tourLookup = $tours->keyBy('id');
        $topTours = $rankingQuery->select('b_tour_id')
            ->selectRaw('COUNT(*) AS bookings_count, SUM('.self::GUESTS_SQL.') AS guests_count')
            ->groupBy('b_tour_id')->orderByDesc('bookings_count')->orderByDesc('guests_count')->orderBy('b_tour_id')
            ->limit(5)->get()->map(fn ($row) => [
                'tour_id' => $row->b_tour_id,
                'title' => $tourLookup->get($row->b_tour_id)?->t_title ?? 'Tour không còn tồn tại',
                'managed' => (int) $tourLookup->get($row->b_tour_id)?->agency_id === $agencyId,
                'bookings' => (int) $row->bookings_count,
                'guests' => (int) $row->guests_count,
            ]);

        $paidByTour = $this->paidBookings($revenueQuery, $filters)->groupBy('b_tour_id');
        $managedTours = $tours->filter(fn ($tour) => (int) $tour->agency_id === $agencyId
            && (empty($filters['tour_id']) || (int) $tour->id === (int) $filters['tour_id'])
            && (empty($filters['schedule_id']) || $tour->schedules->contains('id', (int) $filters['schedule_id'])));
        // Current tours also show zero revenue; historical orders keep their original owner.
        $tourRevenues = $managedTours->pluck('id')->merge($paidByTour->keys())->unique()->map(function ($id) use ($paidByTour, $tourLookup, $agencyId) {
            $bookings = $paidByTour->get($id, collect());
            $revenue = $bookings->sum(fn ($booking) => $booking->total_price);
            $commission = $bookings->sum(fn ($booking) => round($booking->total_price * $booking->commission_basis_points / 10000));

            return [
                'tour_id' => $id,
                'title' => $tourLookup->get($id)?->t_title ?? 'Tour không còn tồn tại',
                'managed' => (int) $tourLookup->get($id)?->agency_id === $agencyId,
                'bookings' => $bookings->count(),
                'revenue' => $revenue,
                'commission' => $commission,
                'net' => $revenue - $commission,
            ];
        })->sort(fn ($a, $b) => ($b['revenue'] <=> $a['revenue']) ?: ($a['tour_id'] <=> $b['tour_id']))->values();
        $tourRevenueTotals = collect(['bookings', 'revenue', 'commission', 'net'])
            ->mapWithKeys(fn ($key) => [$key => $tourRevenues->sum($key)])->all();
        $page = Paginator::resolveCurrentPage('tour_revenue_page');
        $tourRevenues = (new LengthAwarePaginator($tourRevenues->forPage($page, 8)->values(), $tourRevenues->count(), 8, $page, [
            'path' => route('agency.dashboard'), 'pageName' => 'tour_revenue_page',
        ]))->withQueryString()->fragment('agency-tour-revenues');

        $upcomingStart = today();
        $upcomingEnd = today()->addDays(6);
        $departureBookings = BookTour::where('agency_id', $agencyId)->reservingSeats()
            ->whereIn('b_status', [BookTour::STATUS_CONFIRMED, BookTour::STATUS_PAID])
            ->select('b_tour_schedule_id')
            ->selectRaw('COUNT(*) AS bookings_count, SUM('.self::GUESTS_SQL.') AS guests_count')
            ->groupBy('b_tour_schedule_id');
        $upcomingDepartures = TourSchedule::query()
            ->joinSub($departureBookings, 'departure_bookings', fn ($join) => $join->on('tour_schedules.id', '=', 'departure_bookings.b_tour_schedule_id'))
            ->whereHas('tour', fn ($query) => $query->where('agency_id', $agencyId))
            ->whereDate('ts_start_date', '>=', $upcomingStart)->whereDate('ts_start_date', '<=', $upcomingEnd)
            ->when(!empty($filters['tour_id']), fn ($query) => $query->where('ts_tour_id', $filters['tour_id']))
            ->when(!empty($filters['schedule_id']), fn ($query) => $query->where('tour_schedules.id', $filters['schedule_id']))
            ->with('tour:id,t_title,agency_id')
            ->select('tour_schedules.*', 'departure_bookings.bookings_count', 'departure_bookings.guests_count')
            ->orderBy('ts_start_date')->orderBy('tour_schedules.id')
            ->paginate(5, ['*'], 'departures_page')->withQueryString()->fragment('agency-upcoming-departures');

        return compact('topTours', 'tourRevenues', 'tourRevenueTotals', 'upcomingDepartures', 'upcomingStart', 'upcomingEnd');
    }

    private function paidBookings(Builder $query, array $filters): Collection
    {
        $from = empty($filters['from']) ? null : CarbonImmutable::parse($filters['from'])->toDateString();
        $to = empty($filters['to']) ? null : CarbonImmutable::parse($filters['to'])->toDateString();

        return $query->where('b_status', '!=', BookTour::STATUS_CANCELLED)
            ->with(['transactions', 'vnpayPayments' => fn ($q) => $q->where('status', 'paid'),
                'statusHistories' => fn ($q) => $q->where(function ($q) {
                    $q->where('new_status', BookTour::STATUS_PAID)->orWhere('old_status', BookTour::STATUS_PAID);
                })->orderBy('created_at')->orderBy('id'),
            ])->get()->filter(function (BookTour $booking) use ($filters, $from, $to) {
                $paidAt = $this->paidAt($booking);

                return $paidAt
                    && ($from === null || $paidAt->toDateString() >= $from)
                    && ($to === null || $paidAt->toDateString() <= $to)
                    && (empty($filters['year']) || $paidAt->year === (int) $filters['year'])
                    && (empty($filters['month']) || $paidAt->month === (int) $filters['month']);
            });
    }

    private function paidAt(BookTour $booking): ?CarbonInterface
    {
        // A receipt can be a deposit. Recognize the order when all payments cover its snapshot price.
        $payments = $booking->transactions->map(fn ($entry) => [
            'at' => $entry->occurred_at,
            'amount' => $entry->type === 'receipt' ? (int) $entry->amount : -(int) $entry->amount,
        ])->concat($booking->vnpayPayments->map(fn ($payment) => [
            'at' => $payment->updated_at,
            'amount' => $payment->amount,
        ]))->sortBy('at');
        $collected = 0;
        foreach ($payments as $payment) {
            $collected += $payment['amount'];
            if ($booking->total_price > 0 && $collected >= $booking->total_price) {
                return $payment['at'];
            }
        }

        // Retain paid legacy orders even if their ledger was not imported. Completion alone is not payment.
        return $booking->statusHistories->first()?->created_at
            ?? ((int) $booking->b_status === BookTour::STATUS_PAID ? $booking->updated_at : null);
    }
}
