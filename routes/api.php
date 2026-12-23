<?php

use App\Src\Presentation\Http\Controllers\Book\BookController;
use App\Src\Presentation\Http\Controllers\Copy\CopyController;
use App\Src\Presentation\Http\Controllers\Loan\LoanController;
use App\Src\Presentation\Http\Controllers\Reservation\ReservationController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    Route::prefix('books')->controller(BookController::class)->group(function () {

        Route::post('/', 'store');
    });

    Route::prefix('copies')->controller(CopyController::class)->group(function () {

        Route::post('/', 'store');
    });

    Route::prefix('loans')->controller(LoanController::class)->group(function () {

        Route::post('/', 'store');

        Route::prefix('{loanId}')->group(function () {

            Route::post('return', 'returnCopy');

            Route::post('renew', 'renew');
        });
    });

    Route::prefix('reservations')->controller(ReservationController::class)->group(function () {

        Route::post('/', 'reserveBook');

        Route::prefix('{reservationId}')->group(function () {

            Route::post('cancel', 'cancel');
        });
    });
});
