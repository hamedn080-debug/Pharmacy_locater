<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pharmacies', function (Blueprint $table) {
            $table->id();
            // One owner may have several branches, so owner_id is not unique.
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('city_id')->constrained()->restrictOnDelete();
            $table->string('name_ar', 150);
            $table->string('name_en', 150)->nullable();
            $table->string('license_number', 60)->unique();
            $table->string('phone', 20);
            $table->string('whatsapp', 20)->nullable();
            $table->string('address_ar', 255);
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->enum('review_status', ['pending', 'approved', 'rejected', 'suspended'])->default('pending');
            $table->enum('operational_status', ['operating', 'temporarily_closed'])->default('operating');
            $table->boolean('is_24h')->default(false);
            $table->dateTime('stock_updated_at')->nullable();   // drives the data-trust badge
            $table->timestamps();

            $table->index(['review_status', 'operational_status', 'city_id'], 'pharmacies_visible_index');
            $table->index(['latitude', 'longitude'], 'pharmacies_location_index');   // bounding box
        });

        DB::statement('ALTER TABLE pharmacies ADD CONSTRAINT pharmacies_location_check
            CHECK (latitude BETWEEN -90 AND 90 AND longitude BETWEEN -180 AND 180)');

        Schema::create('pharmacy_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_id')->constrained()->restrictOnDelete();
            $table->foreignId('admin_id')->constrained('users')->restrictOnDelete();
            $table->enum('from_status', ['pending', 'approved', 'rejected', 'suspended']);
            $table->enum('to_status', ['pending', 'approved', 'rejected', 'suspended']);
            $table->string('reason', 500)->nullable();
            $table->dateTime('created_at');

            $table->index(['pharmacy_id', 'created_at']);
        });

        DB::statement("ALTER TABLE pharmacy_reviews ADD CONSTRAINT pharmacy_reviews_reason_check
            CHECK (to_status NOT IN ('rejected', 'suspended') OR reason IS NOT NULL)");

        Schema::create('pharmacy_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week');         // 0 = Sunday ... 6 = Saturday
            $table->time('opens_at');
            $table->time('closes_at');                          // earlier than opens_at = after midnight
            $table->timestamps();

            $table->unique(['pharmacy_id', 'day_of_week', 'opens_at']);
        });

        DB::statement('ALTER TABLE pharmacy_hours ADD CONSTRAINT pharmacy_hours_check
            CHECK (day_of_week <= 6 AND opens_at <> closes_at)');
    }

    public function down(): void
    {
        Schema::dropIfExists('pharmacy_hours');
        Schema::dropIfExists('pharmacy_reviews');
        Schema::dropIfExists('pharmacies');
    }
};
