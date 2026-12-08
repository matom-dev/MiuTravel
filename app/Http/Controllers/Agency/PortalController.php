<?php

namespace App\Http\Controllers\Agency;

use App\Http\Controllers\Controller;
use App\Models\AgencyTransaction;
use App\Models\BookingPassenger;
use App\Models\BookTour;
use App\Models\Location;
use App\Models\Tour;
use App\Models\TourSchedule;
use App\Models\TourGuide;
use App\Models\VnpayPayment;
use App\Services\BookingService;
use App\Services\AgencyTourStatistics;
use App\Services\MediaUploadService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class PortalController extends Controller
{
    private function tours(Request $r)
    {
        return Tour::where('agency_id', $r->attributes->get('agency')->id);
    }

    private function bookings(Request $r)
    {
        return BookTour::where('agency_id', $r->attributes->get('agency')->id);
    }

    private function bookingTours(Request $r)
    {
        return Tour::whereIn('id', $this->bookings($r)->select('b_tour_id'))
            ->orWhere('agency_id', $r->attributes->get('agency')->id)->with('schedules')->latest()->get();
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['agency' => $message]);
    }

    public function index(Request $r)
    {
        $filters = $r->validate(['chart_type' => 'nullable|in:collected,revenue', 'q' => 'nullable|string|max:100', 'tour_id' => 'nullable|integer', 'schedule_id' => 'nullable|integer', 'status' => 'nullable|integer|between:1,5', 'from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from', 'month' => 'nullable|integer|between:1,12', 'year' => 'nullable|integer|between:2000,2100', 'tour_revenue_page' => 'nullable|integer|min:1', 'departures_page' => 'nullable|integer|min:1']);
        $agency = $r->attributes->get('agency');
        $tours = $this->bookingTours($r);
        $query = $this->bookings($r);
        if ($r->filled('tour_id')) {
            $query->where('b_tour_id', $filters['tour_id']);
        }
        if ($r->filled('schedule_id')) {
            $query->where('b_tour_schedule_id', $filters['schedule_id']);
        }
        if ($r->filled('status')) {
            $query->where('b_status', $filters['status']);
        }
        if ($r->filled('q')) {
            $query->where(function ($q) use ($filters) {
                foreach (['b_code', 'b_name', 'b_email', 'b_phone'] as $field) {
                    $q->orWhere($field, 'like', '%'.$filters['q'].'%');
                }
            });
        }
        $dated = function ($q, $column) use ($r, $filters) {
            if ($r->filled('from')) {
                $q->whereDate($column, '>=', $filters['from']);
            }
            if ($r->filled('to')) {
                $q->whereDate($column, '<=', $filters['to']);
            }
            if ($r->filled('year')) {
                $q->whereYear($column, $filters['year']);
            }
            if ($r->filled('month')) {
                $q->whereMonth($column, $filters['month']);
            }

            return $q;
        };
        $rows = $dated(clone $query, 'created_at')->get();
        $ids = (clone $query)->select('id');
        $transactions = $dated(AgencyTransaction::whereIn('book_tour_id', clone $ids), 'occurred_at')->get();
        $onlinePayments = $dated(VnpayPayment::whereIn('book_tour_id', clone $ids)->where('status', 'paid'), 'updated_at')->get();
        $online = $onlinePayments->sum('amount');
        $recognized = $dated((clone $query)->where('b_status', BookTour::STATUS_COMPLETED)->whereNotNull('revenue_recognized_at'), 'revenue_recognized_at')->get();
        $revenue = $recognized->sum(fn ($b) => $b->total_price);
        $commission = $recognized->sum(fn ($b) => round($b->total_price * $b->commission_basis_points / 10000));
        $metrics = ['Lượt đăng ký' => $rows->count(), 'Hành khách' => $rows->sum('total_guests'), 'Chờ xử lý' => $rows->where('b_status', BookTour::STATUS_PENDING)->count(), 'Đã xác nhận' => $rows->where('b_status', BookTour::STATUS_CONFIRMED)->count(), 'Đã thanh toán' => $rows->where('b_status', BookTour::STATUS_PAID)->count(), 'Hoàn tất' => $rows->where('b_status', BookTour::STATUS_COMPLETED)->count(), 'Đã hủy' => $rows->where('b_status', BookTour::STATUS_CANCELLED)->count(), 'Giá trị đặt tour' => $rows->where('b_status', '!=', 5)->sum('total_price'), 'Tiền đã thu' => $transactions->where('type', 'receipt')->sum('amount') + $online, 'Tiền đã hoàn' => $transactions->where('type', 'refund')->sum('amount'), 'Doanh thu ghi nhận' => $revenue, 'Phí nền tảng' => $commission, 'Đại lý được hưởng' => $revenue - $commission];
        $metrics['Thực thu ròng'] = $metrics['Tiền đã thu'] - $metrics['Tiền đã hoàn'];
        $chartYear = (int) ($filters['year'] ?? now()->year);
        $monthlyRevenue = array_fill(1, 12, 0);
        $monthlyCommission = array_fill(1, 12, 0);
        foreach ($recognized as $booking) {
            $recognizedAt = \Carbon\Carbon::parse($booking->revenue_recognized_at);
            if ($recognizedAt->year !== $chartYear) {
                continue;
            }
            $month = $recognizedAt->month;
            $monthlyRevenue[$month] += $booking->total_price;
            $monthlyCommission[$month] += round($booking->total_price * $booking->commission_basis_points / 10000);
        }
        $revenueChart = [
            'year' => $chartYear,
            'labels' => array_map(fn ($month) => 'T'.$month, range(1, 12)),
            'revenue' => array_values($monthlyRevenue),
            'commission' => array_values($monthlyCommission),
            'net' => array_values(array_map(fn ($month) => $monthlyRevenue[$month] - $monthlyCommission[$month], range(1, 12))),
        ];
        $monthlyCollected = array_fill(1, 12, 0);
        $monthlyRefunded = array_fill(1, 12, 0);
        foreach ($transactions as $transaction) {
            $date = \Carbon\Carbon::parse($transaction->occurred_at);
            if ($date->year !== $chartYear) continue;
            if ($transaction->type === 'receipt') $monthlyCollected[$date->month] += $transaction->amount;
            if ($transaction->type === 'refund') $monthlyRefunded[$date->month] += $transaction->amount;
        }
        foreach ($onlinePayments as $payment) {
            $date = \Carbon\Carbon::parse($payment->updated_at);
            if ($date->year === $chartYear) $monthlyCollected[$date->month] += $payment->amount;
        }
        $revenueChart['collected'] = array_values($monthlyCollected);
        $revenueChart['refunded'] = array_values($monthlyRefunded);
        $revenueChart['cash_net'] = array_values(array_map(fn ($month) => $monthlyCollected[$month] - $monthlyRefunded[$month], range(1, 12)));
        $revenueChart['type'] = $filters['chart_type'] ?? 'collected';
        $chartColumns = $revenueChart['type'] === 'collected'
            ? ['collected'=>'Tiền đã thu', 'refunded'=>'Tiền đã hoàn', 'cash_net'=>'Thực thu ròng']
            : ['revenue'=>'Doanh thu ghi nhận', 'commission'=>'Phí nền tảng', 'net'=>'Đại lý được hưởng'];
        $chartHasData = collect(array_keys($chartColumns))->contains(fn ($key) => collect($revenueChart[$key])->contains(fn ($value) => $value != 0));
        $dailyChart = $this->dailyRevenueChart($filters, $chartYear, $recognized, $transactions, $onlinePayments);
        $dailyChartHasData = collect(array_keys($chartColumns))->contains(fn ($key) => collect($dailyChart[$key])->contains(fn ($value) => $value != 0));
        $tourStatistics = app(AgencyTourStatistics::class)->build(
            $agency->id, $filters, $dated((clone $query)->reservingSeats(), 'created_at'), clone $query, $tours
        );

        return response()->view('admin.agency.reports', compact('agency', 'tours', 'metrics', 'revenueChart', 'chartColumns', 'chartHasData', 'dailyChart', 'dailyChartHasData', 'tourStatistics'))
            ->header('Cache-Control', 'private, no-store');
    }

    private function dailyRevenueChart(array $filters, int $year, Collection $recognized, Collection $transactions, Collection $onlinePayments): array
    {
        // Keep daily points inside the monthly chart's year, including for cross-year date filters.
        $start = CarbonImmutable::create($year, (int) ($filters['month'] ?? now()->month), 1)->startOfDay();
        $end = $start->endOfMonth();
        if (empty($filters['month']) && (!empty($filters['from']) || !empty($filters['to']))) {
            $start = $start->startOfYear();
            $end = $start->endOfYear();
        }
        if (!empty($filters['from'])) {
            $start = $start->max(CarbonImmutable::parse($filters['from'])->startOfDay());
        }
        if (!empty($filters['to'])) {
            $end = $end->min(CarbonImmutable::parse($filters['to'])->endOfDay());
        }

        $days = [];
        $labels = [];
        $dateLabels = [];
        for ($day = $start; $day->lte($end); $day = $day->addDay()) {
            $days[$day->toDateString()] = 0;
            $labels[] = $day->format('d');
            $dateLabels[] = $day->format('d/m/Y');
        }
        $series = array_fill_keys(['revenue', 'commission', 'net', 'collected', 'refunded', 'cash_net'], $days);
        foreach ($recognized as $booking) {
            $date = CarbonImmutable::parse($booking->revenue_recognized_at)->toDateString();
            if (!isset($days[$date])) continue;
            $series['revenue'][$date] += $booking->total_price;
            $series['commission'][$date] += round($booking->total_price * $booking->commission_basis_points / 10000);
        }
        foreach ($transactions as $transaction) {
            $date = CarbonImmutable::parse($transaction->occurred_at)->toDateString();
            if (!isset($days[$date])) continue;
            if ($transaction->type === 'receipt') $series['collected'][$date] += $transaction->amount;
            if ($transaction->type === 'refund') $series['refunded'][$date] += $transaction->amount;
        }
        foreach ($onlinePayments as $payment) {
            $date = CarbonImmutable::parse($payment->updated_at)->toDateString();
            if (isset($days[$date])) $series['collected'][$date] += $payment->amount;
        }
        foreach (array_keys($days) as $date) {
            $series['net'][$date] = $series['revenue'][$date] - $series['commission'][$date];
            $series['cash_net'][$date] = $series['collected'][$date] - $series['refunded'][$date];
        }

        return array_merge([
            'year' => $year,
            'labels' => $labels,
            'dates' => array_keys($days),
            'date_labels' => $dateLabels,
            'period_label' => $days ? $start->format('d/m/Y').' – '.$end->format('d/m/Y') : 'Không có ngày phù hợp trong năm '.$year,
        ], array_map('array_values', $series));
    }

    public function profilePage(Request $r)
    {
        return view('admin.agency.profile', ['agency' => $r->attributes->get('agency')]);
    }

    public function toursPage(Request $r)
    {
        $agency = $r->attributes->get('agency');
        $tours = $this->tours($r)->with(['schedules.guideAssignments.guide', 'staffGuides'])->latest()->get();
        $ownGuides = TourGuide::active()->where('tg_user_id', $agency->user_id)->get();
        $occupancy = $this->bookings($r)->reservingSeats()
            ->get()->groupBy('b_tour_schedule_id')->map(fn ($items) => $items->sum('total_guests'));

        return view('admin.agency.tours', compact('agency', 'tours', 'occupancy', 'ownGuides'));
    }

    public function bookingsPage(Request $r)
    {
        $filters = $r->validate([
            'q' => 'nullable|string|max:100',
            'tour_id' => 'nullable|integer',
            'schedule_id' => 'nullable|integer',
            'status' => 'nullable|integer|between:1,5',
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
        ]);
        $agency = $r->attributes->get('agency');
        $tours = $this->bookingTours($r);
        $query = $this->bookings($r)->with('tour', 'schedule');
        if ($r->filled('tour_id')) {
            $query->where('b_tour_id', $filters['tour_id']);
        }
        if ($r->filled('schedule_id')) {
            $query->where('b_tour_schedule_id', $filters['schedule_id']);
        }
        if ($r->filled('status')) {
            $query->where('b_status', $filters['status']);
        }
        if ($r->filled('q')) {
            $query->where(function ($q) use ($filters) {
                foreach (['b_code', 'b_name', 'b_email', 'b_phone'] as $field) {
                    $q->orWhere($field, 'like', '%'.$filters['q'].'%');
                }
            });
        }
        if ($r->filled('from')) {
            $query->whereDate('created_at', '>=', $filters['from']);
        }
        if ($r->filled('to')) {
            $query->whereDate('created_at', '<=', $filters['to']);
        }
        $bookings = $query->latest()->paginate(8)->withQueryString();

        return response()->view('admin.agency.bookings', compact('agency', 'tours', 'bookings'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function bookingDetail(Request $r, int $id)
    {
        $agency = $r->attributes->get('agency');
        $booking = $this->bookings($r)->with([
            'tour', 'schedule', 'passengers' => fn ($q) => $q->orderBy('id'),
            'transactions' => fn ($q) => $q->orderByDesc('occurred_at')->orderByDesc('id'),
            'vnpayPayments' => fn ($q) => $q->whereIn('status', ['paid', 'review']),
        ])->findOrFail($id);
        $filters = validator($r->query(), [
            'q' => 'nullable|string|max:100', 'tour_id' => 'nullable|integer',
            'schedule_id' => 'nullable|integer', 'status' => 'nullable|integer|between:1,5',
            'from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from',
            'page' => 'nullable|integer|min:1',
        ])->validate();
        $backUrl = route('agency.bookings.index', $filters);
        $passengers = $booking->passengers;
        $ledger = $booking->transactions;
        $payments = $booking->vnpayPayments;
        $paid = (int) $ledger->where('type', 'receipt')->sum('amount') + (int) $payments->where('status', 'paid')->sum('amount');
        $refunded = (int) $ledger->where('type', 'refund')->sum('amount');

        return response()->view('admin.agency.booking-detail', compact(
            'agency', 'booking', 'filters', 'backUrl', 'passengers', 'ledger', 'payments', 'paid', 'refunded'
        ))->header('Cache-Control', 'private, no-store');
    }

    public function profile(Request $r)
    {
        $data = $r->validate(['name' => 'required|string|max:255', 'description' => 'nullable|string|max:10000', 'address' => 'nullable|string|max:255', 'phone' => 'nullable|string|max:30', 'email' => 'nullable|email|max:255', 'verification_information' => 'nullable|string|max:5000', 'logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120']);
        unset($data['logo']);
        $agency = $r->attributes->get('agency');
        if (array_key_exists('verification_information', $data) && $data['verification_information'] !== $agency->verification_information) {
            $data['verification_status'] = 'pending';
        }
        if ($r->hasFile('logo')) {
            $upload = app(MediaUploadService::class)->uploadOne('logo');
            if (($upload['code'] ?? 0) !== 1) {
                $this->fail('Không thể lưu logo.');
            } $data['logo'] = $upload['name'];
        }
        $agency->update($data);

        return back()->with('success', 'Đã lưu hồ sơ đại lý.');
    }

    public function account(Request $r)
    {
        $user = auth('agencies')->user();
        $data = $r->validate([
            'account_name' => 'required|string|max:191',
            'account_email' => ['required', 'email', 'max:191', Rule::unique('users', 'email')->ignore($user->id)],
            'account_phone' => 'nullable|string|max:30',
        ]);
        $user->forceFill([
            'name' => $data['account_name'],
            'email' => $data['account_email'],
            'phone' => $data['account_phone'] ?? null,
        ])->save();

        return back()->with('success', 'Đã lưu thông tin tài khoản.');
    }

    public function createTourForm(Request $r)
    {
        $draft = $r->session()->get('agency_tour_research_draft');
        $token = $r->query('research_draft');
        if (is_array($draft) && is_string($token)
            && ($draft['agency_id'] ?? null) === $r->attributes->get('agency')->id
            && hash_equals($draft['token'] ?? '', $token)) {
            $r->session()->forget('agency_tour_research_draft');
            $r->session()->now('_old_input', $draft['fields']);
            $r->session()->now('tour_research_prefilled', true);
        }

        return $this->showTourForm($r, null);
    }

    public function editTourForm(Request $r, int $id)
    {
        return $this->showTourForm($r, $this->tours($r)->findOrFail($id));
    }

    private function showTourForm(Request $r, ?Tour $tour)
    {
        $tour?->load(['schedules.guideAssignments', 'staffGuides']);
        return view('admin.agency.tour-form', [
            'tour' => $tour,
            'agency' => $r->attributes->get('agency'),
            'locations' => Location::active()->orderBy('l_name')->get(),
            'status' => Tour::STATUS,
            'isAgencyForm' => true,
            'ownGuides' => TourGuide::active()->where('tg_user_id', $r->attributes->get('agency')->user_id)->get(),
            'formAction' => $tour ? route('agency.tour.update', $tour->id) : route('agency.tour.create'),
        ]);
    }

    public function deleteTour(Request $r, int $id)
    {
        DB::transaction(function () use ($r, $id) {
            $tour = $this->tours($r)->lockForUpdate()->findOrFail($id);
            if ($tour->booktour()->exists()) {
                $this->fail('Tour đã có đơn đặt, hãy tạm ngưng tour thay vì xóa.');
            }

            foreach ($tour->schedules()->get() as $schedule) {
                $schedule->guideAssignments()->delete();
                $schedule->delete();
            }
            $tour->guideAssignments()->delete();
            $tour->delete();
        });

        return redirect()->route('agency.tours.index')->with('success', 'Đã xóa tour.');
    }

    public function tour(Request $r, ?int $id = null)
    {
        $tour = $id ? $this->tours($r)->findOrFail($id) : new Tour;
        $data = $r->validate([
            't_title' => 'required|string|max:191',
            't_location_id' => 'nullable|exists:locations,id',
            't_type' => ['nullable', Rule::in(array_keys(Tour::TOUR_TYPES))],
            't_journeys' => 'nullable|string|max:255',
            't_description' => 'nullable|string|max:50000',
            't_content' => 'nullable|string|max:50000',
            't_move_method' => 'nullable|string|max:191',
            't_starting_gate' => 'nullable|string|max:191',
            'cancellation_policy' => 'required|string|max:10000',
            't_price_adults' => 'required|integer|min:0|max:2000000000',
            't_price_children' => 'required|integer|min:0|max:2000000000',
            't_sale' => 'nullable|integer|between:0,100',
            't_duration_days' => 'required|integer|between:1,60',
            't_duration_nights' => 'nullable|integer|between:0,59',
            't_status' => 'required|integer|in:1,2,3,4',
            'images' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120|dimensions:max_width=8000,max_height=8000',
            'album_images' => 'nullable|array|max:12',
            'album_images.*' => 'image|mimes:jpg,jpeg,png,webp|max:5120|dimensions:max_width=8000,max_height=8000',
            'remove_album_images' => 'nullable|array',
            'remove_album_images.*' => 'integer|min:0',
            'activity_title' => 'nullable|array|max:30',
            'activity_title.*' => 'nullable|string|max:191',
            'activity_icon' => 'nullable|array|max:30',
            'activity_icon.*' => 'nullable|string|max:80',
            'activity_description' => 'nullable|array|max:30',
            'activity_description.*' => 'nullable|string|max:1000',
        ]);
        if (in_array((int) $data['t_status'], [1, 2], true) && (! $tour->exists || (int) $tour->t_status !== (int) $data['t_status'])) {
            throw ValidationException::withMessages(['t_status' => 'Chỉ quản trị viên được xuất bản hoặc tạm ngưng tour.']);
        }
        $nights = isset($data['t_duration_nights']) ? (int) $data['t_duration_nights'] : max(0, (int) $data['t_duration_days'] - 1);
        if ($nights > (int) $data['t_duration_days']) {
            throw ValidationException::withMessages(['t_duration_nights' => 'Số đêm không được lớn hơn số ngày.']);
        }
        $policy = $data['cancellation_policy'];
        $activities = [];
        foreach ($data['activity_title'] ?? [] as $index => $title) {
            $description = trim((string) ($data['activity_description'][$index] ?? ''));
            if (trim((string) $title) !== '' || $description !== '') {
                $activities[] = ['title' => trim((string) $title), 'icon' => trim((string) ($data['activity_icon'][$index] ?? 'fa fa-check-circle')), 'description' => $description];
            }
        }
        $remove = array_map('intval', $data['remove_album_images'] ?? []);
        $album = array_values(array_filter($tour->t_anbum_image ?? [], fn ($image, $index) => ! in_array($index, $remove, true), ARRAY_FILTER_USE_BOTH));
        if (count($album) + count($r->file('album_images', [])) > 12) {
            throw ValidationException::withMessages(['album_images' => 'Album chỉ được có tối đa 12 ảnh.']);
        }
        unset($data['cancellation_policy'], $data['images'], $data['album_images'], $data['remove_album_images'], $data['activity_title'], $data['activity_icon'], $data['activity_description']);
        $data['t_duration_nights'] = $nights;
        $data['t_schedule'] = $data['t_duration_days'].' ngày '.$nights.' đêm';
        $data['t_sale'] = $data['t_sale'] ?? 0;
        $data['t_activities'] = $activities;
        $tour->fill($data);
        $tour->agency_id = $r->attributes->get('agency')->id;
        $tour->cancellation_policy = $policy;
        if (! $id) {
            $tour->t_user_id = auth('agencies')->id();
        }
        if ($r->hasFile('images')) {
            $upload = app(MediaUploadService::class)->uploadOne('images');
            if (($upload['code'] ?? 0) !== 1) {
                $this->fail('Không thể lưu hình ảnh.');
            } $tour->t_image = $upload['name'];
        }
        if ($r->hasFile('album_images')) {
            $uploaded = app(MediaUploadService::class)->uploadMany('album_images');
            if (count($uploaded) !== count($r->file('album_images'))) {
                $this->fail('Không thể lưu toàn bộ ảnh album.');
            }
            $album = array_merge($album, $uploaded);
        }
        $tour->t_anbum_image = $album;
        $tour->save();

        return redirect()->route('agency.tour.form.edit', $tour->id)->with('success', 'Đã lưu tour. Tour gửi duyệt cần quản trị viên xuất bản.');
    }

    public function schedule(Request $r, int $id, ?int $scheduleId = null)
    {
        $tour = $this->tours($r)->findOrFail($id);
        $data = $r->validate(\App\Services\TourScheduleService::rules($scheduleId));
        $staff = $r->validate([
            'guide_ids' => 'sometimes|array',
            'guide_ids.*' => 'integer|distinct',
            'leader_ids' => 'sometimes|array',
            'leader_ids.*' => 'integer|distinct',
            'update_assignments' => 'sometimes|boolean',
        ]);
        DB::transaction(function () use ($r, $tour, $scheduleId, $data, $staff) {
            // Tour lock precedes guide locks in every scheduling entry point.
            Tour::whereKey($tour->id)->lockForUpdate()->firstOrFail();
            $assignments = null;
            if ($r->boolean('update_assignments')) {
                $assignments = [];
                foreach (['guide' => 'guide_ids', 'leader' => 'leader_ids'] as $role => $field) {
                    foreach ($staff[$field] ?? [] as $guideId) {
                        $guide = TourGuide::active()->whereKey($guideId)
                            ->whereIn('tg_role', [$role, 'both'])
                            ->where(fn ($q) => $q->where('tg_user_id', $r->attributes->get('agency')->user_id)
                                ->orWhereIn('id', $tour->staffGuides()->select('tour_guides.id')))
                            ->first();
                        if (! $guide) {
                            $this->fail('Nhân sự không thuộc đại lý/tour hoặc không phù hợp vai trò.');
                        }
                        $assignments[] = ['tour_guide_id' => $guide->id, 'role' => $role];
                    }
                }
            }
            app(\App\Services\TourScheduleService::class)->save($tour, $data, $scheduleId, $assignments);
        });

        return back()->with('success', 'Đã lưu đợt khởi hành.');
    }

    public function status(Request $r, int $id)
    {
        $data = $r->validate(['status' => 'required|in:2,3,4,5', 'note' => 'required_if:status,5|nullable|string|max:2000']);
        $booking = $this->bookings($r)->findOrFail($id);
        try {
            app(BookingService::class)->changeStatus($booking, (int) $data['status'], $data['note'] ?? null, auth('agencies')->user(), 'agencies');
        } catch (\DomainException $e) {
            $this->fail($e->getMessage());
        }

        return back()->with('success', 'Đã cập nhật trạng thái đăng ký.');
    }

    public function passenger(Request $r, int $id)
    {
        $booking = $this->bookings($r)->findOrFail($id);
        $data = $r->validate(['passenger_id' => 'nullable|integer', 'name' => 'required|string|max:255', 'attendance' => 'required|in:pending,completed,no_show']);
        DB::transaction(function () use ($booking, $data) {
            $booking = BookTour::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ($data['attendance'] !== 'pending' && ((int) $booking->b_status !== 4 || ! $booking->b_end_date || $booking->b_end_date->isFuture())) {
                $this->fail('Chỉ ghi nhận tham gia sau khi đăng ký hoàn tất và chuyến đi kết thúc.');
            }
            $query = BookingPassenger::where('book_tour_id', $booking->id);
            $passenger = ! empty($data['passenger_id']) ? (clone $query)->findOrFail($data['passenger_id']) : new BookingPassenger(['book_tour_id' => $booking->id]);
            if (! $passenger->exists && $query->count() >= $booking->total_guests) {
                $this->fail('Đã đủ số hành khách của đăng ký.');
            }
            $passenger->fill(['name' => $data['name'], 'attendance' => $data['attendance']])->save();
        });

        return back()->with('success', 'Đã lưu hành khách.');
    }

    public function transaction(Request $r, int $id)
    {
        $booking = $this->bookings($r)->findOrFail($id);
        $data = $r->validate(['type' => 'required|in:receipt,refund', 'amount' => 'required|integer|min:1|max:2000000000', 'reference' => 'required|string|max:255|unique:agency_transactions,reference', 'note' => 'required|string|max:2000', 'occurred_at' => 'required|date|before_or_equal:now']);
        DB::transaction(function () use ($booking, $data) {
            Tour::whereKey($booking->b_tour_id)->lockForUpdate()->firstOrFail();
            $booking = BookTour::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $entries = AgencyTransaction::where('book_tour_id', $booking->id)->get();
            $paid = $entries->where('type', 'receipt')->sum('amount') + VnpayPayment::where('book_tour_id', $booking->id)->where('status', 'paid')->sum('amount');
            $refunded = $entries->where('type', 'refund')->sum('amount');
            if ($data['type'] === 'refund' && ((int) $booking->b_status !== 5 || $data['amount'] > $paid - $refunded)) {
                $this->fail('Chỉ hoàn tiền cho đăng ký đã hủy, không vượt tiền còn có thể hoàn.');
            }
            if ($data['type'] === 'receipt' && ($booking->hold_expired || (int) $booking->b_status === 5 || $paid + $data['amount'] > $booking->total_price)) {
                $this->fail('Không thể thu cho đăng ký đã hủy hoặc vượt giá trị đăng ký.');
            }
            AgencyTransaction::create($data + ['book_tour_id' => $booking->id, 'recorded_by' => auth('agencies')->id()]);
            if ($data['type'] === 'receipt') {
                $booking->forceFill(['hold_expires_at' => null])->save();
            }
        });

        return back()->with('success', 'Đã ghi sổ giao dịch. Đây là ghi nhận, không chuyển tiền qua ngân hàng.');
    }
}
