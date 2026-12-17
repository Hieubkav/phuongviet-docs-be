<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $username = env('ADMIN_USERNAME', 'ntnhan');
        $password = env('ADMIN_PASSWORD', 'Nhan6483@4836483');

        User::query()->updateOrCreate(
            ['username' => $username],
            [
                'name' => 'Quản trị viên',
                'email' => "{$username}@pv-hdsd.local",
                'password' => $password,
            ],
        );
    }
}
