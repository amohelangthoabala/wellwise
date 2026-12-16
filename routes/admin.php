<?php

use App\Http\Controllers\Admin\ContentPageController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DeliveryController;
use App\Http\Controllers\Admin\DiscountCodeController;
use App\Http\Controllers\Admin\EmailLogController;
use App\Http\Controllers\Admin\EnquiryController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\InboxController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductMediaController;
use App\Http\Controllers\Admin\PushSubscriptionController;
use App\Http\Controllers\Admin\RegistrationController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\SalesReportController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\StaffController;
use Illuminate\Support\Facades\Route;

/*
| Staff area. Every route needs a signed-in, verified user with a staff role;
| each section is further limited to the roles that work in it.
*/
Route::middleware(['auth', 'verified', 'staff'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::middleware('can:manage-orders')->group(function () {
            Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
            Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
            Route::post('orders/{order}/payments', [OrderController::class, 'recordPayment'])->name('orders.payments.store');
            Route::patch('orders/{order}/fulfilment', [OrderController::class, 'fulfil'])->name('orders.fulfil');
            Route::post('orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
            Route::post('payments/{payment}/confirm', [OrderController::class, 'confirmPayment'])->name('payments.confirm');
            Route::post('payments/{payment}/reject', [OrderController::class, 'rejectPayment'])->name('payments.reject');
            Route::get('payments/{payment}/proof', [OrderController::class, 'proof'])->name('payments.proof');

            Route::resource('products', ProductController::class)->except('show');
            Route::post('products/{product}/stock', [ProductController::class, 'adjustStock'])->name('products.stock');
            Route::post('products/{product}/images', [ProductMediaController::class, 'storeImage'])->name('products.images.store');
            Route::patch('product-images/{image}', [ProductMediaController::class, 'updateImage'])->name('product-images.update');
            Route::delete('product-images/{image}', [ProductMediaController::class, 'destroyImage'])->name('product-images.destroy');
            Route::post('products/{product}/files', [ProductMediaController::class, 'storeFile'])->name('products.files.store');
            Route::get('product-files/{file}', [ProductMediaController::class, 'downloadFile'])->name('product-files.download');

            Route::resource('discounts', DiscountCodeController::class)->except('show');
        });

        // Every staff member can work the enquiries inbox.
        Route::get('enquiries', [EnquiryController::class, 'index'])->name('enquiries.index');
        Route::get('enquiries/{enquiry}', [EnquiryController::class, 'show'])->name('enquiries.show');
        Route::patch('enquiries/{enquiry}', [EnquiryController::class, 'update'])->name('enquiries.update');
        Route::post('enquiries/{enquiry}/notes', [EnquiryController::class, 'note'])->name('enquiries.note');
        Route::post('enquiries/{enquiry}/reply', [EnquiryController::class, 'reply'])->name('enquiries.reply');

        Route::middleware('can:manage-settings')->group(function () {
            Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
            Route::post('settings/{section}', [SettingsController::class, 'update'])->name('settings.update')
                ->whereIn('section', ['shop', 'payments', 'orders', 'contact', 'emails', 'files']);
            Route::resource('delivery', DeliveryController::class)->only(['index', 'store', 'update', 'destroy'])
                ->parameters(['delivery' => 'delivery']);
            Route::get('reports/sales', [SalesReportController::class, 'index'])->name('reports.sales');
            Route::get('reports/sales.csv', [SalesReportController::class, 'export'])->name('reports.sales.export');
            Route::get('staff', [StaffController::class, 'index'])->name('staff.index');
            Route::post('staff', [StaffController::class, 'store'])->name('staff.store');
            Route::put('staff/{user}', [StaffController::class, 'update'])->name('staff.update');
            Route::post('staff/{user}/invite', [StaffController::class, 'invite'])->name('staff.invite');
            Route::delete('staff/{user}', [StaffController::class, 'destroy'])->name('staff.destroy');
            Route::get('emails', [EmailLogController::class, 'index'])->name('emails.index');
            Route::post('emails/{email}/resend', [EmailLogController::class, 'resend'])->name('emails.resend');
        });

        Route::middleware('can:manage-inbox')->group(function () {
            Route::get('inbox', [InboxController::class, 'index'])->name('inbox.index');
            Route::get('inbox/new', [InboxController::class, 'create'])->name('inbox.create');
            Route::post('inbox', [InboxController::class, 'store'])->name('inbox.store');
            Route::get('inbox/{thread}', [InboxController::class, 'show'])->name('inbox.show');
            Route::patch('inbox/{thread}', [InboxController::class, 'update'])->name('inbox.update');
            Route::delete('inbox/{thread}', [InboxController::class, 'destroy'])->name('inbox.destroy');
            Route::post('inbox/{thread}/reply', [InboxController::class, 'reply'])->name('inbox.reply');
            Route::get('inbox-files/{attachment}', [InboxController::class, 'attachment'])->name('inbox.attachment');

            Route::post('push-subscriptions', [PushSubscriptionController::class, 'store'])->name('push.store');
            Route::delete('push-subscriptions', [PushSubscriptionController::class, 'destroy'])->name('push.destroy');
            Route::post('push-subscriptions/test', [PushSubscriptionController::class, 'test'])->name('push.test');
        });

        Route::middleware('can:manage-content')->group(function () {
            Route::resource('posts', PostController::class)->except('show');
            Route::get('pages', [ContentPageController::class, 'index'])->name('pages.index');
            Route::get('pages/{slug}', [ContentPageController::class, 'edit'])->name('pages.edit')
                ->whereIn('slug', array_keys(ContentPageController::PAGES));
            Route::put('pages/{slug}', [ContentPageController::class, 'update'])->name('pages.update')
                ->whereIn('slug', array_keys(ContentPageController::PAGES));
            Route::resource('reviews', ReviewController::class)->except('show');
            Route::post('reviews/{review}/decision', [ReviewController::class, 'decide'])->name('reviews.decide');
        });

        Route::middleware('can:manage-events')->group(function () {
            Route::resource('events', EventController::class)->except('show');
            Route::get('events/{event}/registrations', [RegistrationController::class, 'index'])->name('events.registrations');
            Route::get('events/{event}/participants.csv', [RegistrationController::class, 'export'])->name('events.export');
            Route::get('registrations/{registration}', [RegistrationController::class, 'show'])->name('registrations.show');
            Route::post('registrations/{registration}/decision', [RegistrationController::class, 'decide'])->name('registrations.decide');
            Route::post('registrations/{registration}/payment', [RegistrationController::class, 'payment'])->name('registrations.payment');
            Route::patch('registrations/{registration}/attended', [RegistrationController::class, 'attended'])->name('registrations.attended');
        });
    });
});
