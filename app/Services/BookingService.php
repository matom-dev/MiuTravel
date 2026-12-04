<?php

namespace App\Services;

use App\Jobs\CreateAppNotification;
use App\Models\Agency;
use App\Models\AgencyLoyaltyReward;
use App\Models\AgencyTransaction;
use App\Models\BookingStatusHistory;
use App\Models\BookTour;
use App\Models\Tour;
use App\Models\User;
use App\Models\VnpayPayment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class BookingService
{
    public function createForTour(int $tourId, User $user, array $data): array
    {
        return DB::transaction(function () use ($tourId, $user, $data) {
            $tour = Tour::where('id', $tourId)->lockForUpdate()->first();

            if (! $tour || (int) $tour->t_status !== 1) {
                throw new \DomainException('Tour không tồn tại hoặc không còn nhận đặt chỗ');
            }

            $startDate = Carbon::parse($data['b_start_date'])->startOfDay();

            $agency = null;
            if ($tour->agency_id) {
                $agency = Agency::whereKey($tour->agency_id)->where('active', true)->first();
                if (! $agency) {
                    throw new \DomainException('Đại lý hiện không hoạt động.');
                }
            }
            $schedule = $tour->schedules()->whereDate('ts_start_date', $startDate)
                ->availableForBooking()->lockForUpdate()->first();
            if (! $schedule) {
                throw new \DomainException('Ngày đã chọn không có đợt khởi hành còn nhận khách.');
            }
            if ($tour->booktour()->whereNull('b_tour_schedule_id')
                ->reservingSeats()
                ->whereDate('b_start_date', $startDate)->exists()) {
                throw new \DomainException('Đợt khởi hành đang đối soát đơn cũ. Vui lòng liên hệ tư vấn.');
            }
            $quote = app(TourPricingService::class)->quote($tour, $schedule, $data, $user, true);
            $data = array_merge($data, $quote['counts']);
            if ($quote['guests'] > $schedule->remaining_seats) {
                throw new \DomainException('Đợt khởi hành không đủ chỗ.');
            }
            $startDate = Carbon::parse($schedule->ts_start_date)->startOfDay();
            $endDate = Carbon::parse($schedule->ts_end_date)->endOfDay();

            $book = BookTour::create(array_merge(\Illuminate\Support\Arr::only($data, [
                'b_name', 'b_email', 'b_phone', 'b_address', 'b_note',
                'b_number_adults', 'b_number_children', 'b_number_child6', 'b_number_child2',
            ]), [
                'b_tour_id' => $tour->id,
                'b_tour_schedule_id' => $schedule?->id,
                'b_user_id' => $user->id,
                'b_status' => BookTour::STATUS_PENDING,
                'b_start_date' => $startDate->format('Y-m-d H:i:s'),
                'b_end_date' => $endDate->format('Y-m-d H:i:s'),
            ], $quote['prices']));

            $book->policy_snapshot = $tour->cancellation_policy;
            $book->discount_code = $quote['discount_code'];
            $book->discount_percent = $quote['discount_percent'];
            $book->discount_amount = $quote['discount_amount'];
            $book->payment_method = ($data['payment_method'] ?? 'later') === 'vnpay' ? 'vnpay' : 'later';
            $book->hold_expires_at = now()->addMinutes(config($book->payment_method === 'vnpay'
                ? 'booking.online_hold_minutes' : 'booking.offline_hold_minutes'));
            $book->commission_basis_points = $agency ? \App\Models\PlatformFeeSetting::currentBasisPoints() : 0;
            $book->b_code = BookTour::makeCode((int) $book->id, $book->created_at);
            $book->save();

            if ($quote['loyalty_reward_id']) {
                AgencyLoyaltyReward::whereKey($quote['loyalty_reward_id'])
                    ->update(['used_booking_id' => $book->id, 'used_at' => now()]);
            }

            $this->recordStatusHistory($book, null, BookTour::STATUS_PENDING, $user, 'users', 'Khách tạo booking');

            CreateAppNotification::dispatch([
                'receiver_guard' => 'admins',
                'type' => 'booking_created',
                'title' => 'Có đơn đặt tour mới',
                'message' => 'Khách '.$user->name.' vừa đặt tour khởi hành ngày '
                    .$book->b_start_date->format('d/m/Y').' - '.$book->b_end_date->format('d/m/Y')
                    .': "'.$tour->t_title.'".',
                'url' => route('book.tour.index', [], false),
                'data' => [
                    'book_tour_id' => $book->id,
                    'tour_id' => $tour->id,
                    'user_id' => $user->id,
                    'start_date' => $book->b_start_date->format('Y-m-d'),
                    'end_date' => $book->b_end_date->format('Y-m-d'),
                    'total_guests' => $book->total_guests,
                    'total_price' => $book->total_price,
                ],
            ]);

            if ($agency?->active && $agency->user_id) {
                CreateAppNotification::dispatch([
                    'receiver_guard' => 'agencies',
                    'receiver_id' => $agency->user_id,
                    'type' => 'booking_created',
                    'title' => 'Có đơn đặt tour mới',
                    'message' => 'Khách '.$user->name.' vừa đặt tour "'.$tour->t_title.'" khởi hành ngày '.$book->b_start_date->format('d/m/Y').'.',
                    'url' => route('agency.bookings.show', $book->id, false),
                    'data' => ['book_tour_id' => $book->id, 'tour_id' => $tour->id],
                ]);
            }

            return compact('book', 'tour', 'user');
        });
    }

    public function changeStatus(BookTour $booking, int $newStatus, ?string $note = null, ?User $actor = null, ?string $guard = null): array
    {
        return DB::transaction(function () use ($booking, $newStatus, $note, $actor, $guard) {
            // All capacity/payment mutations lock tour -> booking -> payment.
            Tour::whereKey($booking->b_tour_id)->lockForUpdate()->firstOrFail();
            $bookTour = BookTour::where('id', $booking->id)->lockForUpdate()->first();

            if (! $bookTour) {
                throw new \DomainException('Dữ liệu không tồn tại');
            }

            $currentStatus = (int) $bookTour->b_status;
            $automaticCompletion = $guard === 'system' && $newStatus === BookTour::STATUS_COMPLETED;
            if ($automaticCompletion && ! $this->canAutomaticallyComplete($bookTour)) {
                throw new \DomainException('Đơn không còn đủ điều kiện tự động hoàn tất.');
            }
            if (! $automaticCompletion && $bookTour->hold_expired && $newStatus !== BookTour::STATUS_CANCELLED) {
                throw new \DomainException('Đơn đã hết thời hạn giữ chỗ. Vui lòng tạo đơn mới hoặc liên hệ đối soát.');
            }

            if ($newStatus === $currentStatus) {
                throw new \DomainException('Đơn đang ở trạng thái này rồi');
            }

            $onlinePayment = $guard === 'vnpay'
                && $currentStatus === BookTour::STATUS_PENDING
                && $newStatus === BookTour::STATUS_PAID;

            if (! $automaticCompletion && ! $onlinePayment && ! in_array($newStatus, BookTour::ALLOWED_TRANSITIONS[$currentStatus] ?? [], true)) {
                throw new \DomainException('Thao tác chuyển trạng thái không hợp lệ');
            }

            $agencyTour = $bookTour->agency_id;
            if ($agencyTour && ! $automaticCompletion && in_array($newStatus, [BookTour::STATUS_PAID, BookTour::STATUS_COMPLETED], true) && $guard !== 'vnpay') {
                $ledger = AgencyTransaction::where('book_tour_id', $bookTour->id)->get();
                $paid = $ledger->where('type', 'receipt')->sum('amount') - $ledger->where('type', 'refund')->sum('amount')
                    + VnpayPayment::where('book_tour_id', $bookTour->id)->where('status', 'paid')->sum('amount');
                if ($paid < $bookTour->total_price) {
                    throw new \DomainException('Chưa ghi nhận đủ tiền thanh toán.');
                }
            }
            if ($agencyTour && $newStatus === BookTour::STATUS_COMPLETED) {
                if (! $bookTour->b_end_date || $bookTour->b_end_date->isFuture()) {
                    throw new \DomainException('Chuyến đi chưa kết thúc.');
                }
                $bookTour->revenue_recognized_at = now();
            }
            $note = trim((string) $note);
            $bookTour->b_status = $newStatus;
            if (in_array($newStatus, [BookTour::STATUS_PAID, BookTour::STATUS_COMPLETED], true)) {
                $bookTour->hold_expires_at = null;
            }
            if ($newStatus === BookTour::STATUS_CONFIRMED && $bookTour->hold_expires_at && $bookTour->payment_method !== 'vnpay') {
                $bookTour->hold_expires_at = now()->addMinutes(config('booking.offline_hold_minutes'));
            }
            if ($newStatus === BookTour::STATUS_CANCELLED && $note !== '') {
                $bookTour->b_cancel_reason = $note;
            }
            $bookTour->save();

            $tour = Tour::where('id', $bookTour->b_tour_id)->first();
            if (! $tour) {
                throw new \DomainException('Tour của đơn đặt không tồn tại');
            }

            $this->recordStatusHistory(
                $bookTour,
                $currentStatus,
                $newStatus,
                $guard === 'system' ? null : ($actor ?: auth('admins')->user()),
                $guard ?: (auth('admins')->check() ? 'admins' : null),
                $note !== '' ? $note : 'Cập nhật trạng thái booking'
            );

            CreateAppNotification::dispatch([
                'receiver_guard' => 'users',
                'receiver_id' => $bookTour->b_user_id,
                'type' => 'booking_status_updated',
                'title' => 'Đơn đặt tour đã cập nhật',
                'message' => 'Đơn "'.($tour->t_title ?? 'tour').'" khởi hành ngày '
                    .($bookTour->b_start_date ? $bookTour->b_start_date->format('d/m/Y') : '---')
                    .' - ngày về '
                    .($bookTour->b_end_date ? $bookTour->b_end_date->format('d/m/Y') : '---')
                    .' đã chuyển sang trạng thái '.(BookTour::STATUS[$newStatus] ?? 'mới')
                    .'. Tổng tiền tạm tính: '.number_format($bookTour->total_price, 0, ',', '.').' đ.',
                'url' => route('my.tour', [], false),
                'data' => [
                    'book_tour_id' => $bookTour->id,
                    'tour_id' => $tour->id,
                    'old_status' => $currentStatus,
                    'new_status' => $newStatus,
                    'start_date' => $bookTour->b_start_date ? $bookTour->b_start_date->format('Y-m-d') : null,
                    'end_date' => $bookTour->b_end_date ? $bookTour->b_end_date->format('Y-m-d') : null,
                    'total_guests' => $bookTour->total_guests,
                    'total_price' => $bookTour->total_price,
                ],
            ]);

            return [
                'bookTour' => $bookTour,
                'tour' => $tour,
                'user' => User::find($bookTour->b_user_id),
                'mail' => $this->mailForStatus($newStatus),
            ];
        });
    }

    public function completeEndedTours(): int
    {
        $completed = 0;
        BookTour::whereIn('b_status', [BookTour::STATUS_PENDING, BookTour::STATUS_CONFIRMED, BookTour::STATUS_PAID])
            ->whereNotNull('b_start_date')
            ->whereColumn('b_start_date', '<=', 'b_end_date')
            ->where('b_end_date', '<', today())
            ->chunkById(100, function ($bookings) use (&$completed) {
                foreach ($bookings as $candidate) {
                    $changed = DB::transaction(function () use ($candidate) {
                        // Recheck under the same lock order as payments and cancellations.
                        Tour::whereKey($candidate->b_tour_id)->lockForUpdate()->firstOrFail();
                        $booking = BookTour::whereKey($candidate->id)->lockForUpdate()->firstOrFail();
                        if (! $this->canAutomaticallyComplete($booking)) {
                            return false;
                        }

                        $this->changeStatus($booking, BookTour::STATUS_COMPLETED,
                            'Tự động hoàn tất vì đã qua ngày về của tour', null, 'system');

                        return true;
                    }, 3);
                    $completed += (int) $changed;
                }
            });

        return $completed;
    }

    private function canAutomaticallyComplete(BookTour $booking): bool
    {
        // Dates represent whole travel days; legacy rows may store midnight.
        return in_array((int) $booking->b_status, [BookTour::STATUS_PENDING, BookTour::STATUS_CONFIRMED, BookTour::STATUS_PAID], true)
            && $booking->b_start_date && $booking->b_end_date
            && $booking->b_start_date->lte($booking->b_end_date)
            && $booking->b_end_date->lt(today());
    }

    public function expireHolds(): int
    {
        $expired = 0;
        BookTour::whereIn('b_status', [BookTour::STATUS_PENDING, BookTour::STATUS_CONFIRMED])
            ->where('hold_expires_at', '<=', now())->orderBy('id')->chunkById(100, function ($bookings) use (&$expired) {
                foreach ($bookings as $candidate) {
                    DB::transaction(function () use ($candidate, &$expired) {
                        Tour::whereKey($candidate->b_tour_id)->lockForUpdate()->firstOrFail();
                        $booking = BookTour::whereKey($candidate->id)->lockForUpdate()->firstOrFail();
                        if (! $booking->hold_expired) {
                            return;
                        }
                        if ($booking->transactions()->where('type', 'receipt')->exists()
                            || $booking->vnpayPayments()->where('status', 'paid')->exists()) {
                            $booking->hold_expires_at = null;
                            $booking->save();
                            return;
                        }
                        $booking->hold_expired_at = now();
                        $booking->save();
                        $this->changeStatus($booking, BookTour::STATUS_CANCELLED, 'Tự động hủy do hết thời hạn giữ chỗ', null, 'system');
                        $expired++;
                    }, 3);
                }
            });

        return $expired;
    }

    private function recordStatusHistory(
        BookTour $booking,
        ?int $oldStatus,
        int $newStatus,
        ?User $actor = null,
        ?string $guard = null,
        ?string $note = null
    ): void {
        BookingStatusHistory::create([
            'book_tour_id' => $booking->id,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'changed_by' => $actor ? $actor->id : null,
            'changed_guard' => $guard,
            'note' => $note,
        ]);
    }

    private function expectedEndDate(Carbon $startDate, Tour $tour): Carbon
    {
        $durationDays = $tour->effective_duration_days;

        return $startDate->copy()->addDays($durationDays - 1)->endOfDay();
    }

    private function mailForStatus(int $status): ?array
    {
        return [
            BookTour::STATUS_CONFIRMED => ['view' => 'email', 'subject' => 'Xác nhận booking'],
            BookTour::STATUS_PAID => ['view' => 'emailtt', 'subject' => 'Xác nhận thanh toán'],
            BookTour::STATUS_CANCELLED => ['view' => 'emailhuy', 'subject' => 'Xác nhận HUỶ BOOKING'],
        ][$status] ?? null;
    }
}
