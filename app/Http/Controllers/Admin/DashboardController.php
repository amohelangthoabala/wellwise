<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EnquiryStatus;
use App\Enums\FulfilmentStatus;
use App\Enums\OrderStatus;
use App\Enums\RegistrationStatus;
use App\Models\EmailLog;
use App\Models\Enquiry;
use App\Models\EventRegistration;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** What needs attention today, for the areas this staff member can open. */
class DashboardController extends AdminController
{
    public function __invoke(Request $request): Response
    {
        $orders = $request->user()?->can('manage-orders') ?? false;

        return Inertia::render('dashboard', [
            'orders' => $orders ? [
                'toVerify' => Order::query()->where('status', OrderStatus::PaymentSubmitted)->count(),
                'awaiting' => Order::query()->where('status', OrderStatus::AwaitingPayment)->count(),
                'toFulfil' => Order::query()->where('status', OrderStatus::Paid)
                    ->whereNotIn('fulfilment_status', [FulfilmentStatus::Collected, FulfilmentStatus::Delivered])->count(),
                'paidThisMonth' => Order::query()->where('status', OrderStatus::Paid)->where('paid_at', '>=', now()->startOfMonth())
                    ->selectRaw('currency, count(*) as orders, sum(total) as total')->groupBy('currency')->get()
                    ->map(fn (Order $row) => ['currency' => $row->currency, 'orders' => (int) $row->getAttribute('orders'), 'total' => (float) $row->getAttribute('total')]),
                'lowStock' => Product::query()->published()->where('is_digital', false)->whereNotNull('stock')
                    ->whereColumn('stock', '<=', 'low_stock_threshold')->orderBy('stock')
                    ->get(['title', 'format', 'stock'])->map(fn (Product $p) => ['title' => "{$p->title} • {$p->format}", 'stock' => (int) $p->stock]),
                'failedEmails' => EmailLog::query()->whereIn('status', ['failed', 'bounced'])->count(),
            ] : null,
            'inbox' => [
                'new' => Enquiry::query()->where('status', EnquiryStatus::New)->count(),
                'mine' => Enquiry::query()->whereIn('status', [EnquiryStatus::New, EnquiryStatus::InProgress, EnquiryStatus::Quoted])
                    ->where('assigned_to', $request->user()?->id)->count(),
                'applications' => ($request->user()?->can('manage-events') ?? false)
                    ? EventRegistration::query()->where('status', RegistrationStatus::Applied)->count()
                    : null,
            ],
        ]);
    }
}
