<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The project depends on MySQL 8.0.16+: enforced CHECK constraints and the
        // built-in ngram parser. MariaDB (shipped with XAMPP) has no ngram parser,
        // so stop here with a clear message instead of failing half way.
        if (DB::getDriverName() === 'mysql' || DB::getDriverName() === 'mariadb') {
            $version = DB::selectOne('select version() as v')->v;

            if (stripos($version, 'mariadb') !== false || version_compare($version, '8.0.16', '<')) {
                throw new RuntimeException("PharmaConnect needs MySQL 8.0.16 or newer. Found: {$version}");
            }
        }

        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->string('name_ar', 80)->unique();
            $table->string('name_en', 80)->unique();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cities');
    }
};
