<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->text('summary')->nullable();
            $table->longText('description')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('registration_deadline')->nullable();
            $table->string('timezone', 64)->default('Africa/Maseru');
            $table->string('location')->nullable();
            $table->boolean('is_online')->default(false);
            $table->unsignedInteger('capacity')->nullable();
            $table->decimal('fee_zar', 10, 2)->default(0);
            $table->text('eligibility')->nullable();
            // Joining links and venue details, shown only to approved participants.
            $table->text('private_instructions')->nullable();
            $table->string('image')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->timestamps();
        });

        Schema::create('event_speakers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('role')->nullable();
            $table->text('bio')->nullable();
            $table->string('photo')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        // The applicant is the adult (or guardian) customer; no child records are stored.
        Schema::create('event_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('applied');
            $table->string('payment_status', 20)->default('pending');
            $table->string('assistance', 20)->default('none');
            $table->decimal('assistance_amount', 10, 2)->default(0);
            $table->unsignedInteger('waitlist_position')->nullable();
            $table->boolean('attended')->default(false);
            $table->json('answers')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->unique(['event_id', 'customer_id']);
            $table->index(['event_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_registrations');
        Schema::dropIfExists('event_speakers');
        Schema::dropIfExists('events');
    }
};
