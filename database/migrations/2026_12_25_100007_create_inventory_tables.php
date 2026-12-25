<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What a pharmacy sells and for how much. Quantities live in stock_batches.
        Schema::create('pharmacy_medicine', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_id')->constrained()->restrictOnDelete();
            $table->foreignId('medicine_id')->constrained()->restrictOnDelete();
            $table->decimal('price', 12, 2);
            $table->unsignedInteger('reorder_level')->default(5);
            $table->timestamps();

            $table->unique(['pharmacy_id', 'medicine_id']);       // this prevents duplicates, not owner_id
            $table->index(['medicine_id', 'price']);
        });

        DB::statement('ALTER TABLE pharmacy_medicine ADD CONSTRAINT pharmacy_medicine_price_check CHECK (price > 0)');

        Schema::create('stock_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_medicine_id')->constrained('pharmacy_medicine')->restrictOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->string('batch_number', 50);
            $table->date('expiry_date');                          // last day it may be sold
            $table->unsignedInteger('quantity');                  // physically on the shelf
            $table->timestamps();

            $table->unique(['pharmacy_medicine_id', 'batch_number']);
            $table->index(['pharmacy_medicine_id', 'expiry_date', 'quantity'], 'stock_batches_fefo_index');
            $table->index(['expiry_date', 'quantity']);           // 60 / 30 day alerts
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_batches');
        Schema::dropIfExists('pharmacy_medicine');
    }
};
