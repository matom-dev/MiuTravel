<?php

namespace App\Http\Controllers\Page;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Http\Requests\UpdateInfoAccountRequest;
use App\Http\Requests\ChangePasswordRequest;
use App\Models\User;
use App\Models\BookTour;
use App\Models\Tour;
use App\Services\BookingDocumentService;
use App\Services\BookingService;
use App\Services\PublicContentTranslator;
use Illuminate\Validation\Rule;
use Mail;

class AccountController extends Controller
{
    protected $bookingService;

    public function __construct(BookTour $bookTour, BookingService $bookingService)
    {
        view()->share([
            'status' => $bookTour::STATUS,
            'classStatus' => $bookTour::CLASS_STATUS,
        ]);

        $this->bookingService = $bookingService;
    }
    //
    public function infoAccount()
    {
        $user = Auth::guard('users')->user();
        return view('page.auth.account', compact('user'));
    }

    public function updateInfoAccount(UpdateInfoAccountRequest $request)
    {
        \DB::beginTransaction();
        try {
            $user =  User::find(Auth::guard('users')->user()->id);
            $user->name = $request->name;
            $user->email = $request->email;
            $user->phone = $request->phone;
            $user->address = $request->address;

            if ($request->hasFile('images')) {
                $image = upload_image('images');
                if ($image['code'] == 1)
                    $user->avatar = $image['name'];
            }

            $user->save();
            \DB::commit();
            return redirect()->back()->with('success', __('Cập nhật thành công.'));
        } catch (\Exception $exception) {
            \DB::rollBack();
            return redirect()->back()->with('error', __('Đã xảy ra lỗi không thể cập nhật tài khoản'));
        }
    }

    public function changePassword()
    {
        $user = Auth::guard('users')->user();
        return view('page.auth.change_password', compact('user'));
    }

    public function postChangePassword(ChangePasswordRequest $request)
    {
        \DB::beginTransaction();
        try {
            $user =  User::find(Auth::guard('users')->user()->id);
            $user->password = bcrypt($request->password);
            $user->save();
            \DB::commit();
            Auth::guard('users')->logout();
            return redirect()->route('page.user.account')->with('success', __('Đổi mật khẩu thành công.'));
        } catch (\Exception $exception) {
            \DB::rollBack();
            return redirect()->back()->with('error', __('Đã xảy ra lỗi không thể đổi mật khẩu'));
        }
    }




    public function myTour(Request $request)
    {
        $user = Auth::guard('users')->user();
        $filters = $this->bookingFilters($request);
        $query = BookTour::with('tour')->where('b_user_id', $user->id);

        if (isset($filters['q']) && trim($filters['q']) !== '') {
            $term = trim($filters['q']);
            $translatedIds = app()->getLocale() === 'vi' ? [] : app(PublicContentTranslator::class)->matchingIds(
                Tour::whereHas('booktour', fn ($bookings) => $bookings->where('b_user_id', $user->id))
                    ->get(['id', 't_title']), 't_title', $term
            );
            $query->where(function ($search) use ($term, $translatedIds) {
                $search->where('b_code', 'like', '%'.$term.'%')
                    ->orWhereHas('tour', fn ($tour) => $tour->where('t_title', 'like', '%'.$term.'%'));
                if ($translatedIds) {
                    $search->orWhereIn('b_tour_id', $translatedIds);
                }
                // Older orders can still use their generated display code before backfilling b_code.
                if (preg_match('/^MT-(\d{4})-(\d+)$/i', $term, $match)) {
                    $search->orWhere(function ($legacy) use ($match) {
                        $legacy->whereNull('b_code')->whereKey((int) $match[2])->whereYear('created_at', $match[1]);
                    });
                }
            });
        }
        if (!empty($filters['status'])) {
            $query->where('b_status', $filters['status']);
        }
        if (!empty($filters['date_from'])) {
            $query->whereDate('b_start_date', '>=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $query->whereDate('b_start_date', '<=', $filters['date_to']);
        }

        $bookTours = $query->orderByDesc('id')->paginate(NUMBER_PAGINATION_PAGE)->appends($filters);

        return response()->view('page.auth.my_tour', compact('bookTours', 'user', 'filters'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function myTourDetail(Request $request, $id)
    {
        $user = Auth::guard('users')->user();
        $book = BookTour::with(['tour', 'agency', 'vnpayPayments'])
            ->where('b_user_id', $user->id)->findOrFail($id);
        $filters = $this->bookingFilters($request);
        $backUrl = route('my.tour', array_filter($filters, fn ($value) => $value !== null && $value !== ''));

        return response()->view(
            $request->ajax() ? 'page.auth.partials.booking_detail' : 'page.auth.my_tour_detail',
            compact('book', 'user', 'backUrl')
        )->header('Cache-Control', 'private, no-store');
    }

    private function bookingFilters(Request $request): array
    {
        return $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(array_keys(BookTour::STATUS))],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => array_filter(['nullable', 'date_format:Y-m-d', $request->filled('date_from') ? 'after_or_equal:date_from' : null]),
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
    }

    public function downloadBookingConfirmation($id, BookingDocumentService $documents)
    {
        $user = Auth::guard('users')->user();
        $bookTour = BookTour::with(['tour', 'user'])
            ->where('b_user_id', $user->id)
            ->findOrFail($id);

        return $documents->confirmation($bookTour);
    }

    public function updateStatus(Request $request, $id)
    {
        $user = Auth::guard('users')->user();
        $bookTour = BookTour::where('id', $id)->where('b_user_id', $user->id)->first();

        if (!$bookTour) {
            return $request->ajax()
                ? response(['status_code' => 404, 'message' => __('Dữ liệu không tồn tại')])
                : redirect()->back()->with('error', __('Dữ liệu không tồn tại'));
        }

        if ((int) $bookTour->b_status !== 1) {
            return $request->ajax()
                ? response(['status_code' => 400, 'message' => __('Chỉ có thể hủy booking đang chờ xác nhận')])
                : redirect()->back()->with('error', __('Chỉ có thể hủy booking đang chờ xác nhận'));
        }

        $data = $request->validate([
            'cancel_reason' => 'required|string|max:500',
        ]);

        try {
            $result = $this->bookingService->changeStatus($bookTour, BookTour::STATUS_CANCELLED, $data['cancel_reason'], $user, 'users');

            $mailuser = $user->email;
            try {
                $bookTour = $result['bookTour'];
                $tour = $result['tour'];
                Mail::send('emailhuy', compact('user', 'bookTour', 'tour'), function ($email) use ($mailuser) {
                    $email->subject(__('Xác nhận HUỶ BOOKING'));
                    $email->to($mailuser);
                });
            } catch (\Exception $mailException) {
                // Lỗi mail không nên rollback DB, chỉ bỏ qua
            }

            return $request->ajax()
                ? response(['status_code' => 200, 'message' => __('Hủy thành công đơn hàng')])
                : redirect()->back()->with('success', __('Hủy thành công đơn hàng'));
        } catch (\DomainException $exception) {
            return $request->ajax()
                ? response(['status_code' => 400, 'message' => __($exception->getMessage())])
                : redirect()->back()->with('error', __($exception->getMessage()));
        } catch (\Exception $exception) {
            return $request->ajax()
                ? response(['status_code' => 500, 'message' => __('Không thể hủy đơn hàng')])
                : redirect()->back()->with('error', __('Không thể hủy đơn hàng'));
        }
    }
}
