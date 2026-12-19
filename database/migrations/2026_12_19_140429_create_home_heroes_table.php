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
        Schema::create('home_heroes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('page_id')->constrained('pages')->cascadeOnDelete();
            $table->unsignedInteger('sequence')->default(0)->index();
            $table->string('kicker', 120)->nullable();
            $table->string('title', 160);
            $table->text('caption')->nullable();
            $table->string('image_alt', 160)->nullable();
            $table->string('primary_button_label', 60)->nullable();
            $table->string('primary_button_url', 255)->nullable();
            $table->string('secondary_button_label', 60)->nullable();
            $table->string('secondary_button_url', 255)->nullable();
            $table->foreignId('create_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('update_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('home_heroes');
    }
};
