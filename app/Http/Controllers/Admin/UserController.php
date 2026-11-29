<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Models\Agency;
use App\Models\Role;
use App\Models\User;
use App\Services\AdminAuditLogger;
use App\Services\AccountInvitationService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class UserController extends Controller
{
    private const CUSTOMER_ROLE_NAMES = ['khach-hang', 'khach_hang', 'customer'];

    private const CUSTOMER_ROLE_DISPLAY_NAMES = ['Khách hàng', 'Khach hang', 'Customer'];

    protected $auditLogger;

    public function __construct(Role $role, AdminAuditLogger $auditLogger)
    {
        view()->share([
            'user_active' => 'active',
        ]);

        view()->composer(['admin.user.*'], function ($view) use ($role) {
            $view->with('roles', $role->all());
        });

        $this->auditLogger = $auditLogger;
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index(Request $request)
    {
        view()->share([
            'user_staff_active' => 'active',
        ]);

        return $this->renderUserList($request, 'staff');
    }

    public function customers(Request $request)
    {
        view()->share([
            'user_customer_active' => 'active',
        ]);

        return $this->renderUserList($request, 'customers');
    }

    public function agencies(Request $request)
    {
        return $this->renderUserList($request, 'agencies');
    }

    private function renderUserList(Request $request, string $listType)
    {
        $users = User::with(['userRole', 'agency']);

        if ($listType === 'customers') {
            $this->scopeCustomers($users);
        } elseif ($listType === 'agencies') {
            $this->scopeAgencies($users);
        } else {
            $this->scopeStaff($users);
        }

        $this->applyFilters($users, $request);

        $users = $users->orderByDesc('id')
            ->paginate(NUMBER_PAGINATION)
            ->appends($request->query());

        $staffCount = $this->countStaffUsers();
        $customerCount = $this->countCustomerUsers();
        $agencyQuery = User::query();
        $this->scopeAgencies($agencyQuery);
        $agencyCount = $agencyQuery->count();
        $filterRoles = $this->getFilterRoles($listType);

        return view('admin.user.index', compact('users', 'listType', 'staffCount', 'customerCount', 'agencyCount', 'filterRoles'));
    }

    private function applyFilters($users, Request $request): void
    {
        if ($request->name) {
            $users->where(fn ($query) => $query->where('name', 'like', '%'.$request->name.'%')
                ->orWhereHas('agency', fn ($agency) => $agency->where('name', 'like', '%'.$request->name.'%')));
        }
        if ($request->email) {
            $users->where('email', 'like', '%'.$request->email.'%');
        }
        if ($request->phone) {
            $users->where('phone', 'like', '%'.$request->phone.'%');
        }

        if ($request->user_id) {
            $users->where('user_id', $request->user_id);
        }

        if ($request->role_id) {
            $listUser = \DB::table('role_user')->where('role_id', $request->role_id)->pluck('user_id');
            $users->whereIn('id', $listUser);
        }
    }

    private function scopeStaff($users): void
    {
        $users->whereDoesntHave('agency')->whereDoesntHave('userRole', fn ($role) => $role->where('name', 'dai-ly-du-lich'));
        $users->whereHas('userRole', function ($role) {
            $this->scopeInternalRole($role);
        });
    }

    private function scopeCustomers($users): void
    {
        $users->whereDoesntHave('agency')->whereDoesntHave('userRole', fn ($role) => $role->where('name', 'dai-ly-du-lich'));
        $users->whereDoesntHave('userRole', function ($role) {
            $this->scopeInternalRole($role);
        });
    }

    private function scopeAgencies($users): void
    {
        $users->where(fn ($query) => $query->whereHas('agency')->orWhereHas('userRole', fn ($role) => $role->where('name', 'dai-ly-du-lich')));
    }

    private function scopeInternalRole($role): void
    {
        $role->where(function ($query) {
            $query->whereNotIn('name', [...self::CUSTOMER_ROLE_NAMES, 'dai-ly-du-lich'])
                ->orWhereNull('name');
        })->where(function ($query) {
            $query->whereNotIn('display_name', self::CUSTOMER_ROLE_DISPLAY_NAMES)
                ->orWhereNull('display_name');
        });
    }

    private function countStaffUsers(): int
    {
        $query = User::query();
        $this->scopeStaff($query);

        return $query->count();
    }

    private function countCustomerUsers(): int
    {
        $query = User::query();
        $this->scopeCustomers($query);

        return $query->count();
    }

    private function getFilterRoles(string $listType)
    {
        $roles = Role::query()->orderBy('display_name');

        if ($listType === 'customers') {
            $roles->where(function ($query) {
                $query->whereIn('name', self::CUSTOMER_ROLE_NAMES)
                    ->orWhereIn('display_name', self::CUSTOMER_ROLE_DISPLAY_NAMES);
            });
        } elseif ($listType === 'agencies') {
            $roles->where('name', 'dai-ly-du-lich');
        } else {
            $this->scopeInternalRole($roles);
        }

        return $roles->get();
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create(Request $request)
    {
        $accountType = in_array($request->query('type'), ['agencies', 'customers'], true) ? $request->query('type') : 'staff';

        return view('admin.user.create', ['accountType' => $accountType, 'formRoles' => $this->getFilterRoles($accountType)]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  Request  $request
     * @return Response
     */
    public function store(UserRequest $request)
    {
        //
        \DB::beginTransaction();
        try {
            $user = new User;
            $user->name = $request->name;
            $user->email = $request->email;
            $user->phone = $request->phone;
            $user->password = bcrypt(Str::random(64));
            $user->invitation_token = hash('sha256', Str::random(64));
            $user->status = $request->status;
            if ($request->hasFile('images')) {
                $image = upload_image('images');
                if ($image['code'] == 1) {
                    $user->avatar = $image['name'];
                }
            }
            if ($user->save()) {
                if ($request->filled('role')) {
                    \DB::table('role_user')->insert(['role_id' => $request->role, 'user_id' => $user->id]);
                }
                $this->syncAgencyProfile($user, $request);
            }
            $this->auditLogger->log('user.created', $user, [
                'role_id' => $request->filled('role') ? (int) $request->role : null,
                'status' => (int) $user->status,
            ], $request);

            \DB::commit();
        } catch (\Exception $exception) {
            \DB::rollBack();

            return redirect()->back()->with('error', 'Đã xảy ra lỗi khi lưu dữ liệu');
        }

        return $this->sendInvitation($user);
    }

    public function resendInvitation(int $id)
    {
        $user = User::findOrFail($id);
        abort_unless($user->invitation_token, 422, 'Tài khoản đã được kích hoạt.');

        return $this->sendInvitation($user);
    }

    private function sendInvitation(User $user)
    {
        try {
            app(AccountInvitationService::class)->send($user);
            $this->auditLogger->log('user.invited', $user);

            return redirect()->route('user.update', $user->id)->with('success', 'Đã gửi email mời tạo mật khẩu. Liên kết có hiệu lực 48 giờ.');
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->route('user.update', $user->id)->with('warning', 'Đã lưu tài khoản nhưng chưa gửi được email. Kiểm tra cấu hình email rồi chọn Gửi lại lời mời.');
        }
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        //
        $user = User::with(['agency',
            'userRole' => function ($userRole) {
                $userRole->select('*');
            },
        ])->find($id);
        $listRoleUser = \DB::table('role_user')->where('user_id', $id)->first();
        if (! $user) {
            return redirect()->route('user.index')->with('error', 'Tài khoản không tồn tại');
        }

        $accountType = $user->agency || $user->hasRoleName('dai-ly-du-lich') ? 'agencies' : ($user->userRole->isEmpty() || $user->hasRoleName(self::CUSTOMER_ROLE_NAMES) ? 'customers' : 'staff');
        $viewData = [
            'user' => $user,
            'listRoleUser' => $listRoleUser,
            'accountType' => $accountType,
            'formRoles' => $this->getFilterRoles($accountType),
        ];

        return view('admin.user.edit', $viewData);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  Request  $request
     * @param  int  $id
     * @return Response
     */
    public function update(UserRequest $request, $id)
    {
        //
        \DB::beginTransaction();
        try {
            $user = User::find($id);
            $resendForChangedEmail = $user->invitation_token && $user->email !== $request->email;
            $user->name = $request->name;
            $user->email = $request->email;
            $user->phone = $request->phone;
            $user->status = $request->status;

            if ($request->hasFile('images')) {
                $image = upload_image('images');
                if ($image['code'] == 1) {
                    $user->avatar = $image['name'];
                }
            }
            if ($user->save()) {
                $oldRole = \DB::table('role_user')->where('user_id', $id)->value('role_id');
                \DB::table('role_user')->where('user_id', $id)->delete();
                if ($request->filled('role')) {
                    \DB::table('role_user')->insert(['role_id' => $request->role, 'user_id' => $user->id]);
                }
                $this->syncAgencyProfile($user, $request);
            }
            $this->auditLogger->log('user.updated', $user, [
                'old_role_id' => isset($oldRole) ? (int) $oldRole : null,
                'new_role_id' => $request->filled('role') ? (int) $request->role : null,
                'status' => (int) $user->status,
            ], $request);

            \DB::commit();

            if ($resendForChangedEmail) {
                return $this->sendInvitation($user);
            }

            return redirect()->back()->with('success', 'Chỉnh sửa thành công');
        } catch (\Exception $exception) {
            \DB::rollBack();

            return redirect()->back()->with('error', 'Đã xảy ra lỗi khi lưu dữ liệu');
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return Response
     */
    public function delete($id)
    {
        //
        $user = User::find($id);
        if (! $user) {
            return redirect()->back()->with('error', 'Dữ liệu không tồn tại');
        }
        if ($user->bookings()->exists() || $user->agency()->exists() || \App\Models\AgencyTransaction::where('recorded_by', $id)->exists()) {
            return redirect()->back()->with('error', 'Tài khoản có lịch sử giao dịch hoặc hồ sơ đại lý. Hãy khóa tài khoản thay vì xóa.');
        }
        \DB::beginTransaction();
        try {
            $this->auditLogger->log('user.deleted', $user, [
                'email' => $user->email,
                'status' => (int) $user->status,
            ]);
            $user->delete();
            \DB::commit();

            return redirect()->back()->with('success', 'Đã xóa thành công');
        } catch (\Exception $exception) {
            \DB::rollBack();

            return redirect()->back()->with('error', 'Đã xảy ra lỗi khi lưu dữ liệu');
        }
    }

    private function syncAgencyProfile(User $user, UserRequest $request): void
    {
        if (! Role::whereKey($request->role)->where('name', 'dai-ly-du-lich')->exists()) {
            return;
        }

        Agency::updateOrCreate(
            ['user_id' => $user->id],
            ['name' => $request->agency_name, 'email' => $user->email]
        );
    }
}
