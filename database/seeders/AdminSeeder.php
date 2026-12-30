<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminSeeder extends Seeder
{
    /**
     * Seed the initial Admin account.
     * Credentials are read from environment variables and never hardcoded in the repository.
     */
    public function run(): void
    {
        $name = env('ADMIN_NAME', 'Administrator');
        $email = env('ADMIN_EMAIL', 'admin@dqueenflorist.test');
        $password = env('ADMIN_PASSWORD');

        if (blank($password)) {
            $password = Str::password(16);
            $this->command?->warn('ADMIN_PASSWORD belum diatur. Password sementara Admin: '.$password);
        }

        User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => $password,
            ],
        );
    }
}
