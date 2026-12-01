<?php

namespace App\Services;

use App\Models\BookTour;
use App\Models\VnpayPayment;
use App\Models\Tour;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VnpayService
{
    public function configured(): bool
    {
        return filled(config('vnpay.tmn_code')) && filled(config('vnpay.hash_secret'));
    }

    public function sign(array $data): string
    {
        unset($data['vnp_SecureHash'], $data['vnp_SecureHashType']);
        ksort($data);

        return hash_hmac('sha512', http_build_query($data, '', '&', PHP_QUERY_RFC1738), config('vnpay.hash_secret'));
    }

    public function valid(array $data): bool
    {
        foreach ($data as $value) {
            if (!is_string($value)) {
                return false;
            }
        }

        return $this->configured()
            && ($data['vnp_TmnCode'] ?? '') === config('vnpay.tmn_code')
            && isset($data['vnp_SecureHash'])
            && hash_equals($this->sign($data), $data['vnp_SecureHash']);
    }

    public function create(int $bookingId, int $userId, string $ip): string
    {
        if (!$this->configured()) {
            throw new \DomainException('VNPay chưa được cấu hình. Vui lòng liên hệ Miu Travel.');
        }

        $candidate = BookTour::where('b_user_id', $userId)->findOrFail($bookingId);
        return DB::transaction(function () use ($bookingId, $userId, $ip, $candidate) {
            Tour::whereKey($candidate->b_tour_id)->lockForUpdate()->firstOrFail();
            $book = BookTour::where('b_user_id', $userId)->lockForUpdate()->findOrFail($bookingId);
            if ($book->hold_expired) {
                throw new \DomainException('Đơn đã hết thời hạn giữ chỗ. Vui lòng đặt lại.');
            }
            if ($book->transactions()->where('type', 'receipt')->exists()) {
                throw new \DomainException('Đơn đã có khoản thu trực tiếp. Vui lòng liên hệ nhân viên để thanh toán phần còn lại.');
            }
            if (!in_array((int) $book->b_status, [BookTour::STATUS_PENDING, BookTour::STATUS_CONFIRMED], true) || $book->total_price <= 0) {
                throw new \DomainException('Chỉ có thể thanh toán đơn đang chờ xác nhận hoặc đã xác nhận, chưa thanh toán.');
            }
            // Reuse an active attempt to avoid charging the same booking in multiple tabs.
            $payment = VnpayPayment::where('book_tour_id', $book->id)
                ->where('status', 'pending')->where('expires_at', '>', now())->first();
            if ($payment && $payment->amount !== (int) $book->total_price) {
                throw new \DomainException('Giá booking đã thay đổi. Vui lòng chờ yêu cầu thanh toán cũ hết hạn.');
            }
            $deadline = now()->addMinutes(config('booking.online_hold_minutes'));
            if ($book->hold_expires_at && $book->hold_expires_at->lt($deadline)) {
                $deadline = $book->hold_expires_at;
            }
            if (! $payment) {
                $book->forceFill(['payment_method' => 'vnpay', 'hold_expires_at' => $deadline])->save();
            }
            $payment ??= VnpayPayment::create([
                'book_tour_id' => $book->id,
                'reference' => (string) Str::ulid(),
                'amount' => (int) $book->total_price,
                'expires_at' => $deadline,
            ]);
            $data = [
                'vnp_Version' => '2.1.0', 'vnp_Command' => 'pay',
                'vnp_TmnCode' => config('vnpay.tmn_code'),
                'vnp_Amount' => $payment->amount * 100, 'vnp_CurrCode' => 'VND',
                'vnp_TxnRef' => $payment->reference,
                'vnp_OrderInfo' => 'Thanh toan tour '.$book->display_code,
                'vnp_OrderType' => 'other', 'vnp_Locale' => 'vn',
                'vnp_IpAddr' => $ip, 'vnp_ReturnUrl' => route('vnpay.return'),
                'vnp_CreateDate' => $payment->created_at->copy()->timezone('Asia/Ho_Chi_Minh')->format('YmdHis'),
                'vnp_ExpireDate' => $payment->expires_at->copy()->timezone('Asia/Ho_Chi_Minh')->format('YmdHis'),
            ];
            $data['vnp_SecureHash'] = $this->sign($data);

            return config('vnpay.url').'?'.http_build_query($data, '', '&', PHP_QUERY_RFC1738);
        });
    }

    public function receive(array $data): array
    {
        if (!$this->valid($data)) {
            return ['RspCode' => '97', 'Message' => 'Invalid signature'];
        }
        $attempt = VnpayPayment::where('reference', $data['vnp_TxnRef'] ?? '')->first();
        $candidate = $attempt ? BookTour::find($attempt->book_tour_id) : null;
        if (! $attempt || ! $candidate) {
            return ['RspCode' => '01', 'Message' => 'Order not found'];
        }
        return DB::transaction(function () use ($data, $attempt, $candidate) {
            Tour::whereKey($candidate->b_tour_id)->lockForUpdate()->firstOrFail();
            // Same order as booking, expiry and checkout: tour -> booking -> payment.
            $book = BookTour::lockForUpdate()->find($attempt->book_tour_id);
            $payment = VnpayPayment::lockForUpdate()->find($attempt->id);
            if (!$book) {
                return ['RspCode' => '01', 'Message' => 'Order not found'];
            }
            if (($data['vnp_Amount'] ?? '') !== (string) ($payment->amount * 100)) {
                return ['RspCode' => '04', 'Message' => 'Invalid amount'];
            }
            if ($payment->status !== 'pending') {
                return ['RspCode' => '02', 'Message' => 'Order already confirmed'];
            }
            if (!preg_match('/^\d{2}$/', $data['vnp_ResponseCode'] ?? '')
                || !preg_match('/^\d{2}$/', $data['vnp_TransactionStatus'] ?? '')) {
                return ['RspCode' => '99', 'Message' => 'Invalid result'];
            }
            $success = $data['vnp_ResponseCode'] === '00' && $data['vnp_TransactionStatus'] === '00';
            if ($success && !preg_match('/^[1-9]\d{0,14}$/', $data['vnp_TransactionNo'] ?? '')) {
                return ['RspCode' => '99', 'Message' => 'Invalid transaction'];
            }
            $payment->status = $success ? 'paid' : 'failed';
            $payment->response_code = $data['vnp_ResponseCode'];
            $payment->bank_code = $data['vnp_BankCode'] ?? null;
            $payment->transaction_no = $success ? $data['vnp_TransactionNo'] : null;
            if ($success) {
                if (! $book->hold_expired && ! $book->transactions()->where('type', 'receipt')->exists()
                    && in_array((int) $book->b_status, [BookTour::STATUS_PENDING, BookTour::STATUS_CONFIRMED], true) && (int) $book->total_price === $payment->amount) {
                    app(BookingService::class)->changeStatus($book, BookTour::STATUS_PAID, 'VNPay '.$payment->reference, null, 'vnpay');
                } else {
                    // Money received for a changed/cancelled/already-paid booking needs reconciliation.
                    $payment->status = 'review';
                    \App\Jobs\CreateAppNotification::dispatch([
                        'receiver_guard' => 'admins', 'type' => 'payment_review',
                        'title' => 'Cần đối soát thanh toán VNPay',
                        'message' => 'Giao dịch '.$payment->reference.' của đơn '.$book->display_code.' cần kiểm tra hoàn tiền hoặc trạng thái.',
                        'url' => route('book.tour.index', [], false),
                        'data' => ['book_tour_id' => $book->id, 'reference' => $payment->reference],
                    ])->afterCommit();
                }
            }
            $payment->save();

            return ['RspCode' => '00', 'Message' => 'Confirm Success'];
        });
    }
}
