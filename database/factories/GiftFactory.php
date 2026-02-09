<?php

namespace Database\Factories;

use App\Models\Contact;
use App\Models\Currency;
use App\Models\Gift;
use App\Models\GiftOccasion;
use App\Models\GiftState;
use App\Models\LifeEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Gift>
 */
class GiftFactory extends Factory
{
    protected $model = Gift::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        $type = $this->faker->randomElement([Gift::TYPE_RECEIVED, Gift::TYPE_GIVEN]);

        return [
            'contact_id' => Contact::factory(),
            'giver_contact_id' => $type === Gift::TYPE_RECEIVED ? Contact::factory() : null,
            'recipient_contact_id' => $type === Gift::TYPE_GIVEN ? Contact::factory() : null,
            'life_event_id' => null,
            'gift_occasion_id' => null,
            'gift_state_id' => null,
            'currency_id' => Currency::factory(),
            'type' => $type,
            'name' => $this->faker->words(3, true),
            'description' => $this->faker->sentence,
            'estimated_price' => $this->faker->numberBetween(1000, 50000), // $10 - $500 in cents
            'url' => $this->faker->optional()->url,
            'photo_url' => $this->faker->optional()->imageUrl(),
            'is_an_idea' => false,
            'thank_you_sent' => $type === Gift::TYPE_RECEIVED ? $this->faker->boolean : false,
            'thank_you_sent_at' => null,
            'thank_you_note' => null,
            'received_at' => $type === Gift::TYPE_RECEIVED ? $this->faker->dateTimeBetween('-1 year', 'now') : null,
            'given_at' => $type === Gift::TYPE_GIVEN ? $this->faker->dateTimeBetween('-1 year', 'now') : null,
            'bought_at' => $this->faker->optional()->dateTimeBetween('-2 months', 'now'),
        ];
    }

    /**
     * Indicate that the gift is received.
     */
    public function received()
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => Gift::TYPE_RECEIVED,
                'giver_contact_id' => Contact::factory(),
                'recipient_contact_id' => $attributes['contact_id'],
                'received_at' => $this->faker->dateTimeBetween('-1 year', 'now'),
                'given_at' => null,
            ];
        });
    }

    /**
     * Indicate that the gift is given.
     */
    public function given()
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => Gift::TYPE_GIVEN,
                'giver_contact_id' => $attributes['contact_id'],
                'recipient_contact_id' => Contact::factory(),
                'received_at' => null,
                'given_at' => $this->faker->dateTimeBetween('-1 year', 'now'),
            ];
        });
    }

    /**
     * Indicate that the gift has a thank you sent.
     */
    public function withThankYou()
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => Gift::TYPE_RECEIVED,
                'thank_you_sent' => true,
                'thank_you_sent_at' => $this->faker->dateTimeBetween('-6 months', 'now'),
                'thank_you_note' => $this->faker->sentence,
            ];
        });
    }

    /**
     * Indicate that the gift is linked to a life event.
     */
    public function forLifeEvent()
    {
        return $this->state(function (array $attributes) {
            return [
                'life_event_id' => LifeEvent::factory(),
            ];
        });
    }

    /**
     * Indicate that the gift is an idea (not yet purchased).
     */
    public function asIdea()
    {
        return $this->state(function (array $attributes) {
            return [
                'is_an_idea' => true,
                'gift_state_id' => null,
                'received_at' => null,
                'given_at' => null,
                'bought_at' => null,
            ];
        });
    }

    /**
     * Indicate that the gift has an occasion.
     */
    public function withOccasion()
    {
        return $this->state(function (array $attributes) {
            return [
                'gift_occasion_id' => GiftOccasion::factory(),
            ];
        });
    }

    /**
     * Indicate that the gift has a state.
     */
    public function withState()
    {
        return $this->state(function (array $attributes) {
            return [
                'gift_state_id' => GiftState::factory(),
            ];
        });
    }
}
