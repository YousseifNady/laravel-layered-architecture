<?php

use App\Src\Presentation\Http\Controllers\Book\BookController;
use App\Src\Presentation\Http\Controllers\Copy\CopyController;
use App\Src\Presentation\Http\Controllers\Fine\FineController;
use App\Src\Presentation\Http\Controllers\Loan\LoanController;
use App\Src\Presentation\Http\Controllers\Reservation\ReservationController;
use App\Src\Presentation\Http\Controllers\User\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    Route::prefix('auth')->controller(AuthController::class)->group(function () {

        Route::post('register', 'register');

        Route::middleware('throttle:5,1')->group(function () {

            Route::post('login', 'login');
        });

        Route::middleware('auth:sanctum')->group(function () {

            Route::post('logout', 'logout');
        });
    });

    Route::middleware('auth:sanctum')->group(function () {

        Route::prefix('books')->controller(BookController::class)->group(function () {

            Route::post('/', 'store');

            Route::prefix('{bookId}')->group(function () {

                Route::prefix('reservations')->controller(ReservationController::class)->group(function () {

                    Route::get('/', 'indexForBook');
                });
            });
        });

        Route::prefix('copies')->controller(CopyController::class)->group(function () {

            Route::post('/', 'store');
        });

        Route::prefix('loans')->controller(LoanController::class)->group(function () {

            Route::get('/', 'index');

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

        Route::prefix('fines')->controller(FineController::class)->group(function () {

            Route::get('/', 'index');

            Route::prefix('{fineId}')->group(function () {

                Route::post('pay', 'pay');
            });
        });
    });
});
