<!doctype html>
<html lang="vi"><head><meta charset="utf-8"><title>Ưu đãi khách hàng quay lại</title></head>
<body style="font-family:Arial,sans-serif;line-height:1.7;color:#26394a;max-width:600px;margin:30px auto;padding:24px">
    <h1 style="font-size:24px">Cảm ơn bạn đã đồng hành cùng {{ $reward->agency->name }}</h1>
    <p>Xin chào {{ $reward->user->name }}, bạn đã hoàn tất {{ $reward->completed_trips }} chuyến đi cùng đại lý.</p>
    <p>Đại lý tặng bạn mã <strong style="font-size:22px">{{ $reward->code }}</strong>, giảm <strong>{{ $reward->discount_percent }}%</strong> cho một lần đặt tour tiếp theo của đại lý.</p>
    <p>Hạn dùng: <strong>{{ $reward->expires_at->format('d/m/Y H:i') }}</strong> (giờ Việt Nam).</p>
    <p>Đăng nhập bằng tài khoản nhận mã, chọn tour và đợt khởi hành của {{ $reward->agency->name }}, nhập mã tại ô Mã giảm giá rồi bấm Áp dụng.</p>
    <p>Mã dùng một lần khi tạo đơn, không cộng dồn với mã khác và không được cấp lại khi hủy đơn.</p>
    <p><a href="{{ route('my.discounts') }}">Xem mã giảm giá của tôi</a></p>
</body></html>
