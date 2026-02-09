<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\GiftOccasion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\GiftOccasion>
 */
class GiftOccasionFactory extends Factory
{
    protected $model = GiftOccasion::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        $occasions = ['birthday', 'christmas', 'wedding', 'anniversary', 'graduation'];
        $occasion = $this->faker->randomElement($occasions);

        return [
            'account_id' => Account::factory(),
            'label' => null,
            'label_translation_key' => 'gift.occasion.'.$occasion,
            'position' => $this->faker->numberBetween(1, 100),
        ];
    }

    /**
     * Indicate that the occasion should have a custom label.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function withCustomLabel()
    {
        return $this->state(function (array $attributes) {
            return [
                'label' => $this->faker->words(3, true),
                'label_translation_key' => null,
            ];
        });
    }
}
