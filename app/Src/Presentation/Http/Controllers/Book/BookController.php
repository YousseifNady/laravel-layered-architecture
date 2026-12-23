<?php

namespace App\Src\Presentation\Http\Controllers\Book;

use App\Src\Business\Actions\Book\AddBook;
use App\Src\Presentation\Http\Controllers\Controller;
use App\Src\Presentation\Http\Requests\Book\StoreBookRequest;
use App\Src\Presentation\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

class BookController extends Controller
{
    public function store(StoreBookRequest $request, AddBook $action): JsonResponse
    {
        Gate::authorize('books.create');

        $data = $request->validated();

        $action->handle(
            title: Arr::get($data, 'title'),
            author: Arr::get($data, 'author'),
            isbn: Arr::get($data, 'isbn'),
            dailyFineRate: Arr::get($data, 'daily_fine_rate'),
            price: Arr::get($data, 'price')
        );

        return ApiResponse::success(
            message: 'Book created successfully',
            status: 201
        );
    }
}
