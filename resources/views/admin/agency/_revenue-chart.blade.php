<section class="agency-report-chart" aria-label="{{ reset($chartColumns) }} theo {{ $daily ? 'ngày' : 'tháng' }} năm {{ $chart['year'] }}">
    <header class="agency-report-chart-head">
        <h3><i class="fas {{ $daily ? 'fa-chart-line' : 'fa-chart-bar' }} mr-2" aria-hidden="true"></i>Theo {{ $daily ? 'ngày' : 'tháng' }}</h3>
        <span class="agency-report-period">{{ $daily ? $chart['period_label'] : 'Năm '.$chart['year'] }}</span>
    </header>
    @if($hasData)
        <div class="agency-report-canvas"><canvas id="{{ $canvasId }}" role="img" aria-label="{{ reset($chartColumns) }} theo {{ $daily ? 'ngày · '.$chart['period_label'] : '12 tháng năm '.$chart['year'] }}">Xem bảng số liệu bên dưới.</canvas></div>
    @else
        <div class="alert alert-info mb-0" role="status">
            @if($revenueChart['type'] === 'collected')
                Chưa có khoản thu hoặc hoàn tiền trong {{ $daily ? 'khoảng ngày này' : 'năm và bộ lọc đã chọn' }}.
            @else
                Chưa có doanh thu ghi nhận trong {{ $daily ? 'khoảng ngày này' : 'năm và bộ lọc đã chọn' }}.
            @endif
        </div>
    @endif
    <details class="mt-3">
        <summary>Xem bảng số liệu theo {{ $daily ? 'ngày' : 'tháng' }}</summary>
        <div class="agency-scroll">
            <table class="agency-table">
                <thead><tr><th scope="col" class="text-center text-nowrap">STT</th><th scope="col">{{ $daily ? 'Ngày' : 'Tháng' }}</th>@foreach($chartColumns as $label)<th scope="col">{{ $label }} (VND)</th>@endforeach</tr></thead>
                <tbody>
                    @forelse(($chart['date_labels'] ?? $chart['labels']) as $index => $label)
                        <tr><td class="text-center">{{ $loop->iteration }}</td><td>{{ $label }}</td>@foreach($chartColumns as $key => $columnLabel)<td>{{ number_format($chart[$key][$index], 0, ',', '.') }}</td>@endforeach</tr>
                    @empty
                        <tr><td colspan="{{ count($chartColumns) + 2 }}" class="text-center text-muted">Không có ngày phù hợp với bộ lọc.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </details>
</section>
