<?php

use App\Http\Controllers\DirectMessageController;
use App\Http\Middleware\DirectMessagingAccess;
use Illuminate\Support\Facades\Route;

foreach (['users' => ['tin-nhan', 'page.messages.'], 'agencies' => ['dai-ly/tin-nhan', 'agency.messages.'], 'admins' => ['admin/messages', 'admin.messages.']] as $guard => [$prefix, $name]) {
    Route::prefix($prefix)->name($name)->middleware(DirectMessagingAccess::class)->group(function () use ($guard) {
        Route::get('/', [DirectMessageController::class, 'index'])->name('index');
        Route::get('/unread', [DirectMessageController::class, 'unread'])->name('unread')->middleware('throttle:90,1,messages-unread-'.$guard.':');
        if ($guard === 'users') {
            Route::get('/moi', [DirectMessageController::class, 'create'])->name('create');
            Route::post('/bat-dau', [DirectMessageController::class, 'start'])->name('start')->middleware('throttle:10,1,messages-start:');
        }
        Route::get('/{id}', [DirectMessageController::class, 'show'])->name('show')->whereNumber('id');
        Route::get('/{id}/messages', [DirectMessageController::class, 'messages'])->name('feed')->whereNumber('id')->middleware('throttle:120,1,messages-feed-'.$guard.':');
        Route::post('/{id}/messages', [DirectMessageController::class, 'send'])->name('send')->whereNumber('id')->middleware('throttle:30,1,messages-send-'.$guard.':');
        Route::post('/{id}/read', [DirectMessageController::class, 'read'])->name('read')->whereNumber('id')->middleware('throttle:120,1,messages-read-'.$guard.':');
    });
}
