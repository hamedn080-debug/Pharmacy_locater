<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Priority 2 feature. The tables are designed now so that later work does not
    // change the core inventory tables.
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->foreignId('city_id')->nullable()->constrained()->nullOnDelete();
            $table->string('phone', 20);
            $table->string('email', 150)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('supplier_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->cascadeOnDelete();
            $table->foreignId('medicine_id')->constrained()->cascadeOnDelete();
            $table->decimal('price', 12, 2);
            $table->unsignedInteger('min_quantity')->default(1);
            $table->date('valid_until')->nullable();
            $table->timestamps();

            $table->unique(['supplier_id', 'medicine_id']);
            $table->index(['medicine_id', 'price']);              // compare suppliers
        });

        DB::statement('ALTER TABLE supplier_prices ADD CONSTRAINT supplier_prices_check
            CHECK (price > 0 AND min_quantity > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_prices');
        Schema::dropIfExists('suppliers');
    }
};
