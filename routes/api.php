<?php

use App\Src\Presentation\Http\Controllers\Book\BookController;
use App\Src\Presentation\Http\Controllers\Copy\CopyController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    Route::prefix('books')->group(function () {

        Route::post('/', [BookController::class, 'store']);

        Route::prefix('{bookId}')->group(function () {

            Route::prefix('copies')->group(function () {

                Route::post('/', [CopyController::class, 'store']);
            });
        });
    });
});
