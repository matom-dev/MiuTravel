<style>
    html.chat-modal-open,
    html.chat-modal-open body {
        overflow: hidden;
        overscroll-behavior: none;
    }

    html.chat-modal-open {
        scrollbar-gutter: stable;
    }

    #chat-widget {
        --chat-accent: #c8431b;
        position: fixed;
        z-index: 999999;
        bottom: max(22px, env(safe-area-inset-bottom));
        right: 22px;
        font-family: 'Inter', Arial, sans-serif;
        color: #253347;
        line-height: 1.5;
    }

    #chat-widget * {
        box-sizing: border-box;
    }

    #chat-widget [hidden] {
        display: none !important;
    }

    #chat-widget button,
    #chat-widget input,
    #chat-widget textarea {
        font: inherit;
    }

    #chat-widget button {
        cursor: pointer;
    }

    #chat-widget button:focus-visible {
        outline: 3px solid #236ca4;
        outline-offset: 4px;
    }

    #chat-widget svg {
        width: 22px;
        height: 22px;
        fill: none;
        stroke: currentColor;
        stroke-width: 1.8;
        stroke-linecap: round;
        stroke-linejoin: round;
        flex-shrink: 0;
    }

    #chat-toggle {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 14px 20px;
        border: 1px solid #ffffff50;
        border-radius: 100px;
        color: #fff;
        background: linear-gradient(125deg, #df5027, #bf3b18);
        box-shadow: 0 8px 28px #98331340;
        font-weight: 600;
        transition: transform .2s;
    }

    #chat-toggle:hover {
        transform: translateY(-3px);
    }

    #chat-box {
        position: fixed;
        inset: auto 0 auto;
        top: calc(var(--chat-viewport-top, 0px) + var(--chat-viewport-height, 100dvh) / 2);
        margin: 0 auto;
        padding: 0;
        width: 800px;
        max-width: calc(100vw - 32px);
        height: min(880px, calc(var(--chat-viewport-height, 100dvh) * .9));
        max-height: calc(var(--chat-viewport-height, 100dvh) - 32px);
        transform: translateY(-50%);
        display: none;
        flex-direction: column;
        overflow: hidden;
        background: #fff;
        border: 1px solid #e9e5e1;
        border-radius: 24px;
        box-shadow: 0 24px 80px #28324130, 0 4px 16px #28324110;
        animation: chat-appear .2s ease-out;
    }

    #chat-box[open] {
        display: flex;
    }

    #chat-box::backdrop {
        background: rgba(15, 23, 42, .4);
        touch-action: none;
    }

    #chat-header {
        padding: 18px 24px;
        display: flex;
        flex-shrink: 0;
        align-items: center;
        gap: 12px;
        color: #fff;
        background: linear-gradient(120deg, #d84c24, #b73616);
    }

    #chat-widget .chat-avatar {
        display: grid;
        place-items: center;
        width: 44px;
        height: 44px;
        border-radius: 15px;
        background: #ffffff24;
        border: 1px solid #ffffff35;
        flex-shrink: 0;
    }

    #chat-title {
        margin: 0;
        color: #fff;
        font-size: 17px;
        font-weight: 700;
        line-height: 1.4;
    }

    #chat-widget .chat-subtitle {
        display: block;
        font-size: 12px;
        margin-top: 3px;
        color: #fff0e9;
    }

    #chat-close {
        margin-left: auto;
        display: grid;
        place-items: center;
        min-width: 44px;
        height: 44px;
        padding: 0;
        background: #ffffff16;
        border: 0;
        border-radius: 50%;
        color: #fff;
    }

    #chat-close:hover {
        background: #ffffff30;
    }

    #chat-messages {
        flex: 1;
        min-height: 0;
        overflow-y: auto;
        overscroll-behavior: contain;
        padding: 24px;
        display: flex;
        flex-direction: column;
        gap: 14px;
        background: linear-gradient(#fff8f3, #f8fafc 190px);
        scrollbar-width: thin;
        scrollbar-color: #dbcec7 transparent;
    }

    #chat-widget .chat-welcome {
        margin: 4px 0 8px;
    }

    #chat-widget .chat-eyebrow {
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 1.8px;
        color: #a44729;
    }

    #chat-widget .chat-welcome h3 {
        margin: 8px 0;
        font-size: 23px;
        line-height: 1.35;
        font-weight: 700;
        color: #253347;
    }

    #chat-widget .chat-welcome p {
        font-size: 14px;
        color: #647084;
        margin: 0 0 18px;
    }

    #chat-widget .chat-suggestions {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }

    #chat-widget .chat-suggestion {
        border: 1px solid #ead9cf;
        background: #fff;
        border-radius: 12px;
        padding: 9px 12px;
        color: #9d391c;
        font-size: 12px;
        text-align: left;
        transition: background .2s;
    }

    #chat-widget .chat-suggestion:hover {
        background: #ffede2;
    }

    #chat-widget .bot-msg,
    #chat-widget .user-msg {
        padding: 12px 15px;
        max-width: 88%;
        font-size: 14px;
        line-height: 1.65;
        overflow-wrap: anywhere;
        white-space: pre-wrap;
    }

    #chat-widget .bot-msg {
        align-self: flex-start;
        background: #fff;
        border: 1px solid #e8ebef;
        border-radius: 4px 17px 17px;
        color: #334155;
    }

    #chat-widget .user-msg {
        align-self: flex-end;
        background: var(--chat-accent);
        color: white;
        border-radius: 17px 17px 4px 17px;
    }

    #chat-status {
        flex-shrink: 0;
        margin: 0;
        padding: 0 20px;
        background: #f8fafc;
        color: #677487;
        font-size: 12px;
    }

    #chat-status:not(:empty) {
        padding-top: 8px;
        padding-bottom: 8px;
    }

    #chat-input {
        flex-shrink: 0;
        margin: 0;
        padding: 15px 16px 12px;
        border-top: 1px solid #edf0f3;
        background: #fff;
    }

    #chat-widget .chat-compose {
        display: flex;
        gap: 8px;
        align-items: center;
        padding: 6px;
        border: 1px solid #dce1e7;
        border-radius: 16px;
        background: #fafbfc;
        transition: box-shadow .2s;
    }

    #chat-widget .chat-compose:focus-within {
        border-color: #cf542e;
        box-shadow: 0 0 0 3px #f15d3014;
    }

    #message-input {
        min-width: 0;
        width: 100%;
        flex: 1;
        padding: 8px;
        border: 0;
        background: transparent;
        color: #253347;
        outline: none;
        font-size: 14px !important;
    }

    #message-input::placeholder {
        color: #7c8798;
    }

    #send-btn {
        width: 40px;
        height: 40px;
        display: grid;
        place-items: center;
        flex-shrink: 0;
        padding: 0;
        border: 0;
        border-radius: 12px;
        background: var(--chat-accent);
        color: #fff;
    }

    #send-btn:disabled {
        opacity: .45;
        cursor: default;
    }

    #chat-widget .chat-note {
        margin: 9px 0 0;
        text-align: center;
        color: #7a8491;
        font-size: 10px;
    }

    @keyframes chat-appear {
        from {
            opacity: 0;
            transform: translateY(calc(-50% + 12px));
        }

        to {
            opacity: 1;
            transform: translateY(-50%);
        }
    }

    @keyframes chat-mobile-appear {
        from {
            opacity: 0;
            transform: translateY(12px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @media (max-width: 640px) {
        #chat-widget {
            right: 12px;
            bottom: max(12px, env(safe-area-inset-bottom));
        }

        #chat-box {
            top: calc(var(--chat-viewport-top, 0px) + max(8px, env(safe-area-inset-top)));
            width: calc(100vw - 16px);
            max-width: none;
            height: calc(var(--chat-viewport-height, 100dvh) - max(8px, env(safe-area-inset-top)) - max(8px, env(safe-area-inset-bottom)));
            max-height: none;
            border-radius: 18px;
            transform: none;
            animation-name: chat-mobile-appear;
        }

        #chat-header {
            padding: 14px 16px;
        }

        #chat-messages {
            padding: 18px 16px;
        }

        #chat-toggle {
            padding: 13px 16px;
            font-size: 13px;
        }

        #message-input {
            font-size: 16px !important;
        }
    }

    @media (prefers-reduced-motion: reduce) {

        #chat-widget *,
        #chat-widget *::before,
        #chat-widget *::after {
            animation: none !important;
            transition: none !important;
        }
    }
</style>
<link rel="stylesheet"
    href="{{ asset('page/css/chat-content.css') }}?v={{ filemtime(public_path('page/css/chat-content.css')) }}">

<div id="chat-widget" data-placeholder-image="{{ asset('admin/dist/img/no-image.png') }}">
    <svg class="chat-icon-library" aria-hidden="true" focusable="false">
        <defs>
            <symbol id="miu-chat-user" viewBox="0 0 24 24">
                <circle cx="12" cy="8" r="4" />
                <path d="M4 21v-2a8 8 0 0 1 16 0v2" />
            </symbol>
            <symbol id="miu-chat-bot" viewBox="0 0 24 24">
                <rect x="3" y="6" width="18" height="15" rx="5" />
                <path d="M12 6V3M1 11v5m22-5v5M8 11v2m8-2v2m-7 4c2 1.5 4 1.5 6 0" />
                <circle cx="12" cy="2" r="1" />
            </symbol>
            <symbol id="miu-chat-compass" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="9" />
                <path d="m16 8-2 6-6 2 2-6 6-2Z" />
            </symbol>
            <symbol id="miu-chat-plane" viewBox="0 0 24 24">
                <path d="M12 2c1 0 1 1 1 3v4l8 5v2l-8-3v5l3 3v1l-4-1-4 1v-1l3-3v-5l-8 3v-2l8-5V5c0-2 0-3 1-3Z" />
            </symbol>
            <symbol id="miu-chat-pin" viewBox="0 0 24 24">
                <path d="M20 10c0 6-8 11-8 11S4 16 4 10a8 8 0 1 1 16 0Z" />
                <circle cx="12" cy="10" r="2.5" />
            </symbol>
            <symbol id="miu-chat-hotel" viewBox="0 0 24 24">
                <rect x="4" y="3" width="16" height="18" rx="2" />
                <path d="M9 21v-5h6v5M8 7h1m6 0h1M8 11h1m6 0h1" />
            </symbol>
            <symbol id="miu-chat-ticket" viewBox="0 0 24 24">
                <path d="M3 5h18v5a2 2 0 0 0 0 4v5H3v-5a2 2 0 0 0 0-4V5Z" />
                <path d="M15 5v2m0 3v4m0 3v2" />
            </symbol>
            <symbol id="miu-chat-clock" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="9" />
                <path d="M12 7v5l3 2" />
            </symbol>
            <symbol id="miu-chat-calendar" viewBox="0 0 24 24">
                <rect x="3" y="5" width="18" height="16" rx="2" />
                <path d="M7 3v4m10-4v4M3 11h18m-13 5h3" />
            </symbol>
            <symbol id="miu-chat-arrow" viewBox="0 0 24 24">
                <path d="M5 12h14m-5-5 5 5-5 5" />
            </symbol>
            <symbol id="miu-chat-question" viewBox="0 0 24 24">
                <path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5H5l-3 2v-8.5A8.5 8.5 0 1 1 21 11.5Z" />
                <path d="M9 8a3 3 0 0 1 6 0c0 2-3 2-3 4m0 3h.01" />
            </symbol>
            <symbol id="miu-chat-food" viewBox="0 0 24 24">
                <path d="M4 3v7m3-7v7M4 7h3M5.5 10v11M18 3c-4 3-4 9 0 9V3Zm0 9v9" />
            </symbol>
            <symbol id="miu-chat-sun" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="4" />
                <path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5" />
            </symbol>
        </defs>
    </svg>
    <button id="chat-toggle" type="button" aria-expanded="false" aria-controls="chat-box">
        <span class="chat-launcher-mark" aria-hidden="true"><svg viewBox="0 0 24 24">
                <use href="#miu-chat-bot" />
            </svg></span>
        <span>{{ __('Trợ lý Miu') }}</span>
        <svg class="chat-launcher-arrow" viewBox="0 0 24 24" aria-hidden="true">
            <use href="#miu-chat-arrow" />
        </svg>
    </button>
    <dialog id="chat-box" aria-labelledby="chat-title" aria-modal="true">
        <header id="chat-header">
            <span class="chat-avatar" aria-hidden="true"><svg viewBox="0 0 24 24">
                    <use href="#miu-chat-bot" />
                </svg></span>
            <div class="chat-header-copy">
                <span class="chat-header-eyebrow">{{ __('Trợ lý AI') }}</span>
                <h2 id="chat-title">Miu Travel</h2><span
                    class="chat-subtitle">{{ __('Cùng bạn vẽ nên hành trình') }}</span>
            </div>
            <div class="chat-banner-track" aria-hidden="true">
                <div class="chat-banner-runner">
                    <span class="chat-banner-facing">
                        @include('page.partials.chat_banner_robot')
                    </span>
                </div>
            </div>
            <svg class="chat-header-art" viewBox="0 0 260 90" aria-hidden="true">
                <circle cx="193" cy="44" r="34" />
                <circle cx="193" cy="44" r="27" />
                <path class="chat-flight-path" d="M5 66c35-62 72 24 113-12s66-37 98-23" />
                <use href="#miu-chat-plane" x="122" y="16" width="27" height="27" transform="rotate(40 135 29)" />
                <use href="#miu-chat-pin" x="217" y="21" width="22" height="22" />
            </svg>
            <button id="chat-close" type="button" aria-label="{{ __('Đóng trò chuyện') }}"><svg viewBox="0 0 24 24"
                    aria-hidden="true">
                    <path d="m7 7 10 10M17 7 7 17" />
                </svg></button>
        </header>
        <div class="chat-workspace">
            <div class="chat-main">
                <nav class="chat-trip-actions" aria-label="{{ __('Gợi ý bắt đầu trò chuyện') }}">
                    <button id="chat-questions-toggle" type="button" aria-controls="chat-question-panel" aria-expanded="false">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><use href="#miu-chat-question" /></svg>
                        <span>{{ __('Câu hỏi gợi ý') }}</span>
                    </button>
                    <button type="button" data-chat-prompt="{{ __('Gợi ý tour Phong Nha') }}"><svg viewBox="0 0 24 24"
                            aria-hidden="true">
                            <use href="#miu-chat-plane" />
                        </svg><span>{{ __('Tìm tour') }}</span></button>
                    <button type="button" data-chat-prompt="{{ __('Tìm khách sạn ở Phong Nha') }}"><svg
                            viewBox="0 0 24 24" aria-hidden="true">
                            <use href="#miu-chat-hotel" />
                        </svg><span>{{ __('Lưu trú') }}</span></button>
                    <button type="button" data-chat-prompt="{{ __('Hướng dẫn đặt tour') }}"><svg viewBox="0 0 24 24"
                            aria-hidden="true">
                            <use href="#miu-chat-calendar" />
                        </svg><span>{{ __('Hướng dẫn đặt tour') }}</span></button>
                </nav>
                <div id="chat-messages" role="log" aria-label="{{ __('Nội dung trò chuyện') }}" aria-live="polite"
                    aria-relevant="additions" tabindex="0"></div>
                <p id="chat-status" role="status"></p>
                <form id="chat-input">
                    <div class="chat-compose">
                        <svg class="chat-compose-icon" viewBox="0 0 24 24" aria-hidden="true">
                            <use href="#miu-chat-pin" />
                        </svg>
                        <textarea id="message-input" placeholder="{{ __('Miu có thể giúp gì cho bạn?') }}"
                            aria-label="{{ __('Tin nhắn của bạn') }}" maxlength="2000" rows="1"></textarea>
                        <button id="send-btn" type="submit" aria-label="{{ __('Gửi tin nhắn') }}" disabled><svg
                                viewBox="0 0 24 24" aria-hidden="true">
                                <path d="m21 3-7 18-4-7-7-4 18-7ZM10 14 21 3" />
                            </svg></button>
                    </div>
                </form>
            </div>
            <aside class="chat-companion" aria-labelledby="chat-companion-title" tabindex="0">
                <div class="chat-companion-intro">
                    <span class="chat-companion-brand"><svg viewBox="0 0 24 24" aria-hidden="true">
                            <use href="#miu-chat-bot" />
                        </svg>{{ __('Bạn đồng hành Miu') }}</span>
                    <img class="chat-companion-image"
                        src="{{ asset('page/images/chat-travel-companion.svg') }}?v={{ filemtime(public_path('page/images/chat-travel-companion.svg')) }}"
                        width="300" height="280" alt="{{ __('Trợ lý Miu cùng vali và bản đồ du lịch') }}">
                    <h3 id="chat-companion-title">{{ __('Chuyến đi đáng nhớ,') }}<br>{{ __('bắt đầu từ đây') }}</h3>
                    <p>{{ __('Chia sẻ điểm đến, Miu cùng bạn tìm hành trình phù hợp.') }}</p>
                </div>
                <ul class="chat-companion-features">
                    <li><span><svg viewBox="0 0 24 24" aria-hidden="true">
                                <use href="#miu-chat-plane" />
                            </svg></span>
                        <div><strong>{{ __('Khám phá hành trình') }}</strong>
                            <p>{{ __('Gợi ý tour và điểm đến') }}</p>
                        </div>
                    </li>
                    <li><span><svg viewBox="0 0 24 24" aria-hidden="true">
                                <use href="#miu-chat-hotel" />
                            </svg></span>
                        <div><strong>{{ __('Chọn nơi nghỉ chân') }}</strong>
                            <p>{{ __('Tìm hiểu nơi lưu trú') }}</p>
                        </div>
                    </li>
                    <li><span><svg viewBox="0 0 24 24" aria-hidden="true">
                                <use href="#miu-chat-ticket" />
                            </svg></span>
                        <div><strong>{{ __('Sẵn sàng lên đường') }}</strong>
                            <p>{{ __('Xem thông tin trước khi đặt') }}</p>
                        </div>
                    </li>
                </ul>
                <div class="chat-companion-signature"><span></span>{{ __('Miu Travel · Đi để khám phá') }}<span></span>
                </div>
            </aside>
        </div>
    </dialog>
</div>

<script src="{{ asset('page/js/chat-widget.js') }}?v={{ filemtime(public_path('page/js/chat-widget.js')) }}"></script>
