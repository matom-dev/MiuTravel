<footer class="ftco-footer ftco-no-pt" style="position:relative;">
    <div class="container" style="position:relative;z-index:1;">
        <div class="row mb-4">
            <div class="col-12 col-sm-6 col-md pt-5">
                <div class="ftco-footer-widget pt-md-5 mb-4">
                    <div class="footer-logo">
                        <img src="{{ asset('page/images/logo.png') }}" alt="MIU Travel">
                    </div>
                    <p style="color:#667085;font-size:17px;line-height:1.75;margin-bottom:24px;">
                        {{ __('Website Miu Travel cho phép đặt các tour du lịch trong và ngoài nước. Hành trình đáng nhớ bắt đầu từ đây.') }}
                    </p>
                    <ul class="ftco-footer-social list-unstyled" style="display:flex;gap:8px;">
                        <li><a href="https://www.facebook.com/toantrung.tomle" target="_blank" title="Facebook"><span
                                    class="fa fa-facebook"></span></a></li>
                        <li><a href="https://www.instagram.com/donald.trunq/" target="_blank" title="Instagram"><span
                                    class="fa fa-instagram"></span></a></li>
                        <li><a href="#" title="Youtube"><span class="fa fa-youtube-play"></span></a></li>
                        <li><a href="#" title="Twitter"><span class="fa fa-twitter"></span></a></li>
                    </ul>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md pt-5">
                <div class="ftco-footer-widget pt-md-5 mb-4 ml-md-4">
                    <h2 class="ftco-heading-2" style="color:#111827;font-weight:700;">{{ __('Chính sách') }}</h2>
                    <ul class="list-unstyled">
                        <li><a href="#" style="color:#667085;font-size:17px;">{{ __('Yêu cầu trực tuyến') }}</a></li>
                        <li><a href="#" style="color:#667085;font-size:17px;">{{ __('Thắc mắc chung') }}</a></li>
                        <li><a href="#" style="color:#667085;font-size:17px;">{{ __('Thông tin kết nối lưu trú') }}</a></li>
                        <li><a href="#" style="color:#667085;font-size:17px;">{{ __('Quyền riêng tư & Chính sách') }}</a></li>
                        <li><a href="#" style="color:#667085;font-size:17px;">{{ __('Chính sách hoàn tiền') }}</a></li>
                        <li><a href="#" style="color:#667085;font-size:17px;">{{ __('Gọi cho chúng tôi') }}</a></li>
                    </ul>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md pt-5">
                <div class="ftco-footer-widget pt-md-5 mb-4">
                    <h2 class="ftco-heading-2" style="color:#111827;font-weight:700;">{{ __('Lĩnh vực') }}</h2>
                    <ul class="list-unstyled">
                        <li><a href="{{ route('tour') }}" style="color:#667085;font-size:17px;">{{ __('Thám hiểm') }}</a></li>
                        <li><a href="{{ route('hotel') }}" style="color:#667085;font-size:17px;">{{ __('Khách sạn & Nhà hàng') }}</a></li>
                        <li><a href="{{ route('tour') }}" style="color:#667085;font-size:17px;">{{ __('Bãi Biển') }}</a></li>
                        <li><a href="{{ route('tour') }}" style="color:#667085;font-size:17px;">{{ __('Thiên nhiên') }}</a></li>
                        <li><a href="{{ route('tour') }}" style="color:#667085;font-size:17px;">{{ __('Cắm trại') }}</a></li>
                        <li><a href="{{ route('tour') }}" style="color:#667085;font-size:17px;">{{ __('Sự kiện') }}</a></li>
                    </ul>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md pt-5">
                <div class="ftco-footer-widget pt-md-5 mb-4">
                    <h2 class="ftco-heading-2" style="color:#111827;font-weight:700;">{{ __('Thông tin liên hệ') }}</h2>
                    <div class="block-23 mb-3">
                        <ul>
                            <li>
                                <span class="icon fa fa-map-marker" style="color:var(--primary);"></span>
                                <span class="text" style="color:#667085;font-size:17px;">{{ __('Lô 41 Khu H2, Lý Thánh Tông, An Hải, TP.Đà Nẵng') }}</span>
                            </li>
                            <li>
                                <a href="tel:0886733538" style="color:#667085;font-size:17px;">
                                    <span class="icon fa fa-phone" style="color:var(--primary);"></span>
                                    <span class="text">0886 733 538</span>
                                </a>
                            </li>
                            <li>
                                <a href="mailto:letoantrung73@gmail.com" style="color:#667085;font-size:17px;">
                                    <span class="icon fa fa-envelope" style="color:var(--primary);"></span>
                                    <span class="text">letoantrung73@gmail.com</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <div class="row" style="border-top:1px solid rgba(15,23,42,.1);padding-top:20px;padding-bottom:16px;">
            <div class="col-md-12 text-center">
                <p style="color:#667085;font-size:15px;margin:0;">
                    Copyright &copy;
                    <script>document.write(new Date().getFullYear());</script> Miu Travel &mdash; {{ __('Thiết kế với') }} <i
                        class="fa fa-heart" style="color:var(--primary);" aria-hidden="true"></i> {{ __('tại Việt Nam') }}
                </p>
            </div>
        </div>
    </div>
</footer>
