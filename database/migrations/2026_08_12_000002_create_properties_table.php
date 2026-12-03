<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->enum('type', ['rumah', 'kios']);
            $table->string('block', 20)->nullable();
            $table->string('number', 30);
            $table->enum('ownership_status', ['pemilik', 'penyewa'])->default('pemilik');
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index('user_id', 'idx_properties_user_id');
            $table->index('type', 'idx_properties_type');
            $table->foreign('user_id', 'fk_properties_user')
                ->references('id')->on('users')
                ->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
