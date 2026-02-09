<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\GiftState;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\GiftState>
 */
class GiftStateFactory extends Factory
{
    protected $model = GiftState::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        $states = ['idea', 'purchased', 'wrapped', 'given', 'received'];
        $state = $this->faker->randomElement($states);
        
        return [
            'account_id' => Account::factory(),
            'label' => null,
            'label_translation_key' => 'gift.state.'.$state,
            'position' => $this->faker->numberBetween(1, 100),
        ];
    }

    /**
     * Indicate that the state has a custom label.
     */
    public function withCustomLabel(string $label)
    {
        return $this->state(function (array $attributes) use ($label) {
            return [
                'label' => $label,
            ];
        });
    }
}
