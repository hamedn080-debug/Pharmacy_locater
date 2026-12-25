<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Extends the default Laravel users table instead of replacing it.
        // role_id has no default, so this must run on an empty users table
        // (php artisan migrate:fresh --seed).
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_id')->after('id')->constrained()->restrictOnDelete();
            $table->foreignId('city_id')->nullable()->after('role_id')->constrained()->nullOnDelete();
            $table->string('phone', 20)->nullable()->unique()->after('email');
            $table->enum('status', ['active', 'suspended'])->default('active')->after('phone');
            $table->string('locale', 5)->default('ar')->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('role_id');
            $table->dropConstrainedForeignId('city_id');
            $table->dropUnique(['phone']);
            $table->dropColumn(['phone', 'status', 'locale']);
        });
    }
};
