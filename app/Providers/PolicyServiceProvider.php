<?php

namespace App\Providers;

use App\Src\Business\Policies\Book\BookPolicy;
use App\Src\Business\Policies\Copy\CopyPolicy;
use App\Src\Business\Policies\Fine\FinePolicy;
use App\Src\Business\Policies\Loan\LoanPolicy;
use App\Src\Business\Policies\Reservation\ReservationPolicy;
use App\Src\DataAccess\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class PolicyServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        Gate::guessPolicyNamesUsing(
            fn (string $model) => 'App\\Src\\Business\\Policies\\'.class_basename($model).'\\'.class_basename($model).'Policy'
        );

        Gate::define('books.create', fn (User $user): bool => app(BookPolicy::class)->create($user));
        Gate::define('copies.create', fn (User $user): bool => app(CopyPolicy::class)->create($user));
        Gate::define('loans.viewAny', fn (User $user): bool => app(LoanPolicy::class)->viewAny($user));
        Gate::define('loans.viewAll', fn (User $user): bool => app(LoanPolicy::class)->viewAll($user));
        Gate::define('loans.create', fn (User $user): bool => app(LoanPolicy::class)->create($user));
        Gate::define('loans.return', fn (User $user): bool => app(LoanPolicy::class)->returnCopy($user));
        Gate::define('loans.renew', fn (User $user, int $loanId) => app(LoanPolicy::class)->renew($user, $loanId));
        Gate::define('fines.viewAny', fn (User $user): bool => app(FinePolicy::class)->viewAny($user));
        Gate::define('fines.viewAll', fn (User $user): bool => app(FinePolicy::class)->viewAll($user));
        Gate::define('fines.pay', fn (User $user): bool => app(FinePolicy::class)->pay($user));
        Gate::define('reservations.viewAny', fn (User $user): bool => app(ReservationPolicy::class)->viewAny($user));
        Gate::define('reservations.create', fn (User $user): bool => app(ReservationPolicy::class)->create($user));
        Gate::define(
            'reservations.cancel',
            fn (User $user, int $reservationId) => app(ReservationPolicy::class)->cancel($user, $reservationId)
        );
    }
}
