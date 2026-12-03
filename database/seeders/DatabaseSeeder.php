<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Data utama aplikasi adalah dataset riset C4.5 (138 warga). Seeder ini
     * membutuhkan akun admin yang sudah ada; akun admin tidak dibuat ulang.
     */
    public function run(): void
    {
        $this->call(ResearchDatasetSeeder::class);
    }
}
