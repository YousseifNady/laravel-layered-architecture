<?php

namespace App\Src\Presentation\Http\Controllers\Reservation;

use App\Src\Business\Actions\Reservation\CancelReservation;
use App\Src\Business\Actions\Reservation\PaginateBookReservations;
use App\Src\Business\Actions\Reservation\ReserveBook;
use App\Src\Presentation\Http\Controllers\Controller;
use App\Src\Presentation\Http\Requests\Reservation\IndexBookReservationsRequest;
use App\Src\Presentation\Http\Requests\Reservation\ReserveBookRequest;
use App\Src\Presentation\Http\Resources\Reservation\ReservationResource;
use App\Src\Presentation\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class ReservationController extends Controller
{
    public function indexForBook(
        IndexBookReservationsRequest $request,
        PaginateBookReservations $action,
        int $bookId
    ): JsonResponse {
        Gate::authorize('reservations.viewAny');

        $filters = $request->validated();

        $reservations = $action->handle(
            bookId: $bookId,
            perPage: Arr::get($filters, 'per_page'),
            page: Arr::get($filters, 'page')
        );

        return ApiResponse::paginated(
            data: ReservationResource::collection($reservations),
            message: 'Book reservations retrieved successfully'
        );
    }

    public function reserveBook(ReserveBookRequest $request, ReserveBook $action): JsonResponse
    {
        Gate::authorize('reservations.create');

        $data = $request->validated();

        $returnedData = $action->handle(
            bookId: Arr::get($data, 'book_id'),
            userId: Auth::id()
        );

        return ApiResponse::success(
            new ReservationResource($returnedData),
            message: 'Book reserved successfully',
            status: 201
        );
    }

    public function cancel(CancelReservation $action, int $reservationId): JsonResponse
    {
        Gate::authorize('reservations.cancel', [$reservationId]);

        $action->handle(reservationId: $reservationId);

        return ApiResponse::success(message: 'Reservation cancelled successfully');
    }
}
