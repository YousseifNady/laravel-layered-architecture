<?php

namespace App\Src\Business\Actions\User;

use App\Src\DataAccess\Enums\User\UserRole;
use App\Src\DataAccess\Models\User;
use Illuminate\Support\Facades\DB;

class RegisterMember
{
    public function handle(string $name, string $email, string $password): string
    {
        return DB::transaction(function () use ($name, $email, $password): string {
            $member = $this->createMember($name, $email, $password);

            return $this->issueToken($member);
        });
    }

    private function createMember(string $name, string $email, string $password): User
    {
        $member = new User([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ]);
        $member->role = UserRole::Member;
        $member->save();

        return $member;
    }

    private function issueToken(User $member): string
    {
        return $member->createToken('library-api')->plainTextToken;
    }
}
