<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Creates (or updates) the Staff member named by ADMIN_EMAIL and ADMIN_PASSWORD.
 */
final class StaffSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('headcanon.admin.email');
        $password = config('headcanon.admin.password');

        if (blank($email) || blank($password)) {
            throw new RuntimeException('Set ADMIN_EMAIL and ADMIN_PASSWORD before seeding Staff.');
        }

        User::updateOrCreate(
            ['email' => $email],
            ['name' => config('headcanon.admin.name'), 'password' => $password],
        );
    }
}
