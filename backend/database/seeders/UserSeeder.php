<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'andi.pratama@asetit.local'],
            [
                'name' => 'Andi Pratama',
                'password' => 'password',
            ]
        );
    }
}
