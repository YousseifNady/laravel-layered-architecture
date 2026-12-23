<?php

namespace App\Src\Business\Actions\User;

use App\Src\Business\Exceptions\User\InvalidCredentialsException;
use App\Src\DataAccess\Models\User;
use Illuminate\Support\Facades\Hash;

class LoginUser
{
    public function handle(string $email, string $password): string
    {
        return $this->issueToken($this->authenticate($email, $password));
    }

    private function authenticate(string $email, string $password): User
    {
        $user = User::query()->where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw new InvalidCredentialsException;
        }

        return $user;
    }

    private function issueToken(User $user): string
    {
        return $user->createToken('library-api')->plainTextToken;
    }
}
