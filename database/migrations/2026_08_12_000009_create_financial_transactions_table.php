<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fund_type_id');
            $table->enum('type', ['income', 'expense']);
            $table->decimal('amount', 15, 2)->default(0);
            $table->date('transaction_date');
            $table->text('description')->nullable();
            $table->string('reference_type', 100)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->foreignId('created_by');
            $table->timestamps();

            $table->index('fund_type_id', 'idx_financial_fund');
            $table->index('type', 'idx_financial_type');
            $table->index('transaction_date', 'idx_financial_date');
            $table->index('created_by', 'idx_financial_creator');
            $table->foreign('fund_type_id', 'fk_financial_fund')
                ->references('id')->on('fund_types')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('created_by', 'fk_financial_creator')
                ->references('id')->on('users')
                ->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_transactions');
    }
};
