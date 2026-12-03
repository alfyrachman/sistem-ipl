<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_rates', function (Blueprint $table) {
            $table->id();
            $table->enum('property_type', ['rumah', 'kios']);
            $table->foreignId('fee_component_id');
            $table->decimal('amount', 15, 2);
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();

            $table->index('property_type', 'idx_fee_rates_property_type');
            $table->index('fee_component_id', 'idx_fee_rates_component');
            $table->foreign('fee_component_id', 'fk_fee_rates_component')
                ->references('id')->on('fee_components')
                ->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_rates');
    }
};
