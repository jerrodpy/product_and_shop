<?php

namespace Database\Factories;

use App\DTO\OpeningHours;
use App\Enums\DayOfWeekEnum;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Shop>
 */
class ShopFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string,mixed>
     */
    public function definition(): array
    {
        return [
            'name' => \fake()->unique()->company(),
            'email' => \fake()->safeEmail(),
            'active_flag' => \fake()->boolean,
            'opening_hours' => $this->generateOpeningHours(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function generateOpeningHours(): array
    {
        $days = DayOfWeekEnum::cases();
        $openingHours = [];

        $selectedDays = $this->faker->randomElements($days, $this->faker->numberBetween(2, 5));

        foreach ($selectedDays as $day) {
            $openingHours[] = [
                OpeningHours::day => $day,
                OpeningHours::from => $this->faker->randomElement(['08:00', '09:00', '10:00']),
                OpeningHours::to => $this->faker->randomElement(['17:00', '18:00', '19:00', '20:00']),
            ];
        }

        return $openingHours;
    }
}
