<section id="tour-competitive-insights" class="tour-insights mb-4" aria-label="AI hỗ trợ xây dựng tour"
    data-endpoint="{{ route('agency.tour.insights') }}" data-prepare-endpoint="{{ route('agency.research.prepare') }}" data-tour-id="{{ $tour->id ?? '' }}">
    <div class="tour-insights__heading">
        <span class="tour-insights__icon"><i class="fas fa-lightbulb" aria-hidden="true"></i></span>
        <div><h3>AI hỗ trợ xây dựng tour</h3><p>Tìm tour tương tự trên nền tảng, phân tích ưu nhược điểm của đối thủ rồi xây dựng ưu đãi và chính sách riêng cho tour mới.</p></div>
    </div>
    <form id="tour-insight-criteria-form" novalidate>
    @csrf
    <div class="row">
        <div class="col-md-7 form-group">
            <label for="insight-keyword">Điểm đến hoặc hành trình cụ thể</label>
            <input id="insight-keyword" class="form-control" minlength="2" maxlength="120" placeholder="VD: Phong Nha, Động Thiên Đường">
            <small class="text-muted">Chỉ cần nhập điểm đến hoặc chọn địa điểm để bắt đầu. Bạn có thể tạo tour sau khi tham khảo.</small>
        </div>
        <div class="col-md-5 form-group">
            <label for="insight-location">Địa điểm <span class="text-muted font-weight-normal">(tùy chọn)</span></label>
            <select id="insight-location" class="form-control custom-select">
                <option value="">Tất cả địa điểm</option>
                @foreach($locations as $location)
                    <option value="{{ $location->id }}" @selected((string) ($tour->t_location_id ?? '') === (string) $location->id)>{{ $location->l_name }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <details class="tour-insights__costs mb-3">
        <summary>Thêm tiêu chí so sánh <span class="font-weight-normal">(tùy chọn)</span></summary>
        <div class="row mt-3">
            <div class="col-md-3 form-group"><label for="insight-days">Số ngày</label><input id="insight-days" type="number" min="1" max="60" step="1" class="form-control" placeholder="Chưa xác định" value="{{ isset($tour) ? $tour->effective_duration_days : '' }}"></div>
            <div class="col-md-3 form-group"><label for="insight-nights">Số đêm</label><input id="insight-nights" type="number" min="0" max="59" step="1" class="form-control" placeholder="Chưa xác định" value="{{ isset($tour) ? $tour->effective_duration_nights : '' }}"></div>
            <div class="col-md-6 form-group"><label for="insight-origin">Khởi hành từ</label><input id="insight-origin" maxlength="191" class="form-control" placeholder="VD: Đồng Hới" value="{{ $tour->t_starting_gate ?? '' }}"></div>
            <div class="col-md-6 form-group"><label for="insight-type">Loại tour</label><select id="insight-type" class="form-control custom-select"><option value="">Tất cả loại tour</option>@foreach(\App\Models\Tour::TOUR_TYPES as $key => $label)<option value="{{ $key }}" @selected(($tour->t_type ?? '') === $key)>{{ $label }}</option>@endforeach</select></div>
            <div class="col-md-6 form-group"><label for="insight-departure">Ngày đi dự kiến</label><input id="insight-departure" type="date" class="form-control" min="{{ today()->addDay()->toDateString() }}"><small class="text-muted">Có ngày đi: chỉ so sánh đợt mở đăng ký còn chỗ.</small></div>
        </div>
    </details>
    <details class="tour-insights__costs">
        <summary>Giá dự kiến & lợi nhuận <span class="font-weight-normal">(tùy chọn)</span></summary>
        <p class="small text-muted mt-2">Chi phí chỉ dùng để tính riêng cho đại lý, không gửi tới Gemini. Đây là phép tính tham khảo, không thay đổi giá của các đợt đã tạo.</p>
        <div class="row mt-3">
            <div class="col-md-8 form-group"><label for="insight-price">Giá người lớn dự kiến (VNĐ)</label><input id="insight-price" type="number" min="0" max="2000000000" step="1" class="form-control" placeholder="Chưa xác định" value="{{ $tour->t_price_adults ?? '' }}"></div>
            <div class="col-md-4 form-group"><label for="insight-sale">Giảm giá dự kiến (%)</label><input id="insight-sale" type="number" min="0" max="100" step="1" class="form-control" value="{{ $tour->t_sale ?? 0 }}"></div>
            <div class="col-md-4 form-group"><label for="insight-cost">Chi phí gốc / khách (VNĐ)</label><input id="insight-cost" type="number" min="0" max="2000000000" step="1" class="form-control" placeholder="Chưa xác định"></div>
            <div class="col-md-4 form-group"><label for="insight-extra-cost">Chi phí ưu đãi / khách (VNĐ)</label><input id="insight-extra-cost" type="number" min="0" max="2000000000" step="1" class="form-control" value="0"></div>
            <div class="col-md-4 form-group"><label for="insight-margin">Biên lợi nhuận tối thiểu (%)</label><input id="insight-margin" type="number" min="0" max="90" step="0.1" class="form-control" value="20" required></div>
        </div>
        <small class="text-muted d-block">Sau khi chọn thêm dịch vụ, hãy cập nhật chi phí ưu đãi rồi phân tích lại. Chi phí chưa được lưu cùng tour.</small>
    </details>
    <div class="tour-insights__actions mt-3">
        <button type="submit" id="insight-analyze" class="btn btn-primary"><i class="fas fa-search mr-1" aria-hidden="true"></i> Tìm tour tương tự</button>
        <span id="insight-state" class="text-muted small" role="status" aria-live="polite">Chỉ tham khảo dữ liệu đang công khai trên hệ thống.</span>
    </div>
    </form>
    <div id="insight-error" class="alert alert-danger mt-3 mb-0" role="alert" hidden></div>
    <div id="insight-result" class="mt-4" hidden>
        <div class="tour-insights__result-heading"><h3>Tour tương tự trên nền tảng</h3><span id="insight-mode" class="badge badge-light"></span></div>
        <p id="insight-notice" class="text-muted small mt-2"></p>
        <p id="insight-summary" class="mt-3"></p>
        <div class="tour-insights__actions mt-3"><button type="button" id="insight-use-criteria" class="btn btn-outline-primary">Chọn tiêu chí cho tour mới</button><a href="#insight-plan" id="insight-plan-link" hidden>Xem đề xuất đã chọn</a></div>
        <div id="insight-statistics" class="tour-insights__statistics mt-3"></div>
        <div id="insight-matches" class="mt-3"></div>
        <div id="insight-analysis-actions" class="tour-insights__analysis-actions mt-3" hidden>
            <div><strong>Chọn tour muốn phân tích cạnh tranh</strong><span id="insight-selected-count" class="text-muted small d-block" role="status" aria-live="polite"></span></div>
            <button type="button" id="insight-compare" class="btn btn-primary"><i class="fas fa-lightbulb mr-1" aria-hidden="true"></i> Phân tích ưu, nhược điểm với AI</button>
        </div>
        <div id="insight-competitors" class="mt-4"></div>
        <div id="insight-pricing" class="tour-insights__pricing mt-3"></div>
        <div id="insight-opportunities" class="mt-4"></div>
        <p id="insight-applied" class="text-success small mt-3 mb-0" role="status" aria-live="polite"></p>
        <p class="text-muted small mt-3 mb-0">Sửa từng gợi ý và chọn những nội dung phù hợp cho tour mới. Bấm “Tạo tour từ đề xuất” khi bạn sẵn sàng chuyển sang biểu mẫu tạo tour.</p>
    </div>
    <section id="insight-plan" class="tour-insights__plan mt-4" aria-label="Đề xuất đã chọn cho tour mới" hidden>
        <h3>Đề xuất đã chọn cho tour mới</h3>
        <div id="insight-plan-summary" class="small text-muted mt-2"></div>
        <ul id="insight-plan-services" class="tour-insights__chosen mt-3"></ul>
        <label for="insight-plan-policy" class="mt-2">Chính sách dự kiến</label>
        <textarea id="insight-plan-policy" class="form-control" rows="4" maxlength="10000" placeholder="Chọn hoặc tự bổ sung chính sách muốn dùng cho tour mới"></textarea>
        <div class="tour-insights__actions mt-3"><span class="small text-muted">Bạn sẽ kiểm tra và bổ sung thông tin tại trang tạo tour trước khi lưu.</span><button type="button" id="insight-create-tour" class="btn btn-primary">Tạo tour từ đề xuất</button></div>
        <p id="insight-transfer-error" class="text-danger small mt-2 mb-0" role="alert" hidden></p>
    </section>
</section>
