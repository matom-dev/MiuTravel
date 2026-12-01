@php
    $sidebarAdmin = Auth::guard('admins')->user();
    $full = $sidebarAdmin && $sidebarAdmin->can('full-quyen-quan-ly');
    $allowed = fn ($permissions) => $sidebarAdmin && ($full || $sidebarAdmin->can($permissions));
    $item = fn ($label, $route, $icon, $permissions, $patterns = null) => [
        'label' => $label, 'route' => $route, 'icon' => $icon,
        'visible' => $allowed($permissions), 'active' => request()->routeIs(...($patterns ?? [$route])),
    ];
    $bookingAccess = $allowed(['cap-nhat-trang-thai-dat-tour']) || ($sidebarAdmin && $sidebarAdmin->hasRoleName(['quan-ly-van-hanh', 'nhan-vien-booking', 'cham-soc-khach-hang']));
    $groups = [
        'operations' => ['label' => 'Vận hành tour', 'icon' => 'route', 'items' => [
            $item('Quản lý tour', 'tour.index', 'map-marked-alt', ['quan-ly-tour'], ['tour.*', 'admin.tour.*']),
            $item('Lịch khởi hành', 'tour.calendar', 'calendar-alt', ['quan-ly-tour']),
            array_merge($item('Đặt tour', 'book.tour.index', 'clipboard-list', [], ['book.tour.*']), ['visible' => $bookingAccess]),
        ]],
        'services' => ['label' => 'Dịch vụ', 'icon' => 'concierge-bell', 'items' => [
            $item('Khách sạn', 'hotel.index', 'hotel', ['quan-ly-khach-san'], ['hotel.*']),
            $item('Thuê xe', 'car.rental.index', 'car-side', ['quan-ly-thue-xe'], ['car.rental.*']),
        ]],
        'content' => ['label' => 'Nội dung', 'icon' => 'layer-group', 'items' => [
            $item('Danh mục', 'category.index', 'folder-open', ['quan-ly-noi-dung'], ['category.*']),
            $item('Bài viết', 'article.index', 'file-alt', ['quan-ly-noi-dung'], ['article.*', 'admin.article.*']),
            $item('Địa điểm', 'location.index', 'map-marker-alt', ['quan-ly-noi-dung'], ['location.*']),
            $item('Bình luận', 'comment.index', 'comments', ['quan-ly-binh-luan'], ['comment.*']),
        ]],
        'people' => ['label' => 'Nhân sự & khách hàng', 'icon' => 'users', 'items' => [
            $item('Nhân sự công ty', 'user.index', 'user-tie', ['full-quyen-quan-ly']),
            $item('Nhân sự tour', 'tour.guide.index', 'hiking', ['quan-ly-nhan-su-tour'], ['tour.guide.*']),
            $item('Khách hàng', 'user.customer.index', 'user-friends', ['full-quyen-quan-ly']),
        ]],
        'partners' => ['label' => 'Đối tác đại lý', 'icon' => 'handshake', 'items' => [
            $item('Quản lý đại lý', 'user.agency.index', 'building', ['full-quyen-quan-ly']),
            $item('Phí từ đại lý', 'admin.platform-fee.report', 'file-invoice-dollar', ['xem-doanh-thu']),
            $item('Phí nền tảng', 'admin.platform-fee.edit', 'percentage', ['full-quyen-quan-ly'], ['admin.platform-fee.edit', 'admin.platform-fee.update']),
        ]],
        'reports' => ['label' => 'Báo cáo', 'icon' => 'chart-pie', 'items' => [
            $item('Doanh thu', 'admin.revenue.month', 'chart-line', ['xem-doanh-thu']),
        ]],
        'system' => ['label' => 'Hệ thống & tài khoản', 'icon' => 'cog', 'items' => [
            $item('Vai trò & quyền', 'role.index', 'shield-alt', ['full-quyen-quan-ly'], ['role.*', 'permission.*', 'group.permission.*']),
            array_merge($item('Đổi mật khẩu', 'admin.change.password', 'key', []), ['visible' => true]),
        ]],
    ];
    // The guide directory has its own group; avoid highlighting both tour links.
    $groups['operations']['items'][0]['active'] = request()->routeIs('tour.*', 'admin.tour.*') && !request()->routeIs('tour.guide.*', 'tour.calendar');
    if (request()->routeIs('user.create', 'user.update')) {
        $type = $accountType ?? request('type', 'staff');
        if ($type === 'agencies') $groups['partners']['items'][0]['active'] = true;
        else $groups['people']['items'][$type === 'customers' ? 2 : 0]['active'] = true;
    }
    if ($sidebarAdmin && $sidebarAdmin->can('quan-ly-dai-ly') && \App\Models\Agency::where('user_id', $sidebarAdmin->id)->where('active', true)->exists()) {
        $groups = ['agency' => ['label' => 'Không gian đại lý', 'icon' => 'store', 'items' => [
            array_merge($item('Hồ sơ đại lý', 'agency.profile.show', 'id-card', []), ['visible' => true]),
            array_merge($item('Thống kê & tài chính', 'agency.dashboard', 'chart-line', []), ['visible' => true]),
            array_merge($item('Phân tích tour tương tự', 'agency.research.index', 'lightbulb', [], ['agency.research.*']), ['visible' => true]),
            array_merge($item('Tour & khởi hành', 'agency.tours.index', 'route', [], ['agency.tours.*', 'agency.tour.*']), ['visible' => true]),
            array_merge($item('Đăng ký & hành khách', 'agency.bookings.index', 'clipboard-list', [], ['agency.bookings.*']), ['visible' => true]),
        ]]] + $groups;
    }
    $opened = false;
@endphp
<aside class="main-sidebar sidebar-dark-primary elevation-4">
    <div class="sidebar">
        <div class="sidebar-caption"><span class="sidebar-caption__mark"><i class="fas fa-compass" aria-hidden="true"></i></span><span>Miu Travel<small>Không gian quản trị</small></span></div>
        <nav aria-label="Điều hướng quản trị" class="admin-navigation">
            @if($allowed(['xem-dashboard']))
                <a href="{{ route('admin.home') }}" class="sidebar-dashboard {{ request()->routeIs('admin.home') ? 'active' : '' }}" @if(request()->routeIs('admin.home')) aria-current="page" @endif><i class="fas fa-th-large" aria-hidden="true"></i><span>Bảng điều khiển</span></a>
            @endif
            @foreach($groups as $key => $group)
                @php
                    $visibleItems = collect($group['items'])->where('visible', true);
                    $isOpen = !$opened && $visibleItems->contains('active', true);
                    if ($isOpen) $opened = true;
                @endphp
                @if($visibleItems->isNotEmpty())
                    <div class="sidebar-group {{ $isOpen ? 'is-open' : '' }}">
                        <button type="button" class="sidebar-group__toggle" aria-expanded="{{ $isOpen ? 'true' : 'false' }}" aria-controls="sidebar-{{ $key }}">
                            <i class="fas fa-{{ $group['icon'] }}" aria-hidden="true"></i><span>{{ $group['label'] }}</span><i class="fas fa-chevron-down sidebar-group__chevron" aria-hidden="true"></i>
                        </button>
                        <div class="sidebar-group__panel" id="sidebar-{{ $key }}" @unless($isOpen) inert @endunless>
                            <div><ul class="sidebar-group__links">
                                @foreach($visibleItems as $link)
                                    <li><a href="{{ route($link['route']) }}" class="{{ $link['active'] ? 'active' : '' }}" @if($link['active']) aria-current="page" @endif><i class="fas fa-{{ $link['icon'] }}" aria-hidden="true"></i><span>{{ $link['label'] }}</span></a></li>
                                @endforeach
                            </ul></div>
                        </div>
                    </div>
                @endif
            @endforeach
        </nav>
    </div>
</aside>
