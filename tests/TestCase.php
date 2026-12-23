<?php

namespace Tests;

use App\Src\DataAccess\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function authenticateAsMember(): User
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        return $user;
    }

    protected function authenticateAsLibrarian(): User
    {
        $user = User::factory()->librarian()->create();
        $this->actingAs($user, 'sanctum');

        return $user;
    }
}
