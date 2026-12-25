<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A hold never changes stock_batches.quantity.
        // Available = valid batches - holds where status = 'active' AND expires_at > now.
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->char('code', 8)->unique();                    // shown at pick-up
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('pharmacy_medicine_id')->constrained('pharmacy_medicine')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 12, 2);                 // price promised to the customer
            $table->enum('status', ['active', 'picked_up', 'cancelled', 'expired'])->default('active');
            $table->dateTime('expires_at');
            $table->dateTime('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancel_reason', 255)->nullable();
            $table->timestamps();

            $table->index(['pharmacy_medicine_id', 'status', 'expires_at'], 'reservations_active_holds_index');
            $table->index(['customer_id', 'status', 'expires_at'], 'reservations_customer_index');
            $table->index(['status', 'expires_at'], 'reservations_expiry_index');
        });

        DB::statement("ALTER TABLE reservations ADD CONSTRAINT reservations_check
            CHECK (quantity > 0 AND unit_price > 0
                   AND ((status = 'active' AND closed_at IS NULL) OR (status <> 'active' AND closed_at IS NOT NULL)))");
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
