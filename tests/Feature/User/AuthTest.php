<?php

namespace Tests\Feature\User;

use App\Src\DataAccess\Enums\User\UserRole;
use App\Src\DataAccess\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_registers_a_member_even_when_the_payload_requests_librarian_role(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'New Member',
            'email' => 'new-member@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'role' => UserRole::Librarian->value,
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer');

        $user = User::query()->where('email', 'new-member@example.com')->firstOrFail();

        $this->assertSame(UserRole::Member, $user->role);
        $this->assertTrue(Hash::check('secret-password', $user->password));
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_returns_a_token_for_valid_login_credentials(): void
    {
        User::factory()->create([
            'email' => 'member@example.com',
            'password' => 'secret-password',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'member@example.com',
            'password' => 'secret-password',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer');

        $this->assertIsString($response->json('data.token'));
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_returns_401_with_the_same_message_for_unknown_email_and_wrong_password(): void
    {
        User::factory()->create([
            'email' => 'member@example.com',
            'password' => 'secret-password',
        ]);

        $unknownEmailResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'unknown@example.com',
            'password' => 'secret-password',
        ]);
        $wrongPasswordResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'member@example.com',
            'password' => 'wrong-password',
        ]);

        $unknownEmailResponse->assertUnauthorized()
            ->assertJsonPath('message', 'Email or password is incorrect.');
        $wrongPasswordResponse->assertUnauthorized()
            ->assertJsonPath('message', 'Email or password is incorrect.');

        $this->assertSame(
            $unknownEmailResponse->json('message'),
            $wrongPasswordResponse->json('message')
        );
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_logout_revokes_only_the_current_access_token(): void
    {
        $user = User::factory()->create();
        $currentToken = $user->createToken('current-token');
        $user->createToken('other-token');

        $response = $this->withToken($currentToken->plainTextToken)
            ->postJson('/api/v1/auth/logout');

        $response->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_returns_the_standard_401_response_for_an_unauthenticated_library_request(): void
    {
        $this->getJson('/api/v1/loans')
            ->assertUnauthorized()
            ->assertJson([
                'success' => false,
                'message' => 'Unauthenticated.',
                'errors' => null,
            ]);
    }

    public function test_throttles_login_after_five_failed_attempts(): void
    {
        $credentials = [
            'email' => 'unknown@example.com',
            'password' => 'wrong-password',
        ];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/v1/auth/login', $credentials)->assertUnauthorized();
        }

        $this->postJson('/api/v1/auth/login', $credentials)->assertTooManyRequests();
    }
}
