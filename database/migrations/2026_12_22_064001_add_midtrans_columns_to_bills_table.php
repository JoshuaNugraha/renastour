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
        Schema::table('bills', function (Blueprint $table): void {
            $table->string('midtrans_order_id', 100)->nullable()->unique()->after('payment_reference');
            $table->string('midtrans_transaction_id', 100)->nullable()->index()->after('midtrans_order_id');
            $table->string('midtrans_transaction_status', 50)->nullable()->after('midtrans_transaction_id');
            $table->string('midtrans_fraud_status', 50)->nullable()->after('midtrans_transaction_status');
            $table->string('midtrans_snap_token')->nullable()->after('midtrans_fraud_status');
            $table->string('midtrans_redirect_url', 2048)->nullable()->after('midtrans_snap_token');
            $table->json('midtrans_payload')->nullable()->after('midtrans_redirect_url');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table): void {
            $table->dropUnique(['midtrans_order_id']);
            $table->dropIndex(['midtrans_transaction_id']);
            $table->dropColumn([
                'midtrans_order_id',
                'midtrans_transaction_id',
                'midtrans_transaction_status',
                'midtrans_fraud_status',
                'midtrans_snap_token',
                'midtrans_redirect_url',
                'midtrans_payload',
            ]);
        });
    }
};
