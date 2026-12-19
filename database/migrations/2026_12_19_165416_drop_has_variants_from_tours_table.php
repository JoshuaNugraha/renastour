<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasColumn('tours', 'has_variants')) {
            Schema::table('tours', function (Blueprint $table): void {
                $table->dropColumn('has_variants');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('tours', 'has_variants')) {
            Schema::table('tours', function (Blueprint $table): void {
                $table->boolean('has_variants')->default(false)->after('price_child');
            });
        }
    }
};
