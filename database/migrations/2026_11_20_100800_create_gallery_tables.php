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
        Schema::create('gallery_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // One signed consent may cover several photographs from the same event.
        // The signed form file is stored on the private disk and is never publicly accessible.
        Schema::create('consent_records', function (Blueprint $table) {
            $table->id();
            $table->boolean('consent_obtained')->default(false);
            $table->string('given_by', 200)->nullable();
            $table->date('consent_date')->nullable();
            $table->string('form_reference', 100)->nullable();
            $table->string('form_file_path')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('gallery_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gallery_category_id')->nullable()->constrained()->nullOnDelete();
            // Restrict: consent evidence cannot be deleted while a photograph relies on it.
            $table->foreignId('consent_record_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('title', 150);
            $table->string('caption', 500)->nullable();
            $table->date('event_date')->nullable();
            $table->string('event_location', 150)->nullable();
            $table->boolean('show_event_details')->default(false);
            // Null means "not yet recorded"; it must be answered before publication.
            $table->boolean('minors_pictured')->nullable();
            $table->string('image_path');
            $table->json('variants')->nullable();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('mime_type', 50);
            $table->unsignedInteger('file_size');
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_published', 'published_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gallery_entries');
        Schema::dropIfExists('consent_records');
        Schema::dropIfExists('gallery_categories');
    }
};
