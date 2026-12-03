<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id');
            $table->foreignId('fee_component_id');
            $table->string('component_name', 100);
            $table->decimal('amount', 15, 2)->default(0);
            $table->enum('status', ['unpaid', 'paid'])->default('unpaid');
            $table->timestamps();

            $table->index('invoice_id', 'idx_invoice_items_invoice');
            $table->index('fee_component_id', 'idx_invoice_items_component');
            $table->foreign('invoice_id', 'fk_invoice_items_invoice')
                ->references('id')->on('invoices')
                ->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('fee_component_id', 'fk_invoice_items_component')
                ->references('id')->on('fee_components')
                ->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
    }
};
