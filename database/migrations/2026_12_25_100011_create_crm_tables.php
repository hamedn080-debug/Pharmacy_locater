<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // "Tell me when it is available".
        Schema::create('availability_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('medicine_id')->constrained()->cascadeOnDelete();
            $table->foreignId('city_id')->constrained()->restrictOnDelete();
            $table->enum('status', ['open', 'notified', 'cancelled'])->default('open');
            $table->dateTime('notified_at')->nullable();
            $table->timestamps();

            // One row per wish; asking again re-opens it instead of adding a copy.
            $table->unique(['customer_id', 'medicine_id', 'city_id']);
            $table->index(['medicine_id', 'city_id', 'status']);
            $table->index(['customer_id', 'status']);
        });

        Schema::create('customer_interactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('type', ['inquiry', 'complaint', 'follow_up']);
            $table->enum('channel', ['app', 'phone', 'whatsapp', 'in_person'])->default('app');
            $table->string('subject', 150);
            $table->text('notes')->nullable();
            $table->enum('status', ['open', 'closed'])->default('open');
            $table->dateTime('follow_up_at')->nullable();
            $table->timestamps();

            $table->index(['pharmacy_id', 'status', 'follow_up_at']);
            $table->index('customer_id');
        });

        // Demand signal for the gap report. No user id and no coordinates on purpose:
        // what a person searches for is health information.
        Schema::create('search_logs', function (Blueprint $table) {
            $table->id();
            $table->string('term', 150);
            $table->string('normalized_term', 150);
            $table->foreignId('medicine_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('city_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('results_count');
            $table->dateTime('created_at');

            $table->index(['results_count', 'created_at']);
            $table->index(['city_id', 'created_at']);
        });

        // Same structure as `php artisan make:notifications-table`.
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('search_logs');
        Schema::dropIfExists('customer_interactions');
        Schema::dropIfExists('availability_requests');
    }
};
