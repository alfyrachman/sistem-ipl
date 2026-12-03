<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_transaction_invoice', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_transaction_id');
            $table->foreignId('invoice_id');
            $table->timestamps();

            $table->unique(['payment_transaction_id', 'invoice_id'], 'uniq_payment_tx_invoice');
            $table->index('invoice_id', 'idx_payment_tx_invoice_invoice');
            $table->foreign('payment_transaction_id', 'fk_ptx_invoice_transaction')
                ->references('id')->on('payment_transactions')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('invoice_id', 'fk_ptx_invoice_invoice')
                ->references('id')->on('invoices')
                ->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_transaction_invoice');
    }
};
