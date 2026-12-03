<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 100)->unique();
            $table->foreignId('user_id');
            $table->foreignId('property_id');
            $table->date('billing_period');
            $table->date('due_date');
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->enum('status', ['unpaid', 'partial', 'paid', 'overdue', 'cancelled'])->default('unpaid');
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();

            $table->unique(['property_id', 'billing_period'], 'unique_property_period');
            $table->index('user_id', 'idx_invoices_user_id');
            $table->index('property_id', 'idx_invoices_property_id');
            $table->index('billing_period', 'idx_invoices_billing_period');
            $table->index('status', 'idx_invoices_status');
            $table->foreign('user_id', 'fk_invoices_user')
                ->references('id')->on('users')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('property_id', 'fk_invoices_property')
                ->references('id')->on('properties')
                ->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
