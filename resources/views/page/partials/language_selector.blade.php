@php
    $languages = config('localization.languages');
    $currentLocale = app()->getLocale();
    $recommendedLocale = request()->getPreferredLanguage(array_keys($languages)) ?? 'en';
    $languageOrder = array_unique([$recommendedLocale, ...array_keys($languages)]);
@endphp

<dialog id="language-dialog" class="language-dialog" aria-labelledby="language-dialog-title"
    aria-describedby="language-dialog-description">
    <div class="language-dialog__header">
        <span class="language-dialog__heading"><i class="fa fa-globe" aria-hidden="true"></i> {{ __('Ngôn ngữ') }} @if($currentLocale !== 'en')<span lang="en">/ Language</span>@endif</span>
        <button type="button" class="language-dialog__close" data-language-close aria-label="{{ __('Đóng') }}" autofocus>
            <i class="fa fa-times" aria-hidden="true"></i>
        </button>
    </div>
    <div class="language-dialog__body">
        <h2 id="language-dialog-title">{{ __('Ngôn ngữ đề xuất') }}</h2>
        <p id="language-dialog-description">{{ __('Chọn ngôn ngữ bạn muốn sử dụng trên Miu Travel.') }}</p>
        <form method="POST" action="{{ route('page.language.update') }}" class="language-dialog__grid">
            @csrf
            <input type="hidden" name="return_to" value="{{ request()->getRequestUri() }}">
            @foreach($languageOrder as $locale)
                <button type="submit" name="locale" value="{{ $locale }}"
                    class="language-option {{ $locale === $currentLocale ? 'is-selected' : '' }}"
                    aria-label="{{ $languages[$locale]['name'] }}{{ $locale === $currentLocale ? ' — ' . __('Đang sử dụng') : '' }}">
                    <span class="language-option__icon language-option__icon--{{ $locale }}" aria-hidden="true">
                        @if($locale === 'vi')
                            ★
                        @elseif($locale === 'ko')
                            🇰🇷
                        @elseif($locale === 'ja')
                            🇯🇵
                        @else
                            <i class="fa fa-globe"></i>
                        @endif
                    </span>
                    <span class="language-option__text">
                        <strong lang="{{ $locale }}">{{ $languages[$locale]['name'] }}</strong>
                    </span>
                    @if($locale === $currentLocale)
                        <i class="fa fa-check language-option__check" aria-hidden="true"></i>
                    @endif
                </button>
            @endforeach
        </form>
    </div>
</dialog>
