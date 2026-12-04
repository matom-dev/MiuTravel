<?php

namespace App\Http\Controllers\Agency;

use App\Http\Controllers\Controller;
use App\Jobs\SendLoyaltyRewardMail;
use App\Models\AgencyLoyaltyReward;
use App\Models\AgencyLoyaltySetting;
use App\Models\User;
use App\Services\AgencyLoyaltyService;
use Illuminate\Http\Request;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class CustomerLoyaltyController extends Controller
{
    public function index(Request $request, AgencyLoyaltyService $loyalty)
    {
        $filters = $request->validate(['q' => 'nullable|string|max:100', 'eligible' => 'nullable|in:1']);
        $agency = $request->attributes->get('agency');
        $setting = AgencyLoyaltySetting::firstOrNew(['agency_id' => $agency->id], [
            'enabled' => false, 'trip_threshold' => 3, 'discount_percent' => 5, 'validity_days' => 30,
        ]);
        $milestones = AgencyLoyaltyReward::where('agency_id', $agency->id)->select('user_id')
            ->selectRaw('MAX(completed_trips) AS last_reward_trips')->groupBy('user_id');
        $query = User::query()->joinSub($loyalty->customerStats($agency->id), 'history', 'users.id', '=', 'history.b_user_id')
            ->leftJoinSub($milestones, 'milestones', 'users.id', '=', 'milestones.user_id')
            ->where('history.completed_trips', '>=', 2)
            ->select('users.id', 'users.name', 'users.email', 'users.status', 'history.completed_trips', 'history.last_trip_at')
            ->selectRaw('COALESCE(milestones.last_reward_trips, 0) AS last_reward_trips');
        if ($request->filled('q')) {
            $query->where(fn ($q) => $q->where('users.name', 'like', '%'.$filters['q'].'%')
                ->orWhere('users.email', 'like', '%'.$filters['q'].'%'));
        }
        if ($request->boolean('eligible')) {
            $query->where('users.status', 1)
                ->whereRaw('history.completed_trips >= COALESCE(milestones.last_reward_trips, 0) + ?', [$setting->trip_threshold]);
        }
        $customers = $query->orderByDesc('history.completed_trips')->orderBy('users.id')->paginate(20)->withQueryString();
        $rewards = AgencyLoyaltyReward::where('agency_id', $agency->id)->with('user')->latest('id')
            ->paginate(15, ['*'], 'rewards_page')->withQueryString();

        return response()->view('admin.agency.customers', compact('agency', 'setting', 'customers', 'rewards'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate([
            'enabled' => 'required|boolean', 'trip_threshold' => 'required|integer|between:2,100',
            'discount_percent' => 'required|integer|between:1,100', 'validity_days' => 'required|integer|between:1,365',
        ]);
        AgencyLoyaltySetting::updateOrCreate(['agency_id' => $request->attributes->get('agency')->id], $data);

        return redirect()->route('agency.customers.index')->with('success', $request->boolean('enabled')
            ? 'Đã bật ưu đãi tự động. Hệ thống kiểm tra khách đủ điều kiện mỗi 5 phút.' : 'Đã lưu và tắt việc cấp mã tự động. Các mã đã cấp giữ nguyên hạn dùng.');
    }

    public function retryEmail(Request $request, int $id)
    {
        $reward = AgencyLoyaltyReward::where('agency_id', $request->attributes->get('agency')->id)->findOrFail($id);
        if ($reward->email_failed_at && ! $reward->email_sent_at && ! $reward->used_at && $reward->expires_at->isFuture()) {
            $reward->update(['email_failed_at' => null]);
            try {
                SendLoyaltyRewardMail::dispatch($reward->id);
            } catch (TransportExceptionInterface $exception) {
                // A sync queue rethrows SMTP failures after the job records email_failed_at.
                // Keep worker failures visible to the queue so its normal retries still work.
                report($exception);

                return redirect()->route('agency.customers.index')->with('error',
                    'Chưa gửi được email. Vui lòng liên hệ quản trị viên kiểm tra cấu hình và kết nối máy chủ email. Mã giảm giá vẫn có trong tài khoản khách hàng.');
            }

            if ($reward->fresh()->email_sent_at) {
                return redirect()->route('agency.customers.index')->with('success', 'Đã gửi lại email ưu đãi cho khách hàng.');
            }
        }

        return redirect()->route('agency.customers.index')->with('success', 'Đã tiếp nhận yêu cầu gửi lại email cho mã còn hiệu lực.');
    }
}
