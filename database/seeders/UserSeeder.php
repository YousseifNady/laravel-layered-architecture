<?php

namespace Database\Seeders;

use App\Src\DataAccess\Enums\User\UserRole;
use App\Src\DataAccess\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Seed the development user accounts.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $this->seedUser('Library Admin', 'admin@example.com', UserRole::Librarian);
        $this->seedUser('Library Member', 'member@example.com', UserRole::Member);
    }

    private function seedUser(string $name, string $email, UserRole $role): void
    {
        $user = User::query()->updateOrCreate(
            [
                'email' => $email,
            ],
            [
                'name' => $name,
                'password' => 'password',
            ]
        );

        $user->role = $role;

        $user->save();
    }
}
