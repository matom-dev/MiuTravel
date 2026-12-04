@php
    $sidebarAdmin = $portalUser;
    $full = !$isAgencyPortal && $sidebarAdmin && $sidebarAdmin->can('full-quyen-quan-ly');
    $allowed = fn ($permissions) => !$isAgencyPortal && $sidebarAdmin && ($full || $sidebarAdmin->can($permissions));
    $item = fn ($label, $route, $icon, $permissions, $patterns = null) => [
        'label' => $label, 'route' => $route, 'icon' => $icon,
        'visible' => $allowed($permissions), 'active' => request()->routeIs(...($patterns ?? [$route])),
    ];
    $bookingAccess = !$isAgencyPortal && ($allowed(['cap-nhat-trang-thai-dat-tour']) || ($sidebarAdmin && $sidebarAdmin->hasRoleName(['quan-ly-van-hanh', 'nhan-vien-booking', 'cham-soc-khach-hang'])));
    $groups = [
        'operations' => ['label' => 'Vận hành tour', 'icon' => 'route', 'items' => [
            $item('Quản lý tour', 'tour.index', 'map-marked-alt', ['quan-ly-tour'], ['tour.*', 'admin.tour.*']),
            $item('Lịch khởi hành', 'tour.calendar', 'calendar-alt', ['quan-ly-tour']),
            $item('Tin nhắn', 'admin.messages.index', 'comments', ['quan-ly-tin-nhan'], ['admin.messages.*']),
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
    $agencyLinks = [];
    if ($isAgencyPortal && $sidebarAdmin && $sidebarAdmin->can('quan-ly-dai-ly') && \App\Models\Agency::where('user_id', $sidebarAdmin->id)->where('active', true)->exists()) {
        $agencyLinks = [
            array_merge($item('Hồ sơ đại lý', 'agency.profile.show', 'id-card', []), ['visible' => true]),
            array_merge($item('Thống kê & tài chính', 'agency.dashboard', 'chart-line', []), ['visible' => true]),
            array_merge($item('Phân tích tour', 'agency.research.index', 'lightbulb', [], ['agency.research.*']), ['visible' => true]),
            array_merge($item('Tour & khởi hành', 'agency.tours.index', 'route', [], ['agency.tours.*', 'agency.tour.*']), ['visible' => true]),
            array_merge($item('Đăng ký & hành khách', 'agency.bookings.index', 'clipboard-list', [], ['agency.bookings.*']), ['visible' => true]),
            array_merge($item('Khách hàng quay lại', 'agency.customers.index', 'users', [], ['agency.customers.*']), ['visible' => true]),
            array_merge($item('Tin nhắn', 'agency.messages.index', 'comments', [], ['agency.messages.*']), ['visible' => true]),
        ];
        unset($groups['system']);
    }
    $opened = false;
@endphp
<aside class="main-sidebar sidebar-dark-primary elevation-4">
    <div class="sidebar">
        <div class="sidebar-layout">
        @if($allowed(['xem-dashboard']))
            <a href="{{ route('admin.home') }}" class="sidebar-caption sidebar-home-link" aria-label="Miu Travel · Bảng điều khiển" title="Mở bảng điều khiển" @if(request()->routeIs('admin.home')) aria-current="page" @endif><span class="sidebar-caption__mark"><i class="fas fa-compass" aria-hidden="true"></i></span><span>Miu Travel<small>Không gian quản trị</small></span></a>
        @else
            <div class="sidebar-caption"><span class="sidebar-caption__mark"><i class="fas fa-compass" aria-hidden="true"></i></span><span>Miu Travel<small>Không gian quản trị</small></span></div>
        @endif
        <nav aria-label="Điều hướng quản trị" class="admin-navigation">
            @foreach($agencyLinks as $link)
                <a href="{{ route($link['route']) }}" class="sidebar-dashboard sidebar-agency-link {{ $link['active'] ? 'active' : '' }}" @if($link['active']) aria-current="page" @endif><i class="fas fa-{{ $link['icon'] }}" aria-hidden="true"></i><span>{{ $link['label'] }}</span></a>
            @endforeach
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
        <div class="admin-sidebar-footer">
            <div class="admin-sidebar-note">
                <strong>Mỗi ngày,<br>một hành trình mới.</strong>
                <p>Khám phá trải nghiệm<br>cùng Miu Travel.</p>
                <svg class="admin-sidebar-note__scene" viewBox="0 0 200 72" fill="none" aria-hidden="true" focusable="false">
                    <circle cx="159" cy="17" r="11" fill="#FFD184"/>
                    <path d="M0 56L43 16L81 56L118 29L168 65H0Z" fill="#DCC8FA"/>
                    <path d="M0 65L39 42L78 64L125 22L200 65V72H0Z" fill="#BFEADD"/>
                    <path d="M84 72C128 50 92 51 125 31" stroke="white" stroke-width="4" stroke-linecap="round"/>
                    <path d="M16 24C43 0 67 38 94 16" stroke="#A47CE4" stroke-width="1.5" stroke-dasharray="3 5" stroke-linecap="round"/>
                    <path d="M91 9L110 5L103 23L100 15L91 9Z" fill="#8B5CF6"/>
                    <path d="M100 15L110 5" stroke="white" stroke-width="1.2" stroke-linecap="round"/>
                </svg>
                <a class="admin-sidebar-note__link" href="{{ route('page.home') }}" target="_blank" rel="noopener noreferrer">
                    Xem website <i class="fas fa-external-link-alt" aria-hidden="true"></i><span class="sr-only"> (mở trong tab mới)</span>
                </a>
            </div>
        </div>
        </div>
    </div>
</aside>
