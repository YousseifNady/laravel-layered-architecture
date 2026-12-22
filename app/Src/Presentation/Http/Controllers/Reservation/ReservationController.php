<?php

namespace App\Src\Presentation\Http\Controllers\Reservation;

use App\Src\Business\Actions\Reservation\CancelReservation;
use App\Src\Business\Actions\Reservation\ReserveBook;
use App\Src\Presentation\Http\Controllers\Controller;
use App\Src\Presentation\Http\Requests\Reservation\ReserveBookRequest;
use App\Src\Presentation\Http\Resources\Reservation\ReservationResource;
use App\Src\Presentation\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

class ReservationController extends Controller
{
    public function reserveBook(ReserveBookRequest $request, ReserveBook $action): JsonResponse
    {
        $data = $request->validated();

        $returnedData = $action->handle(bookId: $data['book_id']);

        return ApiResponse::success(
            new ReservationResource($returnedData),
            message: 'Book reserved successfully',
            status: 201
        );
    }

    public function cancel(CancelReservation $action, int $reservationId): JsonResponse
    {
        $action->handle(reservationId: $reservationId);

        return ApiResponse::success(message: 'Reservation cancelled successfully');
    }
}
