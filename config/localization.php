<?php

return [
    'default' => 'vi',

    'content' => [
        'enabled' => env('PUBLIC_CONTENT_TRANSLATION_ENABLED', false),
        'api_key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_TRANSLATION_MODEL', 'gemini-3.5-flash-lite'),
    ],

    'languages' => [
        'vi' => ['name' => 'Tiếng Việt', 'description' => 'Vietnamese', 'flag' => '🇻🇳'],
        'en' => ['name' => 'English', 'description' => 'Tiếng Anh', 'flag' => '🇬🇧'],
        'ko' => ['name' => '한국어', 'description' => 'Tiếng Hàn', 'flag' => '🇰🇷'],
        'ja' => ['name' => '日本語', 'description' => 'Tiếng Nhật', 'flag' => '🇯🇵'],
    ],
];
