<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // One row per year; the reference generator locks the row to allocate EC-YYYY-NNNN numbers safely.
        Schema::create('booking_reference_sequences', function (Blueprint $table) {
            $table->unsignedSmallInteger('year')->primary();
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();

            // Ownership and links. user_id is null for guest requests until linked to a verified account.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('organisation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('service_id')->constrained()->restrictOnDelete();

            $table->string('request_type', 30);
            $table->string('status', 40)->index();
            $table->timestamp('status_changed_at')->nullable();

            // Requester details as submitted (snapshot; guests have no account or organisation record).
            $table->string('contact_name', 150);
            $table->string('contact_email')->index();
            $table->string('contact_phone', 30);
            $table->string('organisation_name', 200)->nullable();
            $table->string('organisation_type', 30)->nullable();

            // Request.
            $table->date('preferred_date');
            $table->date('alternative_date')->nullable();
            $table->string('location');
            $table->unsignedInteger('estimated_participants');
            $table->text('requester_notes')->nullable();
            $table->timestamp('privacy_accepted_at');

            // Guest email verification: requests enter the admin review queue only once verified_at is set.
            $table->timestamp('verified_at')->nullable()->index();
            $table->string('verification_token_hash', 64)->nullable();

            // Agreed schedule (set when Confirmed / Scheduled).
            $table->date('scheduled_date')->nullable()->index();
            $table->time('starts_at')->nullable();
            $table->time('ends_at')->nullable();
            $table->string('venue')->nullable();

            $table->text('admin_notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'scheduled_date']);
        });

        Schema::create('booking_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_type', 20);
            $table->text('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['booking_id', 'created_at']);
        });

        Schema::create('booking_alternatives', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('proposed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('proposed_date');
            $table->time('starts_at')->nullable();
            $table->time('ends_at')->nullable();
            $table->string('venue')->nullable();
            $table->text('message')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->timestamp('responded_at')->nullable();
            $table->text('response_note')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('booking_alternatives');
        Schema::dropIfExists('booking_status_histories');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('booking_reference_sequences');
    }
};
