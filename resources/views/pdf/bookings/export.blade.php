@extends('pdf.bookings.layout')
@section('title', 'Danh sách đặt tour')
@section('footer-label', 'Danh sách đặt tour')
@section('content')
    @if($showHeader)
    <h1 class="export-title">Danh sách đặt tour</h1>
    <p class="intro">Danh sách theo bộ lọc đang áp dụng tại thời điểm xuất tài liệu.</p>
    <table class="summary"><tr>
        <td><div class="label">Tổng số đơn</div><div class="value">{{ number_format($totalBookings, 0, ',', '.') }} đơn</div></td>
        <td><div class="label">Tổng hành khách</div><div class="value">{{ number_format($totalGuests, 0, ',', '.') }} khách</div></td>
        <td><div class="label">Giá trị đơn (gồm đơn đã hủy)</div><div class="value accent">{{ number_format($totalPrice, 0, ',', '.') }} ₫</div></td>
    </tr></table>
    @endif

    @if($bookings->isEmpty())
        <div class="empty-state">Không có đơn đặt tour phù hợp với bộ lọc.</div>
    @else
        <table class="data-table export-table">
            <thead><tr>
                <th style="width: 6%" class="center row-number">STT</th>
                <th style="width: 16%">Mã đặt / Trạng thái</th>
                <th style="width: 18%">Khách hàng / Liên hệ</th>
                <th style="width: 26%">Tour / Lịch khởi hành</th>
                <th style="width: 6%" class="center">Khách</th>
                <th style="width: 14%" class="right">Tổng tiền (VNĐ)</th>
                <th style="width: 14%">Phụ trách</th>
            </tr></thead>
            <tbody>
                @foreach($bookings as $booking)
                    <tr>
                        <td class="center row-number">{{ $offset + $loop->iteration }}</td>
                        <td><div class="code">{{ $booking->display_code }}</div><div class="meta"><span class="badge status-{{ (int) $booking->b_status }}">{{ $statuses[(int) $booking->b_status] ?? 'Không rõ' }}</span></div></td>
                        <td><strong>{{ $booking->b_name ?: 'Chưa cập nhật' }}</strong><div class="meta">{{ $booking->b_phone ?: 'Chưa có SĐT' }}</div></td>
                        <td>
                            <div>{{ $booking->tour?->t_title ?: 'Tour không còn tồn tại' }}</div>
                            <div class="meta">Ngày đi: {{ $booking->b_start_date?->format('d/m/Y') ?: 'Chưa cập nhật' }}<br>Ngày về: {{ $booking->b_end_date?->format('d/m/Y') ?: 'Chưa cập nhật' }}</div>
                            @if($booking->b_cancel_reason)<div class="cancel-reason">Lý do hủy: {{ $booking->b_cancel_reason }}</div>@endif
                        </td>
                        <td class="center">{{ $booking->total_guests }}</td>
                        <td class="right amount"><strong>{{ number_format($booking->total_price, 0, ',', '.') }}</strong></td>
                        <td>{{ $booking->assignedStaff?->name ?: 'Chưa phân công' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if($isLastChunk)<p class="notice">Giá trị đơn là tổng chi phí đặt tour, bao gồm đơn đã hủy; không phải số tiền đã thu.</p>@endif
    @endif
@endsection
