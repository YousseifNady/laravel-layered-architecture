<?php

namespace App\Src\Business\Actions\User;

use App\Src\Business\Exceptions\User\UserNotFoundException;
use App\Src\DataAccess\Models\User;

class LogoutUser
{
    public function handle(int $userId, int $tokenId): void
    {
        $user = $this->findUser($userId);

        $this->revokeToken($user, $tokenId);
    }

    private function findUser(int $userId): User
    {
        $user = User::query()->find($userId);

        if (! $user) {
            throw new UserNotFoundException;
        }

        return $user;
    }

    private function revokeToken(User $user, int $tokenId): void
    {
        $user->tokens()->whereKey($tokenId)->delete();
    }
}
