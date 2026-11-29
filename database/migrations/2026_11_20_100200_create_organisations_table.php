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
        Schema::create('organisations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 200)->index();
            $table->string('type', 30)->index();
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('address')->nullable();
            $table->string('town_city', 120)->nullable();
            $table->string('region', 120)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('organisation_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 150);
            $table->string('email')->nullable()->index();
            $table->string('phone', 30)->nullable();
            $table->string('position', 120)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->unique(['organisation_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('organisation_contacts');
        Schema::dropIfExists('organisations');
    }
};
