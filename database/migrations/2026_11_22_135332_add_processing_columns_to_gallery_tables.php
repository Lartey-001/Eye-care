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
        Schema::table('consent_records', function (Blueprint $table) {
            // Event or batch name, so one consent record can be picked again for later uploads.
            $table->string('label', 150)->nullable()->after('id');
        });

        Schema::table('gallery_entries', function (Blueprint $table) {
            // image_path is set once processing has produced the public display image.
            $table->string('image_path')->nullable()->change();
            // Uploaded original on the private disk until processed (it may contain GPS metadata).
            $table->string('source_path')->nullable()->after('image_path');
            $table->timestamp('processed_at')->nullable()->after('variants');
            $table->string('processing_error')->nullable()->after('processed_at');
            // "Publish straight away" was ticked at upload: publish as soon as processing succeeds.
            $table->boolean('publish_when_processed')->default(false)->after('is_published');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gallery_entries', function (Blueprint $table) {
            $table->dropColumn(['source_path', 'processed_at', 'processing_error', 'publish_when_processed']);
        });

        Schema::table('consent_records', function (Blueprint $table) {
            $table->dropColumn('label');
        });
    }
};
