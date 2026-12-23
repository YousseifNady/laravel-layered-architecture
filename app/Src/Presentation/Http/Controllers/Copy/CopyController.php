<?php

namespace App\Src\Presentation\Http\Controllers\Copy;

use App\Src\Business\Actions\Copy\AddCopy;
use App\Src\Presentation\Http\Controllers\Controller;
use App\Src\Presentation\Http\Requests\Copy\StoreCopyRequest;
use App\Src\Presentation\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

class CopyController extends Controller
{
    public function store(StoreCopyRequest $request, AddCopy $action): JsonResponse
    {
        Gate::authorize('copies.create');

        $data = $request->validated();

        $action->handle(
            bookId: Arr::get($data, 'book_id'),
            barcode: Arr::get($data, 'barcode')
        );

        return ApiResponse::success(
            message: 'Copy created successfully',
            status: 201
        );
    }
}
