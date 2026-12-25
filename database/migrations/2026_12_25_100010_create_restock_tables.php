<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Priority 2 feature.
    public function up(): void
    {
        Schema::create('restock_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_id')->constrained()->restrictOnDelete();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->enum('status', ['draft', 'sent', 'received', 'cancelled'])->default('draft');
            $table->dateTime('sent_at')->nullable();
            $table->dateTime('received_at')->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->index(['pharmacy_id', 'status']);
        });

        Schema::create('restock_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restock_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('medicine_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 12, 2);
            $table->unsignedInteger('received_quantity')->default(0);
            $table->timestamps();

            $table->unique(['restock_order_id', 'medicine_id']);
        });

        DB::statement('ALTER TABLE restock_order_items ADD CONSTRAINT restock_order_items_check
            CHECK (quantity > 0 AND unit_price > 0 AND received_quantity <= quantity)');
    }

    public function down(): void
    {
        Schema::dropIfExists('restock_order_items');
        Schema::dropIfExists('restock_orders');
    }
};
