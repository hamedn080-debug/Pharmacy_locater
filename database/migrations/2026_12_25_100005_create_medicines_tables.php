<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('active_ingredients', function (Blueprint $table) {
            $table->id();
            $table->string('name_ar', 150);
            $table->string('name_en', 150)->unique();
            $table->timestamps();
        });

        Schema::create('medicines', function (Blueprint $table) {
            $table->id();
            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->string('manufacturer', 150)->nullable();
            $table->enum('dosage_form', [
                'tablet', 'capsule', 'syrup', 'suspension', 'injection',
                'inhaler', 'cream', 'drops', 'suppository', 'powder',
            ]);
            $table->string('pack_size', 60)->nullable();
            $table->string('barcode', 20)->nullable()->unique();
            $table->enum('dispensing_type', ['otc', 'prescription', 'controlled'])->default('otc');

            // Normalised names + ingredients (see App\Support\ArabicNormalizer).
            $table->string('search_text', 600);
            // Same key = same ingredients, strengths and dosage form = scientific alternative.
            $table->char('composition_key', 64);

            $table->boolean('is_active')->default(true);
            $table->string('deactivation_reason', 255)->nullable();
            $table->timestamps();

            $table->unique(['name_en', 'composition_key', 'pack_size'], 'medicines_identity_unique');
            $table->index(['composition_key', 'is_active']);
        });

        DB::statement('ALTER TABLE medicines ADD CONSTRAINT medicines_deactivation_check
            CHECK (is_active = true OR deactivation_reason IS NOT NULL)');

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE medicines ADD FULLTEXT INDEX medicines_search_fulltext (search_text) WITH PARSER ngram');
        }

        Schema::create('medicine_ingredient', function (Blueprint $table) {
            $table->foreignId('medicine_id')->constrained()->cascadeOnDelete();
            $table->foreignId('active_ingredient_id')->constrained()->restrictOnDelete();
            $table->decimal('strength_value', 10, 3);
            $table->enum('strength_unit', ['mg', 'mcg', 'g', 'iu', 'percent']);
            $table->decimal('per_volume_ml', 8, 2)->nullable();   // 120 mg per 5 ml
            $table->primary(['medicine_id', 'active_ingredient_id']);
            $table->index('active_ingredient_id');
        });

        DB::statement('ALTER TABLE medicine_ingredient ADD CONSTRAINT medicine_ingredient_strength_check
            CHECK (strength_value > 0 AND (per_volume_ml IS NULL OR per_volume_ml > 0))');
    }

    public function down(): void
    {
        Schema::dropIfExists('medicine_ingredient');
        Schema::dropIfExists('medicines');
        Schema::dropIfExists('active_ingredients');
    }
};
