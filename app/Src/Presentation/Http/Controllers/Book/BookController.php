<?php

namespace App\Src\Presentation\Http\Controllers\Book;

use App\Src\Business\Actions\Book\AddBookAction;
use App\Src\Presentation\Http\Controllers\Controller;
use App\Src\Presentation\Http\Requests\Book\StoreBookRequest;
use App\Src\Presentation\Responses\ApiResponse;

class BookController extends Controller
{
    public function store(StoreBookRequest $request, AddBookAction $action)
    {
        $data = $request->validated();

        $action->handle(
            title: $data['title'],
            author: $data['author'],
            isbn: $data['isbn'],
            dailyFineRate: $data['daily_fine_rate'],
            price: $data['price']
        );

        return ApiResponse::success(
            message: 'Book created successfully',
            status: 201
        );
    }
}
