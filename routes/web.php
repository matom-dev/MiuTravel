<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;

Route::pattern('id', '[0-9]+');
Route::pattern('index', '[0-9]+');
Route::pattern('status', '[0-9]+');

Route::get('/kich-hoat-tai-khoan/{id}/{token}', [\App\Http\Controllers\Page\Auth\AccountActivationController::class, 'show'])
    ->name('account.activate')->middleware('throttle:20,1');
Route::post('/kich-hoat-tai-khoan/{id}/{token}', [\App\Http\Controllers\Page\Auth\AccountActivationController::class, 'activate'])
    ->middleware('throttle:5,1');

Route::post('/ngon-ngu', [\App\Http\Controllers\Page\LanguageController::class, 'update'])
    ->name('page.language.update');

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::post('/clear-cache', function() {
    Artisan::call('cache:clear');

    return redirect()->back()->with('success', 'Đã xóa cache');
})->middleware(['auth:admins', 'permission:full-quyen-quan-ly']);

Route::get('errors-403', function() {
    return view('errors.403');
});
Route::group(['namespace' => 'Admin', 'prefix' => 'admin'], function() {

    Route::group(['namespace' => 'Auth'], function() {
        Route::get('/login', 'LoginController@login')->name('admin.login');
        Route::post('/login', 'LoginController@postLogin')->middleware('throttle:5,1,admin-login:');
        Route::post('/logout', 'LoginController@logout')->name('admin.logout')->middleware('throttle:20,1');
        Route::get('/forgot/password', [\App\Http\Controllers\Page\Auth\ForgotPasswordController::class, 'showLinkRequestForm'])->name('admin.forgot.password');
        Route::post('/forgot/password', [\App\Http\Controllers\Page\Auth\ForgotPasswordController::class, 'sendResetLinkEmail'])->name('admin.password.email')->middleware('throttle:3,1,admin-recovery:');
        Route::get('/reset-password/{token}', [\App\Http\Controllers\Page\Auth\ResetPasswordController::class, 'showResetForm'])->name('admin.password.reset');
        Route::post('/reset-password', [\App\Http\Controllers\Page\Auth\ResetPasswordController::class, 'reset'])->name('admin.password.update')->middleware('throttle:5,1,admin-reset:');
    });

    Route::group(['middleware' =>['auth:admins']], function() {
        Route::get('/platform-fee/report', 'PlatformFeeController@report')->name('admin.platform-fee.report')->middleware('permission:xem-doanh-thu|full-quyen-quan-ly');
        Route::get('/platform-fee', 'PlatformFeeController@edit')->name('admin.platform-fee.edit')->middleware('permission:full-quyen-quan-ly');
        Route::post('/platform-fee', 'PlatformFeeController@update')->name('admin.platform-fee.update')->middleware('permission:full-quyen-quan-ly');
        Route::get('/home', 'HomeController@index')->name('admin.home')->middleware('permission:xem-dashboard|full-quyen-quan-ly');
        Route::get('/revenue-month', 'HomeController@revenueMonth')->name('admin.revenue.month')->middleware('permission:xem-doanh-thu|full-quyen-quan-ly');
        Route::get('/booking-overview', 'HomeController@bookingOverview')->name('admin.booking.overview')->middleware('permission:xem-dat-tour|full-quyen-quan-ly');
        Route::get('/doi-mat-khau', 'AccountController@changePassword')->name('admin.change.password');
        Route::post('/doi-mat-khau', 'AccountController@updatePassword')->name('admin.update.password')->middleware('throttle:5,1');

        Route::group(['prefix' => 'group-permission'], function(){
            Route::get('/','GroupPermissionController@index')->name('group.permission.index')->middleware('permission:full-quyen-quan-ly');
            Route::get('/create','GroupPermissionController@create')->name('group.permission.create')->middleware('permission:full-quyen-quan-ly');
            Route::post('/create','GroupPermissionController@store')->middleware('permission:full-quyen-quan-ly');

            Route::get('/update/{id}','GroupPermissionController@edit')->name('group.permission.update')->middleware('permission:full-quyen-quan-ly');
            Route::post('/update/{id}','GroupPermissionController@update')->middleware('permission:full-quyen-quan-ly');

            Route::delete('/delete/{id}','GroupPermissionController@destroy')->name('group.permission.delete')->middleware('permission:full-quyen-quan-ly');
        });

        Route::group(['prefix' => 'permission'], function(){
            Route::get('/','PermissionController@index')->name('permission.index')->middleware('permission:full-quyen-quan-ly');
            Route::get('/create','PermissionController@create')->name('permission.create')->middleware('permission:full-quyen-quan-ly');
            Route::post('/create','PermissionController@store')->middleware('permission:full-quyen-quan-ly');

            Route::get('/update/{id}','PermissionController@edit')->name('permission.update')->middleware('permission:full-quyen-quan-ly');
            Route::post('/update/{id}','PermissionController@update')->middleware('permission:full-quyen-quan-ly');

            Route::delete('/delete/{id}','PermissionController@destroy')->name('permission.delete')->middleware('permission:full-quyen-quan-ly');
        });

        Route::group(['prefix' => 'role'], function(){
            Route::get('/','RoleController@index')->name('role.index')->middleware('permission:full-quyen-quan-ly');
            Route::get('/create','RoleController@create')->name('role.create')->middleware('permission:full-quyen-quan-ly');
            Route::post('/create','RoleController@store')->middleware('permission:full-quyen-quan-ly');

            Route::get('/update/{id}','RoleController@edit')->name('role.update')->middleware('permission:full-quyen-quan-ly');
            Route::post('/update/{id}','RoleController@update')->middleware('permission:full-quyen-quan-ly');

            Route::delete('/delete/{id}','RoleController@delete')->name('role.delete')->middleware('permission:full-quyen-quan-ly');
        });

        Route::group(['prefix' => 'user'], function(){
            Route::get('/','UserController@index')->name('user.index')->middleware('permission:full-quyen-quan-ly');
            Route::get('/customers','UserController@customers')->name('user.customer.index')->middleware('permission:full-quyen-quan-ly');
            Route::get('/agencies','UserController@agencies')->name('user.agency.index')->middleware('permission:full-quyen-quan-ly');
            Route::post('/{id}/invitation','UserController@resendInvitation')->name('user.invitation.resend')->middleware(['permission:full-quyen-quan-ly', 'throttle:3,1']);
            Route::get('/create','UserController@create')->name('user.create')->middleware('permission:full-quyen-quan-ly');
            Route::post('/create','UserController@store')->middleware('permission:full-quyen-quan-ly');

            Route::get('/update/{id}','UserController@edit')->name('user.update')->middleware('permission:full-quyen-quan-ly');
            Route::post('/update/{id}','UserController@update')->middleware('permission:full-quyen-quan-ly');

            Route::delete('/delete/{id}','UserController@delete')->name('user.delete')->middleware('permission:full-quyen-quan-ly');
        });
        Route::group(['prefix' => 'category'], function(){
            Route::get('/','CategoryController@index')->name('category.index')->middleware('permission:quan-ly-noi-dung|full-quyen-quan-ly');
            Route::get('/create','CategoryController@create')->name('category.create')->middleware('permission:quan-ly-noi-dung|full-quyen-quan-ly');
            Route::post('/create','CategoryController@store')->middleware('permission:quan-ly-noi-dung|full-quyen-quan-ly');

            Route::get('/update/{id}','CategoryController@edit')->name('category.update')->middleware('permission:quan-ly-noi-dung|full-quyen-quan-ly');
            Route::post('/update/{id}','CategoryController@update')->middleware('permission:quan-ly-noi-dung|full-quyen-quan-ly');

            Route::delete('/delete/{id}','CategoryController@delete')->name('category.delete')->middleware('permission:xoa-noi-dung|full-quyen-quan-ly');
        });

        Route::group(['prefix' => 'article'], function(){
            Route::get('/','ArticleController@index')->name('article.index')->middleware('permission:quan-ly-noi-dung|full-quyen-quan-ly');
            Route::get('/create','ArticleController@create')->name('article.create')->middleware('permission:quan-ly-noi-dung|full-quyen-quan-ly');
            Route::post('/create','ArticleController@store')->middleware('permission:quan-ly-noi-dung|full-quyen-quan-ly');
            Route::get('/preview/{id}','ArticleController@preview')->name('article.preview')->middleware('permission:quan-ly-noi-dung|full-quyen-quan-ly');

            Route::get('/update/{id}','ArticleController@edit')->name('article.update')->middleware('permission:quan-ly-noi-dung|full-quyen-quan-ly');
            Route::post('/update/{id}','ArticleController@update')->middleware('permission:quan-ly-noi-dung|full-quyen-quan-ly');

            Route::post('/upload-inline-image','ArticleController@uploadInlineImage')->name('admin.article.upload-inline-image')->middleware('permission:quan-ly-noi-dung|full-quyen-quan-ly');
            Route::delete('/delete/{id}','ArticleController@delete')->name('article.delete')->middleware('permission:xoa-noi-dung|full-quyen-quan-ly');
            Route::delete('/remove-album-image/{id}/{index}','ArticleController@removeAlbumImage')->name('admin.article.remove-album-image')->middleware('permission:quan-ly-noi-dung|full-quyen-quan-ly');
        });

        Route::group(['prefix' => 'location'], function(){
            Route::get('/','LocationController@index')->name('location.index')->middleware('permission:quan-ly-noi-dung|full-quyen-quan-ly');
            Route::get('/create','LocationController@create')->name('location.create')->middleware('permission:quan-ly-noi-dung|full-quyen-quan-ly');
            Route::post('/create','LocationController@store')->middleware('permission:quan-ly-noi-dung|full-quyen-quan-ly');

            Route::get('/update/{id}','LocationController@edit')->name('location.update')->middleware('permission:quan-ly-noi-dung|full-quyen-quan-ly');
            Route::post('/update/{id}','LocationController@update')->middleware('permission:quan-ly-noi-dung|full-quyen-quan-ly');

            Route::delete('/delete/{id}','LocationController@delete')->name('location.delete')->middleware('permission:xoa-noi-dung|full-quyen-quan-ly');
        });

        Route::group(['prefix' => 'tour'], function(){
            Route::get('/{id}/staff', 'TourController@editStaff')->name('tour.staff.edit')->middleware('permission:quan-ly-nhan-su-tour|full-quyen-quan-ly');
            Route::post('/{id}/staff', 'TourController@updateStaff')->name('tour.staff.update')->middleware('permission:quan-ly-nhan-su-tour|full-quyen-quan-ly');
            Route::post('/{id}/schedules/{scheduleId?}', 'TourController@schedule')->name('admin.tour.schedule.save')->middleware('permission:quan-ly-tour|full-quyen-quan-ly');
            Route::get('/','TourController@index')->name('tour.index')->middleware('permission:quan-ly-tour|full-quyen-quan-ly');
            Route::get('/calendar','TourController@calendar')->name('tour.calendar')->middleware('permission:quan-ly-tour|full-quyen-quan-ly');
            Route::get('/create','TourController@create')->name('tour.create')->middleware('permission:quan-ly-tour|full-quyen-quan-ly');
            Route::post('/create','TourController@store')->middleware('permission:quan-ly-tour|full-quyen-quan-ly');
            Route::get('/preview/{id}','TourController@preview')->name('tour.preview')->middleware('permission:quan-ly-tour|full-quyen-quan-ly');
            Route::patch('/publish/{id}/{status}','TourController@publish')->name('tour.publish')->middleware('permission:duyet-xuat-ban-tour|full-quyen-quan-ly');

            Route::get('/update/{id}','TourController@edit')->name('tour.update')->middleware('permission:quan-ly-tour|full-quyen-quan-ly');
            Route::post('/update/{id}','TourController@update')->middleware('permission:quan-ly-tour|full-quyen-quan-ly');

            Route::delete('/delete/{id}','TourController@delete')->name('tour.delete')->middleware('permission:xoa-tour|full-quyen-quan-ly');
            Route::delete('/remove-album-image/{id}/{index}','TourController@removeAlbumImage')->name('admin.tour.remove-album-image')->middleware('permission:quan-ly-tour|full-quyen-quan-ly');
        });

        Route::group(['prefix' => 'tour-guide'], function(){
            Route::get('/','TourGuideController@index')->name('tour.guide.index')->middleware('permission:quan-ly-nhan-su-tour|full-quyen-quan-ly');
            Route::get('/create','TourGuideController@create')->name('tour.guide.create')->middleware('permission:quan-ly-nhan-su-tour|full-quyen-quan-ly');
            Route::post('/create','TourGuideController@store')->middleware('permission:quan-ly-nhan-su-tour|full-quyen-quan-ly');

            Route::get('/update/{id}','TourGuideController@edit')->name('tour.guide.update')->middleware('permission:quan-ly-nhan-su-tour|full-quyen-quan-ly');
            Route::post('/update/{id}','TourGuideController@update')->middleware('permission:quan-ly-nhan-su-tour|full-quyen-quan-ly');

            Route::delete('/delete/{id}','TourGuideController@delete')->name('tour.guide.delete')->middleware('permission:quan-ly-nhan-su-tour|full-quyen-quan-ly');
        });

        Route::group(['prefix' => 'hotel'], function(){
            Route::get('/','HotelController@index')->name('hotel.index')->middleware('permission:quan-ly-khach-san|full-quyen-quan-ly');
            Route::get('/create','HotelController@create')->name('hotel.create')->middleware('permission:quan-ly-khach-san|full-quyen-quan-ly');
            Route::post('/create','HotelController@store')->middleware('permission:quan-ly-khach-san|full-quyen-quan-ly');

            Route::get('/update/{id}','HotelController@edit')->name('hotel.update')->middleware('permission:quan-ly-khach-san|full-quyen-quan-ly');
            Route::post('/update/{id}','HotelController@update')->middleware('permission:quan-ly-khach-san|full-quyen-quan-ly');

            Route::delete('/delete/{id}','HotelController@delete')->name('hotel.delete')->middleware('permission:full-quyen-quan-ly');
            Route::delete('/remove-album-image/{id}/{index}','HotelController@removeAlbumImage')->name('admin.hotel.remove-album-image')->middleware('permission:quan-ly-khach-san|full-quyen-quan-ly');
        });

        Route::group(['prefix' => 'car-rental'], function(){
            Route::get('/','CarRentalController@index')->name('car.rental.index')->middleware('permission:quan-ly-thue-xe|full-quyen-quan-ly');
            Route::get('/create','CarRentalController@create')->name('car.rental.create')->middleware('permission:quan-ly-thue-xe|full-quyen-quan-ly');
            Route::post('/create','CarRentalController@store')->middleware('permission:quan-ly-thue-xe|full-quyen-quan-ly');

            Route::get('/update/{id}','CarRentalController@edit')->name('car.rental.update')->middleware('permission:quan-ly-thue-xe|full-quyen-quan-ly');
            Route::post('/update/{id}','CarRentalController@update')->middleware('permission:quan-ly-thue-xe|full-quyen-quan-ly');

            Route::delete('/delete/{id}','CarRentalController@delete')->name('car.rental.delete')->middleware('permission:full-quyen-quan-ly');
            Route::delete('/remove-album-image/{id}/{index}','CarRentalController@removeAlbumImage')->name('admin.car.rental.remove-album-image')->middleware('permission:quan-ly-thue-xe|full-quyen-quan-ly');
        });

        Route::group(['prefix' => 'book-tour'], function(){
            Route::get('/', 'BookTourController@index')->name('book.tour.index')->middleware('permission:xem-dat-tour|full-quyen-quan-ly');
            Route::get('/export/{format}', 'BookTourController@export')->name('book.tour.export')->middleware('permission:xuat-dat-tour|full-quyen-quan-ly');
            Route::get('/{id}/confirmation.pdf', 'BookTourController@downloadConfirmation')->name('book.tour.confirmation')->middleware('permission:xem-dat-tour|full-quyen-quan-ly');
            Route::get('/{id}', 'BookTourController@show')->name('book.tour.show')->middleware('permission:xem-dat-tour|full-quyen-quan-ly');
            Route::patch('/operation/{id}', 'BookTourController@updateOperation')->name('book.tour.update.operation')->middleware('permission:cap-nhat-trang-thai-dat-tour|full-quyen-quan-ly');
            Route::patch('/update/{status}/{id}', 'BookTourController@updateStatus')->name('book.tour.update.status')->middleware('permission:cap-nhat-trang-thai-dat-tour|full-quyen-quan-ly');
            Route::delete('/delete/{id}', 'BookTourController@delete')->name('book.tour.delete')->middleware('permission:xoa-dat-tour|full-quyen-quan-ly');
        });
        Route::post('/notifications/read/{id?}', 'NotificationController@markAsRead')->name('admin.notifications.read');

        Route::group(['prefix' => 'comments'], function(){
            Route::get('/', 'CommentController@index')->name('comment.index')->middleware('permission:quan-ly-binh-luan|full-quyen-quan-ly');
            Route::patch('/update/{status}/{id}', 'CommentController@updateStatus')->name('comment.update.status')->middleware('permission:quan-ly-binh-luan|full-quyen-quan-ly');
            Route::delete('/delete/{id}', 'CommentController@delete')->name('comment.delete')->middleware('permission:quan-ly-binh-luan|full-quyen-quan-ly');
        });
    });
});

Route::group(['namespace' => 'Page'], function() {

    Route::group(['namespace' => 'Auth'], function() {
        Route::get('/dang-nhap.html', 'LoginController@login')->name('page.user.account');
        Route::post('/account/login', 'LoginController@postLogin')->name('account.login')->middleware('throttle:5,1,customer-login:');
        Route::get('/dang-ky-tai-khoan.html', 'RegisterController@register')->name('user.register');
        Route::post('/account/register', 'RegisterController@postRegister')->name('post.account.register')->middleware('throttle:3,1');
        Route::post('/dang-xuat.html', 'LoginController@logout')->name('page.user.logout')->middleware('throttle:20,1');
        Route::get('/quen-mat-khau.html', 'ForgotPasswordController@showLinkRequestForm')->name('page.user.forgot.password');
        Route::post('/quen-mat-khau.html', 'ForgotPasswordController@sendResetLinkEmail')->name('page.user.password.email')->middleware('throttle:3,1,customer-recovery:');
        Route::get('/dat-lai-mat-khau/{token}.html', 'ResetPasswordController@showResetForm')->name('password.reset');
        Route::post('/dat-lai-mat-khau.html', 'ResetPasswordController@reset')->name('page.user.password.update')->middleware('throttle:5,1,customer-reset:');
        Route::post('/thong-bao/da-doc/{id?}', 'NotificationController@markAsRead')->name('page.notifications.read');
    });

    Route::group(['middleware' =>['users']], function() {
        Route::get('thong-tin-tai-khoan.html', 'AccountController@infoAccount')->name('info.account');
        Route::get('danh-sach-tour.html', 'AccountController@myTour')->name('my.tour');
        Route::get('ma-giam-gia.html', 'CustomerRewardController@index')->name('my.discounts');
        Route::get('danh-sach-tour/{id}.html', 'AccountController@myTourDetail')->name('my.tour.show');
        Route::get('danh-sach-tour/{id}/xac-nhan.pdf', 'AccountController@downloadBookingConfirmation')->name('my.tour.confirmation');
        Route::post('/update/info/account', 'AccountController@updateInfoAccount')->name('update.info.account');
        Route::get('thay-doi-mat-khau.html', 'AccountController@changePassword')->name('change.password');
        Route::post('change/password', 'AccountController@postChangePassword')->name('post.change.password');
        Route::post('cancel/order/tour/{id}', 'AccountController@updateStatus')->name('post.cancel.order.tour');
    });

    Route::get('/', 'HomeController@index')->name('page.home');
    Route::get('/ajax/tours', 'HomeController@getToursAjax')->name('home.tours.ajax');

    Route::get('/dich-vu.html', 'HomeController@serviceHub')->name('service.hub');
    Route::get('/tin-tuc.html', 'ArticleController@index')->name('articles.index');
    Route::get('/kinh-nghiem/{slug}.html', 'ArticleController@category')->name('articles.category');
    Route::get('/kinh-nghiem/{category}/{id}/{slug}.html', 'ArticleController@categoryDetail')->name('articles.category.detail');
    Route::get('/tin-tuc/{id}/{slug}.html', 'ArticleController@detail')->name('articles.detail');
    Route::get('/ve-chung-toi.html', 'HomeController@about')->name('about.us');
    Route::get('/lien-he.html', 'HomeController@contact')->name('contact.index');
    Route::post('/lien-he.html', 'HomeController@sendContact')->name('contact.send')->middleware('throttle:3,1');
    Route::get('/tour.html', 'TourController@index')->name('tour');
    Route::get('/dai-ly/{id}.html', 'AgencyController@show')->name('agency.public');
    Route::get('book-tour/{id}/{slug}.html', 'TourController@bookTour')->name('book.tour');
    Route::post('book/tour/{id}', 'TourController@postBookTour')->name('post.book.tour')->middleware('throttle:5,1');
    Route::post('book/tour/{id}/discount', 'TourController@checkDiscount')->name('book.tour.discount')->middleware('throttle:30,1');
    Route::get('/tour/{id}/{slug}/hoat-dong.html', 'TourController@activities')->name('tour.activities');
    Route::get('/tour/{id}/{slug}.html', 'TourController@detail')->name('tour.detail');
    Route::get('/khach-san.html', 'HotelController@index')->name('hotel');
    Route::get('/khach-san/{id}/{slug}.html', 'HotelController@detail')->name('hotel.detail');
    Route::get('/thue-xe.html', 'CarRentalController@index')->name('car.rental');
    Route::get('/thue-xe/{id}/{slug}.html', 'CarRentalController@detail')->name('car.rental.detail');
    Route::post('/comment', 'CommentController@comment')->name('comment')->middleware('throttle:10,1');
    Route::post('/reply-comment', 'CommentController@replyComment')->name('reply.comment')->middleware('throttle:10,1');
});


Route::get('/chat/messages', [App\Http\Controllers\ChatbotController::class, 'fetchMessages']);
Route::post('/chat/send',[App\Http\Controllers\ChatbotController::class, 'sendMessages']);

Route::middleware('users')->group(function () {
    Route::get('/thanh-toan/vnpay/{id}', [App\Http\Controllers\Page\VnpayController::class, 'checkout'])->name('vnpay.checkout');
    Route::post('/thanh-toan/vnpay/{id}', [App\Http\Controllers\Page\VnpayController::class, 'pay'])->middleware('throttle:5,1')->name('vnpay.pay');
});
Route::get('/vnpay/return', [App\Http\Controllers\Page\VnpayController::class, 'result'])->name('vnpay.return');

Route::redirect('/agency', '/dai-ly');
require __DIR__.'/agency.php';
require __DIR__.'/messages.php';
