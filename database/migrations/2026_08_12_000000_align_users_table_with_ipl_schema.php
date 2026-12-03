<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('name', 100)->change();
            $table->string('email', 150)->change();
            $table->dropColumn('email_verified_at');
            $table->enum('role', ['admin', 'user'])->default('user')->after('password');
            $table->string('nik', 30)->nullable()->unique()->after('role');
            $table->string('no_kk', 30)->nullable()->after('nik');
            $table->string('phone', 20)->nullable()->after('no_kk');
            $table->enum('status', ['active', 'inactive'])->default('active')->after('phone');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['nik']);
            $table->dropColumn(['role', 'nik', 'no_kk', 'phone', 'status']);
            $table->string('name')->change();
            $table->string('email')->change();
            $table->timestamp('email_verified_at')->nullable()->after('email');
        });
    }
};
