@extends('admin.agency.layout')
@section('agency-body')
    <section class="agency-panel" id="reports">
        <div class="agency-panel__head">
            <div>
                <h2><i class="fas fa-chart-line text-info mr-2"></i>Thống kê & tài chính</h2>
                <p class="agency-muted mt-1 mb-0">Chỉ gồm dữ liệu của {{ $agency->name }}</p>
            </div>
            <button type="button" class="btn btn-outline-primary btn-sm" data-admin-filter-toggle aria-expanded="false"
                aria-controls="agency-report-filter-panel" hidden>
                <i class="fas fa-filter mr-1" aria-hidden="true"></i><span data-admin-filter-label>Hiện bộ lọc</span>
            </button>
        </div>
        <div class="agency-panel__body">
            <x-admin.filter-disclosure id="agency-report-filter-panel" class="mb-4">
                <form method="get" action="{{ route('agency.dashboard') }}" class="p-3" id="agency-report-filters">
                    <div class="agency-fields">
                        <label>Nội dung biểu đồ<select class="form-control" name="chart_type">
                                <option value="collected" @selected($revenueChart['type'] === 'collected')>Tiền đã thu
                                </option>
                                <option value="revenue" @selected($revenueChart['type'] === 'revenue')>Doanh thu ghi nhận
                                </option>
                            </select></label>
                        <label>Từ ngày<input class="form-control" type="date" name="from"
                                value="{{ request('from') }}"></label><label>Đến ngày<input class="form-control" type="date"
                                name="to" value="{{ request('to') }}"></label>
                        <label>Tháng<select class="form-control" name="month">
                                <option value="">Tất cả tháng</option>@for($month = 1; $month <= 12; $month++)
                                    <option value="{{ $month }}" @selected((string) request('month') === (string) $month)>Tháng
                                        {{ $month }}
                                </option>@endfor
                            </select></label><label>Năm<input class="form-control" type="number" min="2000" max="2100"
                                name="year" placeholder="Ví dụ: 2026" value="{{ request('year') }}"></label>
                        <label>Tour<select class="form-control" name="tour_id">
                                <option value="">Tất cả tour</option>@foreach($tours as $tour)
                                    <option value="{{ $tour->id }}" @selected((string) request('tour_id') === (string) $tour->id)>
                                        {{ $tour->t_title }}
                                </option>@endforeach
                            </select></label>
                        <label>Đợt khởi hành<select class="form-control" name="schedule_id">
                                <option value="">Tất cả đợt</option>
                                @foreach($tours as $tour)@foreach($tour->schedules as $schedule)
                                    <option value="{{ $schedule->id }}" @selected((string) request('schedule_id') === (string) $schedule->id)>{{ $tour->t_title }} ·
                                        {{ substr($schedule->ts_start_date, 0, 10) }}
                                </option>@endforeach @endforeach
                            </select></label>
                    </div><button class="btn btn-primary mt-3"><i class="fas fa-filter mr-1"></i> Lọc dữ liệu</button><a
                        class="btn btn-link mt-3" href="{{ route('agency.dashboard') }}">Xóa bộ lọc</a>
                </form>
            </x-admin.filter-disclosure>
            <div class="agency-metrics agency-report-summary mb-3">
                @foreach($chartColumns as $key => $label)
                    <div class="agency-metric money">
                        <span>{{ $label }} · {{ $revenueChart['year'] }}</span>
                        <div class="agency-metric-value"><strong>{{ number_format(array_sum($revenueChart[$key]), 0, ',', '.') }}</strong><small>VND</small></div>
                    </div>
                @endforeach
            </div>
            <div class="agency-report-charts">
                @include('admin.agency._revenue-chart', ['chart' => $revenueChart, 'daily' => false, 'hasData' => $chartHasData, 'canvasId' => 'agency-revenue-chart'])
                @include('admin.agency._revenue-chart', ['chart' => $dailyChart, 'daily' => true, 'hasData' => $dailyChartHasData, 'canvasId' => 'agency-daily-revenue-chart'])
            </div>
            <div class="agency-metrics">
                @foreach($metrics as $label => $value)@php $money = in_array($label, ['Giá trị đặt tour', 'Tiền đã thu', 'Tiền đã hoàn', 'Doanh thu ghi nhận', 'Phí nền tảng', 'Đại lý được hưởng', 'Thực thu ròng']); @endphp
                    <div class="agency-metric {{ $money ? 'money' : '' }}">
                        <span>{{ $label }}</span>
                        <div class="agency-metric-value"><strong>{{ number_format($value, 0, ',', '.') }}</strong>@if($money)<small>VND</small>@endif</div>
                </div>@endforeach
            </div>
            <div class="mt-4">@include('admin.agency._tour-statistics')</div>
            <p class="agency-muted mt-3 mb-0">Mỗi trạng thái được đếm riêng, theo đại lý đã lưu khi đặt; đổi đại lý của tour
                không chuyển đơn cũ. Lượt đăng ký và trạng thái áp dụng bộ lọc theo ngày tạo; thu/hoàn theo ngày giao dịch;
                doanh thu ghi nhận theo ngày hoàn tất; doanh thu từng tour theo ngày thanh toán đủ. VNPay đã thanh toán được cộng tự động.</p>
        </div>
    </section>
@endsection

@section('script')
    <script src="{{ asset('admin/plugins/chart.js/Chart.min.js') }}"></script>
    <script>
        (function () {
            if (typeof Chart === 'undefined') return;
            var columns = @json($chartColumns);
            var keys = Object.keys(columns);
            var money = function (value) { return new Intl.NumberFormat('vi-VN').format(value) + ' VND'; };
            var renderChart = function (id, data, daily) {
                var canvas = document.getElementById(id);
                if (!canvas) return;
                var color = daily ? '#087f6a' : '#7541e8';
                new Chart(canvas.getContext('2d'), {
                    type: daily ? 'line' : 'bar',
                    data: { labels: data.labels, datasets: [{ label: columns[keys[0]], data: data[keys[0]], backgroundColor: daily ? '#087f6a18' : color, borderColor: color, borderWidth: 2, fill: daily, lineTension: 0, pointRadius: daily && data.labels.length <= 31 ? 3 : 0, pointHitRadius: 8 }] },
                    options: {
                        responsive: true, maintainAspectRatio: false,
                        legend: { display: false },
                        scales: {
                            xAxes: [{ ticks: { autoSkip: true, maxTicksLimit: daily ? 10 : 12, maxRotation: 0 } }],
                            yAxes: [{ ticks: { beginAtZero: true, callback: function (value) { return new Intl.NumberFormat('vi-VN', { notation: 'compact' }).format(value); } }, scaleLabel: { display: true, labelString: 'VND' } }]
                        },
                        tooltips: {
                            callbacks: {
                                title: function (items) { return items.length ? (data.date_labels || data.labels)[items[0].index] : ''; },
                                label: function (item) { return columns[keys[0]] + ': ' + money(data[keys[0]][item.index]); },
                                afterLabel: function (item) { return keys.slice(1).map(function (key) { return columns[key] + ': ' + money(data[key][item.index]); }); }
                            }
                        }
                    }
                });
            };
            renderChart('agency-revenue-chart', @json($revenueChart), false);
            renderChart('agency-daily-revenue-chart', @json($dailyChart), true);
        })();
    </script>
@endsection
