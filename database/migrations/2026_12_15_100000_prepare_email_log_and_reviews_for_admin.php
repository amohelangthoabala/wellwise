<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Links a failed email to its failed_jobs row, so staff can send it again.
        Schema::table('email_logs', function (Blueprint $table) {
            $table->uuid('failed_job')->nullable()->after('last_error');
        });

        // Staff add reviews that reached them by email or WhatsApp, which have no customer account.
        Schema::table('reviews', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('email_logs', function (Blueprint $table) {
            $table->dropColumn('failed_job');
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable(false)->change();
        });
    }
};
