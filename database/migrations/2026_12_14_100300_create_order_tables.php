<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->string('status', 32)->default('awaiting_payment');
            $table->string('fulfilment_status', 32)->default('unfulfilled');

            // Prices as charged, in the customer's currency, with the rate used at the time.
            $table->string('country', 64);
            $table->char('currency', 3);
            $table->foreign('currency')->references('code')->on('currencies')->restrictOnDelete();
            $table->decimal('exchange_rate', 12, 6);
            $table->decimal('subtotal', 10, 2);
            $table->foreignId('discount_code_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('shipping_amount', 10, 2)->default(0);
            $table->decimal('total', 10, 2);

            // Delivery details copied at order time, so later profile changes don't rewrite history.
            $table->foreignId('delivery_method_id')->nullable()->constrained()->nullOnDelete();
            $table->string('ship_name')->nullable();
            $table->string('ship_phone', 32)->nullable();
            $table->text('ship_address')->nullable();
            $table->string('ship_city')->nullable();
            $table->string('ship_postal_code', 16)->nullable();
            $table->text('customer_notes')->nullable();

            // Stock is held until this time; a scheduled job expires unpaid orders and releases it.
            $table->timestamp('reserved_until')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('fulfilled_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'reserved_until']);
            $table->index('fulfilment_status');
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->string('format', 64)->nullable();
            $table->boolean('is_digital');
            $table->decimal('unit_price', 10, 2);
            $table->unsignedSmallInteger('quantity');
            $table->decimal('line_total', 10, 2);
            $table->timestamps();
        });

        // Every stock change with its reason; products.stock is the running balance.
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('change');
            $table->string('reason', 20);
            $table->string('note')->nullable();
            $table->timestamps();
        });

        // Payable is an order or an event registration, so books and event fees share one flow.
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->morphs('payable');
            $table->string('method', 20);
            $table->string('reference');
            $table->decimal('amount', 10, 2);
            $table->char('currency', 3);
            $table->string('proof_path')->nullable();
            $table->string('status', 20)->default('submitted');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->string('rejection_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('reference');
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 10, 2);
            $table->text('reason')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
