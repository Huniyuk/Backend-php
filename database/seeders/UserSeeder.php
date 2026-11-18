<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name'  => 'Admin',
                'email' => 'admin@huniyuk.com',
                'role'  => RoleName::ADMIN,
            ],
            [
                'name'  => 'Owner Kos',
                'email' => 'owner@huniyuk.com',
                'role'  => RoleName::OWNER_KOS,
            ],
            [
                'name'  => 'Penghuni Kos',
                'email' => 'penghuni@huniyuk.com',
                'role'  => RoleName::PENGHUNI_KOS,
            ],
        ];

        foreach ($users as $data) {
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name'              => $data['name'],
                    'password'          => 'password',
                    'email_verified_at' => now(),
                ],
            );

            $user->assignRole($data['role']->value);
        }
    }
}
