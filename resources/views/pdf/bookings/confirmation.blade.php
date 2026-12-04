@extends('pdf.bookings.layout')
@section('title', 'Phiếu xác nhận đặt tour')
@section('footer-label', 'Phiếu xác nhận đặt tour')
@section('content')
    <div class="eyebrow">MÃ ĐẶT TOUR &nbsp; / &nbsp; {{ $booking->display_code }}</div>
    <h1>Phiếu xác nhận đặt tour</h1>
    <p class="intro">Vui lòng cung cấp mã đặt tour khi cần hỗ trợ thông tin chuyến đi.</p>

    <table class="summary">
        <tr>
            <td style="width: 35%"><div class="label">Trạng thái đơn</div><span class="badge status-{{ (int) $booking->b_status }}">{{ $statusLabel }}</span></td>
            <td style="width: 24%"><div class="label">Tổng hành khách</div><div class="value">{{ $booking->total_guests }} khách</div></td>
            <td><div class="label">Tổng tiền (VNĐ)</div><div class="value accent">{{ number_format($booking->total_price, 0, ',', '.') }} ₫</div></td>
        </tr>
    </table>

    <div class="section">
        <h2><span class="section-number">01</span> Thông tin chuyến đi</h2>
        <div class="tour-name">{{ $booking->tour?->t_title ?: 'Tour không còn tồn tại' }}</div>
        <table class="details">
            <tr>
                <td style="width: 22%"><div class="label">Ngày khởi hành</div><div class="field-value">{{ $booking->b_start_date?->format('d/m/Y') ?: 'Chưa cập nhật' }}</div></td>
                <td style="width: 22%"><div class="label">Ngày về</div><div class="field-value">{{ $booking->b_end_date?->format('d/m/Y') ?: 'Chưa cập nhật' }}</div></td>
                <td><div class="label">Điểm đón / địa chỉ đón</div><div class="field-value">{{ $booking->b_address ?: 'Chưa cập nhật' }}</div></td>
            </tr>
        </table>
    </div>

    <div class="section">
        <h2><span class="section-number">02</span> Khách hàng và liên hệ</h2>
        <table class="details">
            <tr>
                <td style="width: 35%"><div class="label">Người đặt tour</div><div class="field-value">{{ $booking->b_name ?: 'Chưa cập nhật' }}</div></td>
                <td style="width: 25%"><div class="label">Số điện thoại</div><div class="field-value">{{ $booking->b_phone ?: 'Chưa cập nhật' }}</div></td>
                <td><div class="label">Email</div><div class="field-value">{{ $booking->b_email ?: 'Chưa cập nhật' }}</div></td>
            </tr>
        </table>
    </div>

    <div class="section">
        <h2><span class="section-number">03</span> Chi phí hành khách</h2>
        <table class="data-table">
            <thead><tr>
                <th style="width: 38%">Nhóm hành khách</th>
                <th style="width: 12%" class="center">Số lượng</th>
                <th style="width: 24%" class="right">Đơn giá (VNĐ)</th>
                <th style="width: 26%" class="right">Thành tiền (VNĐ)</th>
            </tr></thead>
            <tbody>
                @foreach([
                    ['Người lớn', 'b_number_adults', 'b_price_adults'],
                    ['Trẻ em (6-12 tuổi)', 'b_number_children', 'b_price_children'],
                    ['Trẻ nhỏ (2-6 tuổi)', 'b_number_child6', 'b_price_child6'],
                    ['Em bé (dưới 2 tuổi)', 'b_number_child2', 'b_price_child2'],
                ] as [$label, $quantity, $price])
                    @if($booking->$quantity > 0)
                        <tr>
                            <td>{{ $label }}</td><td class="center">{{ (int) $booking->$quantity }}</td>
                            <td class="right amount">{{ number_format((int) $booking->$price, 0, ',', '.') }}</td>
                            <td class="right amount">{{ number_format((int) $booking->$quantity * (int) $booking->$price, 0, ',', '.') }}</td>
                        </tr>
                    @endif
                @endforeach
            </tbody>
        </table>
        <table class="total"><tr><td>Tổng cộng <span class="muted">({{ $booking->total_guests }} khách)</span></td><td class="right amount">{{ number_format($booking->total_price, 0, ',', '.') }} ₫</td></tr></table>
    </div>

    @if($booking->b_note)
        <div class="note"><h2>Yêu cầu của khách hàng</h2><p>{{ $booking->b_note }}</p></div>
    @endif
    @if($booking->b_cancel_reason)
        <div class="note note-danger"><h2>Lý do hủy đơn</h2><p>{{ $booking->b_cancel_reason }}</p></div>
    @endif
@endsection
