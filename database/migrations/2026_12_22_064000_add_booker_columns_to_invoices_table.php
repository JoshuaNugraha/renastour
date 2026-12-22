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
        Schema::table('invoices', function (Blueprint $table): void {
            $table->string('booker_name')->nullable()->after('tour_variant_id');
            $table->string('booker_email')->nullable()->after('booker_name');
            $table->string('booker_phone', 50)->nullable()->after('booker_email');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            $table->dropColumn([
                'booker_name',
                'booker_email',
                'booker_phone',
            ]);
        });
    }
};
