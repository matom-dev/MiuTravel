@php
    $customerLocale = app()->getLocale();
    $customerMessages = $customerLocale === 'vi' ? [] : json_decode(file_get_contents(lang_path($customerLocale . '.json')), true);
    $customerLocalization = ['locale' => $customerLocale, 'messages' => $customerMessages];
@endphp
<script type="application/json" id="miu-localization-data">@json($customerLocalization)</script>
<script src="{{ asset('page/js/customer-localization.js') }}?v={{ filemtime(public_path('page/js/customer-localization.js')) }}"></script>
