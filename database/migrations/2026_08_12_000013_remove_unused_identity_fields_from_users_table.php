<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('email');
            $table->dropUnique('nik');
            $table->dropColumn(['email', 'nik', 'no_kk', 'birth_date']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email', 150)->nullable()->unique()->after('name');
            $table->string('nik', 30)->nullable()->unique()->after('role');
            $table->string('no_kk', 30)->nullable()->after('nik');
            $table->date('birth_date')->nullable()->after('phone');
        });
    }
};
