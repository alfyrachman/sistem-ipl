<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id');
            $table->foreignId('user_id');
            $table->string('order_id', 100)->unique();
            $table->string('transaction_id', 150)->nullable();
            $table->string('payment_method', 50)->nullable();
            $table->decimal('gross_amount', 15, 2)->default(0);
            $table->enum('transaction_status', ['pending', 'paid', 'failed', 'expired', 'cancelled'])->default('pending');
            $table->dateTime('transaction_time')->nullable();
            $table->dateTime('expiry_time')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->json('raw_response')->nullable();
            $table->timestamps();

            $table->index('invoice_id', 'idx_payment_invoice');
            $table->index('user_id', 'idx_payment_user');
            $table->index('transaction_status', 'idx_payment_status');
            $table->foreign('invoice_id', 'fk_payment_invoice')
                ->references('id')->on('invoices')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('user_id', 'fk_payment_user')
                ->references('id')->on('users')
                ->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');
    }
};
