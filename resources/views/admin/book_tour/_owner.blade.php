@if($booking->agency_id)
    Đại lý trên đơn: {{ $booking->agency?->name ?? 'Đại lý #'.$booking->agency_id }}
@elseif($booking->tour?->agency_id)
    <span class="text-warning">Chưa gắn đại lý trên đơn</span> · Tour hiện thuộc {{ $booking->tour->agency?->name ?? 'Đại lý #'.$booking->tour->agency_id }}
@else
    Nền tảng
@endif
