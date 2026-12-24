<?php

namespace Database\Factories;

use App\Src\DataAccess\Enums\Reservation\ReservationStatus;
use App\Src\DataAccess\Models\Book;
use App\Src\DataAccess\Models\Reservation;
use App\Src\DataAccess\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Reservation>
 */
class ReservationFactory extends Factory
{
    protected $model = Reservation::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'book_id' => Book::factory(),
            'status' => ReservationStatus::Waiting->value,
            'expires_at' => null,
            'notified_at' => null,
        ];
    }

    public function notified(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ReservationStatus::Notified->value,
            'expires_at' => now()->addHours(config('library.reservation_hold_hours')),
            'notified_at' => now(),
        ]);
    }
}
