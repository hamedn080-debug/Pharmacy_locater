<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_medicine_id')->constrained('pharmacy_medicine')->restrictOnDelete();
            $table->foreignId('stock_batch_id')->nullable()->constrained('stock_batches')->restrictOnDelete();
            $table->foreignId('reservation_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();   // null = the system
            $table->enum('type', ['stock_in', 'dispense', 'adjustment', 'expired_disposal', 'hold', 'release']);
            $table->enum('source', ['manual', 'csv', 'reservation', 'restock', 'system'])->default('manual');

            // Stock movements describe one batch. Holds describe reserved units only.
            $table->integer('quantity_change')->default(0);
            $table->unsignedInteger('quantity_before')->nullable();
            $table->unsignedInteger('quantity_after')->nullable();
            $table->integer('held_change')->default(0);

            $table->string('reason', 255)->nullable();
            $table->dateTime('created_at');

            $table->index(['pharmacy_medicine_id', 'created_at']);
            $table->index(['type', 'created_at']);
        });

        DB::statement("ALTER TABLE inventory_logs ADD CONSTRAINT inventory_logs_movement_check CHECK (
            (type IN ('hold', 'release')
                AND quantity_change = 0 AND quantity_before IS NULL AND quantity_after IS NULL AND held_change <> 0)
            OR
            (type NOT IN ('hold', 'release')
                AND quantity_change <> 0 AND quantity_before IS NOT NULL AND quantity_after IS NOT NULL
                AND quantity_before + quantity_change = quantity_after)
        )");

        DB::statement("ALTER TABLE inventory_logs ADD CONSTRAINT inventory_logs_direction_check CHECK (
            (type <> 'stock_in' OR quantity_change > 0)
            AND (type NOT IN ('dispense', 'expired_disposal') OR quantity_change < 0)
            AND (type <> 'hold' OR held_change > 0)
            AND (type <> 'release' OR held_change < 0)
            AND (type <> 'adjustment' OR reason IS NOT NULL)
        )");

        // Append-only: an audit trail that can be edited proves nothing.
        if (DB::getDriverName() === 'mysql') {
            DB::unprepared("CREATE TRIGGER inventory_logs_no_update BEFORE UPDATE ON inventory_logs
                FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'inventory_logs is append-only'");
            DB::unprepared("CREATE TRIGGER inventory_logs_no_delete BEFORE DELETE ON inventory_logs
                FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'inventory_logs is append-only'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_logs');   // drops its triggers too
    }
};
