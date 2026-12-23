<?php

namespace App\Src\Business\Policies\Reservation;

use App\Src\DataAccess\Enums\User\UserRole;
use App\Src\DataAccess\Models\Reservation;
use App\Src\DataAccess\Models\User;
use Illuminate\Auth\Access\Response;

class ReservationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::Member
            || $user->role === UserRole::Librarian;
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::Member
            || $user->role === UserRole::Librarian;
    }

    public function cancel(User $user, int $reservationId): Response
    {
        $reservation = Reservation::query()->find($reservationId);

        if (! $reservation) {
            return Response::denyAsNotFound();
        }

        if ($user->role === UserRole::Librarian) {
            return Response::allow();
        }

        if ($user->role === UserRole::Member && $reservation->user_id === $user->getKey()) {
            return Response::allow();
        }

        return Response::denyAsNotFound();
    }
}
