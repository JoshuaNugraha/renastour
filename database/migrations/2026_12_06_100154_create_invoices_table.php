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
        Schema::create('invoices', function (Blueprint $table): void {
            $table->id();
            $table->string('no_form')->unique();
            $table->dateTime('invoice_datetime');
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('tour_id')->constrained('tours')->restrictOnDelete();
            $table->foreignId('tour_variant_id')->nullable()->constrained('tour_variants')->restrictOnDelete();
            $table->unsignedInteger('total_adult')->default(0);
            $table->unsignedInteger('total_child')->default(0);
            $table->decimal('price_adult', 15, 2)->default(0);
            $table->decimal('price_child', 15, 2)->default(0);
            $table->string('status', 50)->index();
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->string('tax_invoice_number')->nullable()->unique();
            $table->date('tax_invoice_date')->nullable();
            $table->decimal('total_tax', 15, 2)->default(0);
            $table->decimal('discount1', 15, 2)->default(0);
            $table->string('discount1_text')->nullable();
            $table->decimal('discount2', 15, 2)->default(0);
            $table->string('discount2_text')->nullable();
            $table->decimal('total_discount', 15, 2)->default(0);
            $table->decimal('subtotal_amount', 15, 2)->default(0);
            $table->decimal('outstanding_amount', 15, 2)->default(0);
            $table->decimal('payment_amount', 15, 2)->default(0);
            $table->decimal('return_amount', 15, 2)->default(0);
            $table->date('due_date')->nullable();
            $table->text('note')->nullable();
            $table->foreignId('create_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('update_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
                $table->fullText('note');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
