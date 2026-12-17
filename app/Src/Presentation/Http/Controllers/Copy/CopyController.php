<?php

namespace App\Src\Presentation\Http\Controllers\Book;

use App\Src\Business\Actions\Book\AddCopyAction;
use App\Src\Presentation\Http\Controllers\Controller;
use App\Src\Presentation\Http\Requests\Book\StoreCopyRequest;
use App\Src\Presentation\Responses\ApiResponse;

class CopyController extends Controller
{
    public function store(StoreCopyRequest $request, AddCopyAction $action)
    {
        $data = $request->validated();

        $action->handle(
            bookId: $data['book_id'],
            barcode: $data['barcode']
        );

        return ApiResponse::success(
            message: 'Copy created successfully',
            status: 201
        );
    }
}
