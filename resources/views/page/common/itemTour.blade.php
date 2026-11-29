@if($tour->is_publicly_visible)
<?php
    $salePrice = $tour->t_price_adults - ($tour->t_price_adults * $tour->t_sale / 100);
    $introText = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(preg_replace('/<[^>]+>/', ' ', public_content($tour->t_content) ?: public_content($tour->t_description) ?: '')), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    $isBookable = $tour->is_bookable;
?>
<div class="{{ !isset($itemTour) ? 'col-sm-6 col-lg-3' : '' }} ftco-animate fadeInUp ftco-animated {{ isset($itemTour) ? $itemTour : '' }}" style="margin-bottom: 20px;">
    <div class="tour-card">
        {{-- Ảnh thumbnail --}}
        <a href="{{ route('tour.detail', ['id' => $tour->id, 'slug' => safeTitle($tour->t_title)]) }}"
           class="tour-card__img"
           style="background-image: url({{ $tour->t_image ? asset(pare_url_file($tour->t_image)) : asset('admin/dist/img/no-image.png') }});">
            <div class="tour-card__img-overlay"></div>
        </a>

        {{-- Nội dung --}}
        <div class="tour-card__body">
            <div class="tour-card__status {{ $isBookable ? 'tour-card__status--open' : 'tour-card__status--paused' }}">
                <i class="{{ $tour->public_status_icon }}"></i>
                {{ __($tour->status_label) }}
            </div>

            {{-- Tên tour --}}
            <h3 class="tour-card__title">
                <a href="{{ route('tour.detail', ['id' => $tour->id, 'slug' => safeTitle($tour->t_title)]) }}"
                   title="{{ public_content($tour->t_title) }}">
                    {{ public_content($tour->t_title) }}
                </a>
            </h3>

            {{-- Giá --}}
            <div class="tour-card__price-line">
                <span class="tour-card__price-line-current">{{ __(':value1đ', ['value1' => (number_format($salePrice, 0, ',', '.'))]) }}</span>
                <span class="tour-card__price-line-unit">{{ __('/người lớn') }}</span>
                @if($tour->t_sale > 0)
                    <span class="tour-card__price-line-old">{{ __(':value1đ', ['value1' => (number_format($tour->t_price_adults, 0, ',', '.'))]) }}</span>
                @endif
            </div>

            @if($introText !== '')
                <p class="tour-card__intro">{{ $introText }}</p>
            @endif

            @if($tour->agency)
                <div class="tour-card__meta">
                    <div class="tour-card__meta-item">
                        <i class="fa fa-building-o"></i>
                        <span>{{ __('Tổ chức bởi') }} <a href="{{ route('agency.public', $tour->agency->id) }}">{{ $tour->agency->name }}</a></span>
                    </div>
                </div>
            @endif

            <div class="tour-card__actions">
                <a href="{{ route('tour.detail', ['id' => $tour->id, 'slug' => safeTitle($tour->t_title)]) }}"
                   class="tour-card__btn tour-card__btn--activity">
                    <i class="fa fa-eye"></i> {{ __('Xem chi tiết') }}
                </a>

                @if($isBookable)
                    <a href="{{ route('book.tour', ['id' => $tour->id, 'slug' => safeTitle($tour->t_title)]) }}"
                       class="tour-card__btn">
                        <i class="fa fa-calendar-check-o"></i> {{ __('Đặt tour') }}
                    </a>
                @else
                    <span class="tour-card__btn tour-card__btn--disabled">
                        <i class="fa fa-lock"></i> {{ __('Tạm ngưng') }}
                    </span>
                @endif
            </div>
        </div>
    </div>
</div>
@endif
