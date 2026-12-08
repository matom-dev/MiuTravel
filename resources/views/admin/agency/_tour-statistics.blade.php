<div class="agency-tour-statistics-grid">
    <section class="agency-tour-statistics-card" aria-labelledby="agency-top-tours-title">
        <header class="agency-tour-statistics-head">
            <div><h3 id="agency-top-tours-title"><i class="fas fa-fire mr-2" aria-hidden="true"></i>Tour được đặt nhiều nhất</h3><p>5 tour dẫn đầu theo bộ lọc ngày tạo đơn. Chỉ tính đơn còn hiệu lực.</p></div>
        </header>
        <div class="agency-scroll">
            <table class="agency-table agency-tour-statistics-table">
                <thead><tr><th scope="col" class="text-center">STT</th><th scope="col">Tour</th><th scope="col" class="text-right">Số đơn</th><th scope="col" class="text-right">Khách</th></tr></thead>
                <tbody>
                    @forelse($tourStatistics['topTours'] as $row)
                        <tr>
                            <td class="text-center">{{ $loop->iteration }}</td>
                            <td><a href="{{ route('agency.bookings.index', ['tour_id' => $row['tour_id']]) }}">{{ $row['title'] }}</a>@unless($row['managed'])<small class="d-block agency-muted">Đơn thuộc lịch sử đại lý</small>@endunless</td>
                            <td class="text-right font-weight-bold">{{ number_format($row['bookings']) }}</td><td class="text-right">{{ number_format($row['guests']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="agency-tour-statistics-empty">Chưa có đơn hợp lệ trong khoảng thời gian đã chọn.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    <section class="agency-tour-statistics-card" id="agency-upcoming-departures" aria-labelledby="agency-upcoming-title">
        <header class="agency-tour-statistics-head">
            <div><h3 id="agency-upcoming-title"><i class="fas fa-calendar-alt mr-2" aria-hidden="true"></i>Chuyến sắp khởi hành</h3><p>{{ $tourStatistics['upcomingDepartures']->total() }} chuyến · 7 ngày tới ({{ $tourStatistics['upcomingStart']->format('d/m') }} – {{ $tourStatistics['upcomingEnd']->format('d/m') }}).</p></div>
        </header>
        <p class="agency-tour-statistics-note">Đơn đã xác nhận / thanh toán của tour đang quản lý. Áp dụng bộ lọc tour và đợt khởi hành.</p>
        <div class="agency-scroll">
            <table class="agency-table agency-tour-statistics-table">
                <thead><tr><th scope="col" class="text-center">STT</th><th scope="col">Tour / khởi hành</th><th scope="col" class="text-right">Số đơn</th><th scope="col" class="text-right">Khách</th></tr></thead>
                <tbody>
                    @forelse($tourStatistics['upcomingDepartures'] as $departure)
                        <tr>
                            <td class="text-center">{{ $tourStatistics['upcomingDepartures']->firstItem() + $loop->index }}</td>
                            <td><a href="{{ route('agency.bookings.index', ['tour_id' => $departure->ts_tour_id, 'schedule_id' => $departure->id]) }}">{{ $departure->tour->t_title }}</a><small class="d-block agency-tour-statistics-date">{{ \Carbon\Carbon::parse($departure->ts_start_date)->format('d/m/Y') }} – {{ \Carbon\Carbon::parse($departure->ts_end_date)->format('d/m/Y') }}</small></td>
                            <td class="text-right font-weight-bold">{{ number_format($departure->bookings_count) }}</td><td class="text-right">{{ number_format($departure->guests_count) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="agency-tour-statistics-empty">Chưa có chuyến đã chốt sắp khởi hành trong 7 ngày tới.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($tourStatistics['upcomingDepartures']->hasPages())<div class="agency-tour-statistics-pagination">{{ $tourStatistics['upcomingDepartures']->links() }}</div>@endif
    </section>
</div>
<section class="agency-tour-statistics-card mt-3" id="agency-tour-revenues" aria-labelledby="agency-tour-revenues-title">
    <header class="agency-tour-statistics-head">
        <div><h3 id="agency-tour-revenues-title"><i class="fas fa-coins mr-2" aria-hidden="true"></i>Doanh thu từng tour</h3><p>{{ $tourStatistics['tourRevenues']->total() }} tour · Đơn đã thanh toán đủ, kể cả đã hoàn tất, theo ngày thanh toán và bộ lọc đã chọn. Đơn vị: VND.</p></div>
    </header>
    <div class="agency-scroll">
        <table class="agency-table agency-tour-revenue-table">
            <thead><tr><th scope="col" class="text-center">STT</th><th scope="col">Tour</th><th scope="col" class="text-right">Đơn đã thanh toán</th><th scope="col" class="text-right">Doanh thu</th><th scope="col" class="text-right">Phí nền tảng</th><th scope="col" class="text-right">Đại lý được hưởng</th></tr></thead>
            <tbody>
                @forelse($tourStatistics['tourRevenues'] as $row)
                    <tr>
                        <td class="text-center">{{ $tourStatistics['tourRevenues']->firstItem() + $loop->index }}</td>
                        <td>{{ $row['title'] }}@unless($row['managed'])<small class="d-block agency-muted">Đơn thuộc lịch sử đại lý</small>@endunless</td>
                        <td class="text-right">{{ number_format($row['bookings']) }}</td>
                        <td class="text-right text-nowrap font-weight-bold">{{ number_format($row['revenue'], 0, ',', '.') }}</td><td class="text-right text-nowrap">{{ number_format($row['commission'], 0, ',', '.') }}</td><td class="text-right text-nowrap">{{ number_format($row['net'], 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="agency-tour-statistics-empty">Chưa có tour phù hợp với bộ lọc.</td></tr>
                @endforelse
            </tbody>
            @if($tourStatistics['tourRevenues']->total())
                <tfoot><tr><th colspan="2" scope="row">Tổng theo bộ lọc (tất cả trang)</th><td class="text-right">{{ number_format($tourStatistics['tourRevenueTotals']['bookings']) }}</td>@foreach(['revenue', 'commission', 'net'] as $key)<td class="text-right text-nowrap">{{ number_format($tourStatistics['tourRevenueTotals'][$key], 0, ',', '.') }}</td>@endforeach</tr></tfoot>
            @endif
        </table>
    </div>
    @if($tourStatistics['tourRevenues']->hasPages())<div class="agency-tour-statistics-pagination">{{ $tourStatistics['tourRevenues']->links() }}</div>@endif
</section>
