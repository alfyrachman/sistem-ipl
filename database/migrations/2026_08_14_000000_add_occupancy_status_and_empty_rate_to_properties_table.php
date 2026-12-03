<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the "Rumah Kosong" (empty property) support.
     *
     * Rationale:
     * - properties.user_id is currently NOT NULL. An empty house has no warga,
     *   so the column must become nullable to save a property without a user.
     * - a dedicated occupancy_status column distinguishes Dihuni (occupied) from
     *   Kosong (empty). The existing status column ('active'/'inactive') is a
     *   record lifecycle flag, not an occupancy marker, so it cannot be reused.
     * - empty_rate stores the admin-defined tariff for empty properties. It is
     *   nullable and only meaningful when occupancy_status = 'empty'.
     * - invoices.user_id is made nullable so a "tagihan rumah kosong" can be
     *   created without a warga account (billing is optional for empty houses).
     */
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
            $table->enum('occupancy_status', ['occupied', 'empty'])
                ->default('occupied')
                ->after('ownership_status');
            $table->decimal('empty_rate', 15, 2)
                ->nullable()
                ->after('occupancy_status');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn(['occupancy_status', 'empty_rate']);
            $table->foreignId('user_id')->nullable(false)->change();
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable(false)->change();
        });
    }
};
