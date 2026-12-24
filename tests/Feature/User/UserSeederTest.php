<?php

namespace Tests\Feature\User;

use App\Src\DataAccess\Enums\User\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_development_users_with_expected_roles(): void
    {
        $this->seed();

        $this->assertDatabaseHas('users', [
            'name' => 'Library Admin',
            'email' => 'admin@example.com',
            'role' => UserRole::Librarian->value,
        ]);
        $this->assertDatabaseHas('users', [
            'name' => 'Library Member',
            'email' => 'member@example.com',
            'role' => UserRole::Member->value,
        ]);
    }

    public function test_database_seeder_skips_development_users_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->seed();

        $this->assertDatabaseCount('users', 0);
    }
}
