<?php

namespace Database\Factories;

use App\Models\HuntingBooking;
use App\Models\Guide;
use Illuminate\Database\Eloquent\Factories\Factory;

class HuntingBookingFactory extends Factory
{
    protected $model = HuntingBooking::class;

    public function definition(): array
    {
        return [
            'tour_name' => $this->faker->sentence(3),
            'hunter_name' => $this->faker->firstName() . ' ' . $this->faker->lastName(),
            'guide_id' => Guide::factory(),
            'date' => $this->faker->dateTimeBetween('+1 days', '+30 days'),
            'participants_count' => $this->faker->numberBetween(1, 10),
        ];
    }
}
