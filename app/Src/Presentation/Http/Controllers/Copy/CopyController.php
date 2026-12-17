<?php

namespace App\Src\Presentation\Http\Controllers\Copy;

use App\Src\Business\Actions\Copy\AddCopy;
use App\Src\Presentation\Http\Controllers\Controller;
use App\Src\Presentation\Http\Requests\Copy\StoreCopyRequest;
use App\Src\Presentation\Http\Responses\ApiResponse;

class CopyController extends Controller
{
    public function store(StoreCopyRequest $request, AddCopy $action, int $bookId)
    {
        $data = $request->validated();

        $action->handle(
            bookId: $bookId,
            barcode: $data['barcode']
        );

        return ApiResponse::success(
            message: 'Copy created successfully',
            status: 201
        );
    }
}
