<?php

use App\Http\Controllers\Auth\StaffInviteController;
use App\Http\Controllers\Site\AccountController;
use App\Http\Controllers\Site\CartController;
use App\Http\Controllers\Site\CheckoutController;
use App\Http\Controllers\Site\DownloadController;
use App\Http\Controllers\Site\EnquiryController;
use App\Http\Controllers\Site\EventApplicationController;
use App\Http\Controllers\Site\EventController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\LearnController;
use App\Http\Controllers\Site\MarketController;
use App\Http\Controllers\Site\NewsletterController;
use App\Http\Controllers\Site\OnlinePaymentController;
use App\Http\Controllers\Site\OrderController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\SearchController;
use App\Http\Controllers\Site\ShopController;
use App\Http\Controllers\Webhooks\MoPayWebhookController;
use App\Http\Controllers\Webhooks\ResendWebhookController;
use Illuminate\Support\Facades\Route;

/*
| Public website. "home" and routes named "site.*" are rendered by
| HandleInertiaRequests with the site's own template and stylesheet.
*/
// The starter kit's auth screens link back to the route named "home".
// Emails arriving at the shop's domain, and delivery reports, from Resend. Checked by signature, not session.
Route::post('webhooks/resend', ResendWebhookController::class)->middleware('throttle:120,1')->name('webhooks.resend');
// MoPay payment notifications. Checked by bearer token, then confirmed with MoPay's API.
Route::post('webhooks/mopay', MoPayWebhookController::class)->middleware('throttle:120,1')->name('webhooks.mopay');

Route::get('/', HomeController::class)->name('home');

Route::name('site.')->group(function () {

    Route::get('shop', [ShopController::class, 'index'])->name('shop');
    Route::get('shop/{product:slug}', [ShopController::class, 'show'])->name('shop.show');
    Route::get('learn', [LearnController::class, 'index'])->name('learn');
    Route::get('learn/{slug}', [LearnController::class, 'show'])->name('learn.show');
    Route::get('events', [EventController::class, 'index'])->name('events');
    Route::get('events/{slug}', [EventController::class, 'show'])->name('events.show');
    Route::get('search', SearchController::class)->name('search');

    Route::get('cart', [CartController::class, 'show'])->name('cart');
    Route::post('cart', [CartController::class, 'store'])->name('cart.store');
    Route::patch('cart/{slug}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('cart/{slug}', [CartController::class, 'destroy'])->name('cart.destroy');
    Route::get('checkout', [CheckoutController::class, 'show'])->name('checkout');
    Route::get('orders/{order}', [OrderController::class, 'show'])->middleware('signed')->name('orders.show');
    Route::get('download/{token}', DownloadController::class)->middleware('throttle:20,1')->name('download');
    Route::post('market', [MarketController::class, 'update'])->name('market');

    Route::get('account', [AccountController::class, 'show'])->name('account');
    Route::get('payments/{token}/return', [OnlinePaymentController::class, 'return'])->whereUuid('token')->name('payments.return');

    Route::get('{slug}', PageController::class)
        ->whereIn('slug', [...PageController::PAGES, ...PageController::POLICIES])->name('page');

    Route::middleware('throttle:10,1')->group(function () {
        Route::post('checkout', [CheckoutController::class, 'store'])->name('checkout.store');
        Route::post('orders/{order}/payment', [OrderController::class, 'payment'])->middleware('signed')->name('orders.payment');
        Route::post('orders/{order}/pay-online', [OnlinePaymentController::class, 'order'])->middleware('signed')->name('orders.pay');
        Route::get('registrations/{registration}/pay', [OnlinePaymentController::class, 'registration'])->middleware('signed')->name('registrations.pay');
        Route::post('enquiries/{type}', [EnquiryController::class, 'store'])
            ->whereIn('type', ['contact', 'bulk', 'partnership', 'volunteer'])->name('enquiries.store');
        Route::post('newsletter', [NewsletterController::class, 'store'])->name('newsletter.store');
        Route::post('events/{slug}/apply', [EventApplicationController::class, 'store'])->name('events.apply');
    });
});

// New staff choose their password from the invite email. The link is checked in the controller,
// so an old link shows a friendly message instead of an error page.
Route::middleware(['guest', 'throttle:10,1'])->group(function () {
    Route::get('staff/invite/{user}', [StaffInviteController::class, 'show'])->name('staff.invite');
    Route::post('staff/invite/{user}', [StaffInviteController::class, 'store'])->name('staff.invite.store');
});

require __DIR__.'/admin.php';
require __DIR__.'/settings.php';
