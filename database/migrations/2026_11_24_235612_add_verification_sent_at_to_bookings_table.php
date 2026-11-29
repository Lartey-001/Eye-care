<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * When the latest email-confirmation link was sent. A guest can ask for a new link; each link is valid
     * for the configured number of days from this moment. Existing rows fall back to created_at.
     */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->timestamp('verification_sent_at')->nullable()->after('verification_token_hash');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('verification_sent_at');
        });
    }
};
