<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The shop's own email inbox. Resend receives mail for the domain and tells the site,
 * which stores each conversation here; replies and new emails go out through the email log.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mail_threads', function (Blueprint $table) {
            $table->id();
            $table->string('mailbox');
            $table->string('contact_email');
            $table->string('contact_name')->nullable();
            $table->string('subject');
            $table->string('snippet')->nullable();
            $table->string('folder', 20)->default('inbox');
            $table->boolean('is_unread')->default(false);
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->nullableMorphs('related');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('message_count')->default(0);
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();

            $table->index(['folder', 'last_message_at']);
            $table->index('contact_email');
        });

        Schema::create('mail_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mail_thread_id')->constrained()->cascadeOnDelete();
            $table->string('direction', 3);
            $table->string('provider_id')->nullable()->unique();
            $table->string('message_id')->nullable()->index();
            $table->string('in_reply_to')->nullable();
            $table->text('references')->nullable();
            $table->string('from_email');
            $table->string('from_name')->nullable();
            $table->json('to');
            $table->json('cc')->nullable();
            $table->string('subject');
            $table->longText('text')->nullable();
            $table->longText('html')->nullable();
            $table->json('authentication')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('email_log_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('mail_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mail_message_id')->constrained()->cascadeOnDelete();
            $table->string('filename');
            $table->string('content_type')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->string('path');
            $table->timestamps();
        });

        // Resend's id for each sent email, and the Message-ID it went out with, so delivery
        // reports and customers' replies can be matched back to it.
        Schema::table('email_logs', function (Blueprint $table) {
            $table->string('provider_id')->nullable()->index()->after('failed_job');
            $table->string('message_id')->nullable()->index()->after('provider_id');
        });
    }

    public function down(): void
    {
        Schema::table('email_logs', function (Blueprint $table) {
            $table->dropIndex(['provider_id']);
            $table->dropIndex(['message_id']);
            $table->dropColumn(['provider_id', 'message_id']);
        });
        Schema::dropIfExists('mail_attachments');
        Schema::dropIfExists('mail_messages');
        Schema::dropIfExists('mail_threads');
    }
};
