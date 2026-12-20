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
        Schema::table('galleries', function (Blueprint $table): void {
            $table->foreignId('category_id')
                ->nullable()
                ->after('id')
                ->constrained('gallery_categories')
                ->restrictOnDelete();
            $table->string('slug')->nullable()->unique()->after('title');
            $table->string('location', 160)->nullable()->after('slug');
            $table->string('alt', 160)->default('')->after('location');
            $table->text('description')->nullable()->after('alt');
            $table->boolean('is_wide')->default(false)->after('sequence');
            $table->boolean('is_active')->default(true)->after('is_wide')->index();

            $table->index(['category_id', 'is_active', 'sequence']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('galleries', function (Blueprint $table): void {
            $table->dropIndex(['category_id', 'is_active', 'sequence']);
            $table->dropIndex(['is_active']);
            $table->dropUnique(['slug']);
            $table->dropConstrainedForeignId('category_id');
            $table->dropColumn([
                'slug',
                'location',
                'alt',
                'description',
                'is_wide',
                'is_active',
            ]);
        });
    }
};
