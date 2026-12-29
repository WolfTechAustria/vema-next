<?php

namespace Database\Factories;

use App\Models\ClubEventCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClubEventCategory>
 */
class ClubEventCategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Kategorie '.fake()->unique()->lexify('??????');

        return [
            'name' => $name,
            'keywords' => [$name],
        ];
    }

    public function named(string $name): static
    {
        return $this->state(fn () => [
            'name' => $name,
            'keywords' => [$name],
        ]);
    }
}
