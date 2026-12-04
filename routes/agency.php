<?php

use App\Http\Controllers\Agency\CustomerLoyaltyController;
use App\Http\Controllers\Agency\PortalController;
use App\Http\Controllers\Agency\TourInsightController;
use App\Http\Controllers\Agency\AuthController;
use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Page\Auth\ForgotPasswordController;
use App\Http\Controllers\Page\Auth\ResetPasswordController;
use App\Http\Middleware\AgencyAccess;
use Illuminate\Support\Facades\Route;

Route::prefix('dai-ly')->name('agency.')->group(function () {
    Route::get('/dang-nhap', [AuthController::class, 'login'])->name('login')->middleware('guest:agencies');
    Route::post('/dang-nhap', [AuthController::class, 'authenticate'])->name('login.submit')->middleware(['guest:agencies', 'throttle:5,1,agency-login:']);
    Route::post('/dang-xuat', [AuthController::class, 'logout'])->name('logout')->middleware('throttle:20,1');
    Route::get('/quen-mat-khau', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('forgot.password');
    Route::post('/quen-mat-khau', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email')->middleware('throttle:3,1,agency-recovery:');
    Route::get('/dat-lai-mat-khau/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/dat-lai-mat-khau', [ResetPasswordController::class, 'reset'])->name('password.update')->middleware('throttle:5,1,agency-reset:');

    Route::middleware(AgencyAccess::class)->group(function () {
    Route::get('/doi-mat-khau', [AccountController::class, 'changePassword'])->name('change.password');
    Route::post('/doi-mat-khau', [AccountController::class, 'updatePassword'])->name('update.password')->middleware('throttle:5,1');
    Route::post('/notifications/read/{id?}', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::get('/', [PortalController::class, 'index'])->name('dashboard');
    Route::get('/profile', [PortalController::class, 'profilePage'])->name('profile.show');
    Route::get('/tours', [PortalController::class, 'toursPage'])->name('tours.index');
    Route::get('/tour-research', [TourInsightController::class, 'index'])->name('research.index');
    Route::post('/tour-research/prepare', [TourInsightController::class, 'prepareDraft'])->name('research.prepare')->middleware('throttle:12,1');
    Route::get('/bookings', [PortalController::class, 'bookingsPage'])->name('bookings.index');
    Route::get('/bookings/{id}', [PortalController::class, 'bookingDetail'])->name('bookings.show')->whereNumber('id');
    Route::get('/customers', [CustomerLoyaltyController::class, 'index'])->name('customers.index');
    Route::post('/customers/settings', [CustomerLoyaltyController::class, 'saveSettings'])->name('customers.settings');
    Route::post('/customers/rewards/{id}/retry-email', [CustomerLoyaltyController::class, 'retryEmail'])->name('customers.retry-email')->middleware('throttle:6,1');
    Route::post('/account', [PortalController::class, 'account'])->name('account');
    Route::post('/profile', [PortalController::class, 'profile'])->name('profile');
    Route::post('/tours/competitive-analysis', TourInsightController::class)->name('tour.insights')->middleware('throttle:12,1');
    Route::get('/tours/create', [PortalController::class, 'createTourForm'])->name('tour.form.create');
    Route::get('/tours/{id}/edit', [PortalController::class, 'editTourForm'])->name('tour.form.edit');
    Route::post('/tours', [PortalController::class, 'tour'])->name('tour.create');
    Route::delete('/tours/{id}', [PortalController::class, 'deleteTour'])->name('tour.delete');
    Route::post('/tours/{id}', [PortalController::class, 'tour'])->name('tour.update');
    Route::post('/tours/{id}/schedules', [PortalController::class, 'schedule'])->name('schedule.create');
    Route::post('/tours/{id}/schedules/{scheduleId}', [PortalController::class, 'schedule'])->name('schedule.update');
    Route::post('/bookings/{id}/status', [PortalController::class, 'status'])->name('booking.status');
    Route::post('/bookings/{id}/passengers', [PortalController::class, 'passenger'])->name('passenger');
    Route::post('/bookings/{id}/transactions', [PortalController::class, 'transaction'])->name('transaction');
    });
});

// Existing bookmarks and notification links keep working after the portal move.
Route::get('/admin/agency/{path?}', function (\Illuminate\Http\Request $request, ?string $path = null) {
    $target = url('/dai-ly'.($path ? '/'.$path : ''));

    return redirect()->to($target.($request->getQueryString() ? '?'.$request->getQueryString() : ''));
})->where('path', '.*');
