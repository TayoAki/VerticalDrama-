<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(StaffSeeder::class);
        $this->call(CatalogueSeeder::class);
        $this->call(VoteSeeder::class);
    }
}
