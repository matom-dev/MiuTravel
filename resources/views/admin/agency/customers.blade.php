@extends('admin.agency.layout')
@section('title', 'Khách hàng quay lại · ' . $agency->name)
@section('agency-body')
    @if(session('error'))
    <div class="alert alert-danger" role="alert">{{ session('error') }}</div>@endif
    <section class="agency-panel" aria-labelledby="loyalty-settings-title">
        <div class="agency-panel__head">
            <h2 id="loyalty-settings-title">Ưu đãi tự động</h2><span
                class="badge badge-{{ $setting->enabled ? 'success' : 'secondary' }}">{{ $setting->enabled ? 'Đang bật' : 'Đang tắt' }}</span>
        </div>
        <div class="agency-panel__body">
            <form method="post" action="{{ route('agency.customers.settings') }}">@csrf
                <input type="hidden" name="enabled" value="0">
                <label class="mb-3"><input type="checkbox" name="enabled" value="1" @checked(old('enabled', $setting->enabled))> Bật tự động gửi mã cho khách đủ điều kiện</label>
                <div class="agency-fields">
                    <label>Số chuyến hoàn tất để nhận mã<input class="form-control" type="number" name="trip_threshold"
                            min="2" max="100" value="{{ old('trip_threshold', $setting->trip_threshold) }}"
                            required></label>
                    <label>Mức giảm (%)<input class="form-control" type="number" name="discount_percent" min="1" max="100"
                            value="{{ old('discount_percent', $setting->discount_percent) }}" required></label>
                    <label>Hạn dùng kể từ khi cấp (ngày)<input class="form-control" type="number" name="validity_days"
                            min="1" max="365" value="{{ old('validity_days', $setting->validity_days) }}" required></label>
                </div>
                <button class="btn btn-primary" type="submit">Lưu thiết lập ưu đãi</button>
            </form>
        </div>
    </section>
    <section class="agency-panel" aria-labelledby="returning-customers-title">
        <div class="agency-panel__head">
            <h2 id="returning-customers-title">Khách đã hoàn tất từ 2 chuyến</h2>
        </div>
        <div class="agency-panel__body">
            <x-admin.filter-disclosure>
                <form method="get" action="{{ route('agency.customers.index') }}" class="d-flex flex-wrap p-3"
                    style="gap:10px" role="search">
                    <label class="mb-0 flex-grow-1">Tìm khách hàng<input class="form-control" type="search" name="q"
                            maxlength="100" placeholder="Tên hoặc email" value="{{ request('q') }}"></label>
                    <label class="mb-0">Điều kiện nhận mã<select class="form-control" name="eligible">
                            <option value="">Tất cả khách quay lại</option>
                            <option value="1" @selected(request('eligible') === '1')>Đủ số chuyến nhận mã tiếp theo</option>
                        </select></label>
                    <button class="btn btn-outline-primary align-self-end" type="submit">Lọc khách hàng</button>
                </form>
            </x-admin.filter-disclosure>
            <div class="agency-scroll">
                <table class="agency-table">
                    <thead>
                        <tr>
                            <th scope="col" class="text-center text-nowrap">STT</th>
                            <th>Khách hàng</th>
                            <th>Chuyến hoàn tất</th>
                            <th>Chuyến gần nhất</th>
                            <th>Ưu đãi tiếp theo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($customers as $customer)
                            @php $nextMilestone = (int) $customer->last_reward_trips + $setting->trip_threshold; @endphp
                            <tr>
                                <td class="text-center">{{ $customers->firstItem() + $loop->index }}</td>
                                <td><strong>{{ $customer->name }}</strong>
                                    <div class="agency-muted">{{ $customer->email }}</div>
                                </td>
                                <td>{{ $customer->completed_trips }} chuyến</td>
                                <td>{{ \Carbon\Carbon::parse($customer->last_trip_at)->format('d/m/Y') }}</td>
                                <td>@if((int) $customer->status !== 1)<span class="text-muted">Tài khoản ngừng hoạt
                                động</span>@elseif($customer->completed_trips >= $nextMilestone)<span
                                            class="text-success">Đủ điều
                                        kiện{{ $setting->enabled ? ' · chờ cấp tự động' : ' · cần bật tự động' }}</span>@else
                                        Còn {{ $nextMilestone - $customer->completed_trips }} chuyến @endif</td>
                            </tr>
                        @empty<tr>
                            <td colspan="5" class="text-center text-muted py-4">Chưa có khách hàng quay lại phù hợp.</td>
                        </tr>@endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $customers->links() }}</div>
        </div>
    </section>
    <section class="agency-panel" aria-labelledby="loyalty-rewards-title">
        <div class="agency-panel__head">
            <h2 id="loyalty-rewards-title">Lịch sử cấp mã</h2><span class="agency-muted">Mã chỉ dùng cho tour của
                {{ $agency->name }}</span>
        </div>
        <div class="agency-panel__body agency-scroll">
            <table class="agency-table">
                <thead>
                    <tr>
                        <th scope="col" class="text-center text-nowrap">STT</th>
                        <th>Khách hàng / Mã</th>
                        <th>Ưu đãi</th>
                        <th>Ngày cấp / Hạn dùng</th>
                        <th>Trạng thái</th>
                        <th>Gửi đến khách</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rewards as $reward)
                        <tr>
                            <td class="text-center">{{ $rewards->firstItem() + $loop->index }}</td>
                            <td><strong>{{ $reward->user?->name }}</strong>
                                <div><code>{{ $reward->code }}</code></div>
                            </td>
                            <td>Giảm {{ $reward->discount_percent }}%<div class="agency-muted">Sau
                                    {{ $reward->completed_trips }} chuyến</div>
                            </td>
                            <td>{{ $reward->created_at->format('d/m/Y H:i') }}
                                <div class="agency-muted">Đến {{ $reward->expires_at->format('d/m/Y H:i') }}</div>
                            </td>
                            <td>{{ $reward->status_label }}</td>
                            <td>
                                <div>Đã gửi thông báo</div>
                                @if($reward->email_sent_at)<span class="text-success">Đã gửi
                                email</span>@elseif($reward->email_failed_at)<span class="text-danger">Gửi email thất bại</span>@if(!$reward->used_at && $reward->expires_at->isFuture())
                                            <form method="post" action="{{ route('agency.customers.retry-email', $reward->id) }}"
                                                class="mt-1">@csrf<button class="btn btn-sm btn-outline-primary">Gửi lại email</button>
                                    </form>@endif @elseif(!$reward->used_at && $reward->expires_at->isFuture())<span
                                class="agency-muted">Email đang chờ gửi</span>@else<span class="agency-muted">Email chưa
                                    gửi</span>@endif
                            </td>
                    </tr>@empty<tr>
                        <td colspan="6" class="text-center text-muted py-4">Chưa cấp mã ưu đãi khách hàng quay lại.</td>
                    </tr>@endforelse
                </tbody>
            </table>
            <div class="mt-3">{{ $rewards->links() }}</div>
        </div>
    </section>
@endsection