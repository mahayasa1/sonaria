<?php

namespace Database\Factories;

use App\Models\Community;
use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    protected $model = Event::class;

    public function definition(): array
    {
        $start = now()->addDays(fake()->numberBetween(1, 30))->startOfHour();

        return [
            'community_id' => Community::factory(),
            'created_by' => User::factory(),
            'title' => fake()->sentence(3),
            'description' => fake()->paragraph(),
            'location' => fake()->city(),
            'start_at' => $start,
            'end_at' => $start->copy()->addHours(2),
            'max_participants' => null,
        ];
    }

    public function finished(): static
    {
        return $this->state(fn () => [
            'start_at' => now()->subDays(2),
            'end_at' => now()->subDays(2)->addHours(2),
        ]);
    }

    /** Sedang berlangsung: sudah mulai 1 jam lalu, berakhir 6 hari lagi (dalam jendela 7 hari). */
    public function ongoing(): static
    {
        return $this->state(fn () => [
            'start_at' => now()->subHour(),
            'end_at' => now()->addDays(6),
        ]);
    }

    public function withCapacity(int $capacity): static
    {
        return $this->state(fn () => ['max_participants' => $capacity]);
    }
}
