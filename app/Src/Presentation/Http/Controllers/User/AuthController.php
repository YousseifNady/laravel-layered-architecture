<?php

namespace App\Src\Presentation\Http\Controllers\User;

use App\Src\Business\Actions\User\LoginUser;
use App\Src\Business\Actions\User\LogoutUser;
use App\Src\Business\Actions\User\RegisterMember;
use App\Src\Presentation\Http\Controllers\Controller;
use App\Src\Presentation\Http\Requests\User\LoginUserRequest;
use App\Src\Presentation\Http\Requests\User\RegisterMemberRequest;
use App\Src\Presentation\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function register(RegisterMemberRequest $request, RegisterMember $action): JsonResponse
    {
        $data = $request->validated();
        $token = $action->handle(
            name: Arr::get($data, 'name'),
            email: Arr::get($data, 'email'),
            password: Arr::get($data, 'password')
        );

        return ApiResponse::success(
            data: ['token' => $token, 'token_type' => 'Bearer'],
            message: 'Member registered successfully',
            status: 201
        );
    }

    public function login(LoginUserRequest $request, LoginUser $action): JsonResponse
    {
        $data = $request->validated();
        $token = $action->handle(
            email: Arr::get($data, 'email'),
            password: Arr::get($data, 'password')
        );

        return ApiResponse::success(
            data: ['token' => $token, 'token_type' => 'Bearer'],
            message: 'Logged in successfully'
        );
    }

    public function logout(Request $request, LogoutUser $action): JsonResponse
    {
        $action->handle(
            userId: Auth::id(),
            tokenId: $request->user()->currentAccessToken()->getKey()
        );

        return ApiResponse::success(message: 'Logged out successfully');
    }
}
