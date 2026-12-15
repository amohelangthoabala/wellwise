<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Online payments through MoPay. Each attempt to pay is a session on MoPay's hosted page;
 * when MoPay confirms it, a verified payment is recorded against the order or registration.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_sessions', function (Blueprint $table) {
            $table->id();
            $table->uuid('token')->unique();
            $table->morphs('payable');
            $table->string('provider', 20)->default('mopay');
            $table->string('session_id')->nullable()->unique();
            $table->string('reference', 64);
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3);
            $table->string('status', 20)->default('created');
            $table->string('method', 20)->nullable();
            $table->string('transaction_id')->nullable();
            $table->string('error')->nullable();
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('checked_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_sessions');
    }
};
