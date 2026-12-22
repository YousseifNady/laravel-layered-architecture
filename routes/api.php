<?php

use App\Src\Presentation\Http\Controllers\Book\BookController;
use App\Src\Presentation\Http\Controllers\Copy\CopyController;
use App\Src\Presentation\Http\Controllers\Loan\LoanController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    Route::prefix('books')->group(function () {

        Route::post('/', [BookController::class, 'store']);
    });

    Route::prefix('copies')->group(function () {

        Route::post('/', [CopyController::class, 'store']);
    });

    Route::prefix('loans')->group(function () {

        Route::post('/', [LoanController::class, 'store']);

        Route::prefix('{loanId}')->group(function () {

            Route::post('return', [LoanController::class, 'returnCopy']);
        });
    });
});
