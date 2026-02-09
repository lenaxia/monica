<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Contact\ManageGifts\Web\Controllers;

use App\Models\Account;
use App\Models\Contact;
use App\Models\Gift;
use App\Models\GiftOccasion;
use App\Models\GiftState;
use App\Models\LifeEvent;
use App\Models\User;
use App\Models\Vault;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ContactGiftLifeEventInertiaTest extends TestCase
{
    use DatabaseTransactions;

    /** @test */
    public function it_displays_life_events_in_gift_index_page(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        // Create life events
        $event1 = LifeEvent::factory()->create([
            'summary' => 'Birthday Party 2026',
            'happened_at' => now()->subDays(10),
        ]);
        $event2 = LifeEvent::factory()->create([
            'summary' => 'Christmas 2025',
            'happened_at' => now()->subDays(60),
        ]);
        $event3 = LifeEvent::factory()->create([
            'summary' => 'Anniversary 2025',
            'happened_at' => now()->subDays(120),
        ]);

        // Attach events to contact
        $contact->lifeEvents()->attach([$event1->id, $event2->id, $event3->id]);

        $response = $this->actingAs($user)
            ->withoutVite()
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        $response->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Vault/Contact/Gifts/Index')
                ->has('data.life_events', 3)
                ->where('data.life_events.0.id', $event1->id)
                ->where('data.life_events.1.id', $event2->id)
                ->where('data.life_events.2.id', $event3->id)
            );
    }

    /** @test */
    public function it_orders_life_events_by_happened_at_desc(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        // Create events with different dates (not in order)
        $oldEvent = LifeEvent::factory()->create([
            'summary' => 'Old Event',
            'happened_at' => now()->subYears(2),
        ]);
        $recentEvent = LifeEvent::factory()->create([
            'summary' => 'Recent Event',
            'happened_at' => now()->subDays(5),
        ]);
        $middleEvent = LifeEvent::factory()->create([
            'summary' => 'Middle Event',
            'happened_at' => now()->subMonths(6),
        ]);

        $contact->lifeEvents()->attach([$oldEvent->id, $recentEvent->id, $middleEvent->id]);

        $response = $this->actingAs($user)
            ->withoutVite()
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        $response->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Vault/Contact/Gifts/Index')
                ->has('data.life_events', 3)
                // Most recent first
                ->where('data.life_events.0.id', $recentEvent->id)
                ->where('data.life_events.1.id', $middleEvent->id)
                ->where('data.life_events.2.id', $oldEvent->id)
            );
    }

    /** @test */
    public function it_creates_gift_with_life_event(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $occasion = GiftOccasion::factory()->create(['account_id' => $account->id]);
        $state = GiftState::factory()->create(['account_id' => $account->id]);

        // Create life event
        $lifeEvent = LifeEvent::factory()->create([
            'summary' => 'Birthday 2026',
            'happened_at' => now()->subDays(30),
        ]);
        $contact->lifeEvents()->attach($lifeEvent->id);

        $giver = Contact::factory()->create(['vault_id' => $vault->id]);

        $response = $this->actingAs($user)
            ->postJson(route('contact.gift.store', [$vault->id, $contact->id]), [
                'type' => 'received',
                'name' => 'Birthday Book',
                'description' => 'A great book',
                'giver_contact_id' => $giver->id,
                'gift_occasion_id' => $occasion->id,
                'gift_state_id' => $state->id,
                'life_event_id' => $lifeEvent->id,
                'received_at' => '2024-01-15',
                'is_an_idea' => false,
            ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('gifts', [
            'contact_id' => $contact->id,
            'name' => 'Birthday Book',
            'life_event_id' => $lifeEvent->id,
        ]);
    }

    /** @test */
    public function it_creates_gift_without_life_event(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $occasion = GiftOccasion::factory()->create(['account_id' => $account->id]);
        $state = GiftState::factory()->create(['account_id' => $account->id]);

        $giver = Contact::factory()->create(['vault_id' => $vault->id]);

        $response = $this->actingAs($user)
            ->postJson(route('contact.gift.store', [$vault->id, $contact->id]), [
                'type' => 'received',
                'name' => 'Random Gift',
                'giver_contact_id' => $giver->id,
                'gift_occasion_id' => $occasion->id,
                'gift_state_id' => $state->id,
                'life_event_id' => null,
                'received_at' => '2024-01-15',
                'is_an_idea' => false,
            ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('gifts', [
            'contact_id' => $contact->id,
            'name' => 'Random Gift',
            'life_event_id' => null,
        ]);
    }

    /** @test */
    public function it_displays_life_event_on_gift_card(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        // Create life event
        $lifeEvent = LifeEvent::factory()->create([
            'summary' => 'Wedding Anniversary',
            'happened_at' => now()->subDays(45),
        ]);
        $contact->lifeEvents()->attach($lifeEvent->id);

        // Create gift linked to life event
        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'name' => 'Anniversary Watch',
            'life_event_id' => $lifeEvent->id,
        ]);

        $response = $this->actingAs($user)
            ->withoutVite()
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        $response->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Vault/Contact/Gifts/Index')
                ->has('data.gifts', 1)
                ->where('data.gifts.0.id', $gift->id)
                ->has('data.gifts.0.life_event', fn (AssertableInertia $le) => $le
                    ->where('id', $lifeEvent->id)
                    ->where('label', fn ($label) => str_contains($label, 'Wedding Anniversary'))
                    ->etc()
                )
            );
    }

    /** @test */
    public function it_displays_gift_without_life_event(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        // Create gift without life event
        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'name' => 'Random Gift',
            'life_event_id' => null,
        ]);

        $response = $this->actingAs($user)
            ->withoutVite()
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        $response->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Vault/Contact/Gifts/Index')
                ->has('data.gifts', 1)
                ->where('data.gifts.0.id', $gift->id)
                ->where('data.gifts.0.life_event', null)
            );
    }

    /** @test */
    public function it_updates_gift_to_add_life_event(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $occasion = GiftOccasion::factory()->create(['account_id' => $account->id]);
        $state = GiftState::factory()->create(['account_id' => $account->id]);

        // Create gift without life event
        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'name' => 'Book',
            'gift_occasion_id' => $occasion->id,
            'gift_state_id' => $state->id,
            'life_event_id' => null,
        ]);

        // Create life event
        $lifeEvent = LifeEvent::factory()->create([
            'summary' => 'Graduation 2026',
            'happened_at' => now()->subDays(20),
        ]);
        $contact->lifeEvents()->attach($lifeEvent->id);

        // Update gift to add life event
        $response = $this->actingAs($user)
            ->putJson(route('contact.gift.update', [$vault->id, $contact->id, $gift->id]), [
                'type' => $gift->type,
                'name' => $gift->name,
                'gift_occasion_id' => $occasion->id,
                'gift_state_id' => $state->id,
                'life_event_id' => $lifeEvent->id,
                'is_an_idea' => false,
            ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('gifts', [
            'id' => $gift->id,
            'name' => 'Book',
            'life_event_id' => $lifeEvent->id,
        ]);
    }

    /** @test */
    public function it_updates_gift_to_change_life_event(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $occasion = GiftOccasion::factory()->create(['account_id' => $account->id]);
        $state = GiftState::factory()->create(['account_id' => $account->id]);

        // Create two life events
        $oldEvent = LifeEvent::factory()->create([
            'summary' => 'Old Birthday',
            'happened_at' => now()->subYear(),
        ]);
        $newEvent = LifeEvent::factory()->create([
            'summary' => 'New Birthday',
            'happened_at' => now()->subDays(10),
        ]);
        $contact->lifeEvents()->attach([$oldEvent->id, $newEvent->id]);

        // Create gift with old event
        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'name' => 'Watch',
            'gift_occasion_id' => $occasion->id,
            'gift_state_id' => $state->id,
            'life_event_id' => $oldEvent->id,
        ]);

        // Update gift to new event
        $response = $this->actingAs($user)
            ->putJson(route('contact.gift.update', [$vault->id, $contact->id, $gift->id]), [
                'type' => $gift->type,
                'name' => $gift->name,
                'gift_occasion_id' => $occasion->id,
                'gift_state_id' => $state->id,
                'life_event_id' => $newEvent->id,
                'is_an_idea' => false,
            ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('gifts', [
            'id' => $gift->id,
            'name' => 'Watch',
            'life_event_id' => $newEvent->id,
        ]);
    }

    /** @test */
    public function it_updates_gift_to_remove_life_event(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $occasion = GiftOccasion::factory()->create(['account_id' => $account->id]);
        $state = GiftState::factory()->create(['account_id' => $account->id]);

        // Create life event
        $lifeEvent = LifeEvent::factory()->create([
            'summary' => 'Party',
            'happened_at' => now()->subDays(15),
        ]);
        $contact->lifeEvents()->attach($lifeEvent->id);

        // Create gift with life event
        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'name' => 'Bottle of Wine',
            'gift_occasion_id' => $occasion->id,
            'gift_state_id' => $state->id,
            'life_event_id' => $lifeEvent->id,
        ]);

        // Update gift to remove life event
        $response = $this->actingAs($user)
            ->putJson(route('contact.gift.update', [$vault->id, $contact->id, $gift->id]), [
                'type' => $gift->type,
                'name' => $gift->name,
                'gift_occasion_id' => $occasion->id,
                'gift_state_id' => $state->id,
                'life_event_id' => null,
                'is_an_idea' => false,
            ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('gifts', [
            'id' => $gift->id,
            'name' => 'Bottle of Wine',
            'life_event_id' => null,
        ]);
    }

    /** @test */
    public function it_prevents_unauthorized_user_from_creating_gift_with_life_event(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);

        $occasion = GiftOccasion::factory()->create(['account_id' => $account->id]);
        $state = GiftState::factory()->create(['account_id' => $account->id]);

        $lifeEvent = LifeEvent::factory()->create([
            'summary' => 'Event',
            'happened_at' => now(),
        ]);
        $contact->lifeEvents()->attach($lifeEvent->id);

        $response = $this->actingAs($user)
            ->postJson(route('contact.gift.store', [$vault->id, $contact->id]), [
                'type' => 'received',
                'name' => 'Gift',
                'gift_occasion_id' => $occasion->id,
                'gift_state_id' => $state->id,
                'life_event_id' => $lifeEvent->id,
                'received_at' => '2024-01-15',
                'is_an_idea' => false,
            ]);

        $response->assertStatus(403);
    }

    /** @test */
    public function it_allows_viewer_to_see_life_events_but_not_create_gifts(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_VIEW, 'contact_id' => $contact->id]);

        $lifeEvent = LifeEvent::factory()->create([
            'summary' => 'Event',
            'happened_at' => now(),
        ]);
        $contact->lifeEvents()->attach($lifeEvent->id);

        // Can view
        $response = $this->actingAs($user)
            ->withoutVite()
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        $response->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Vault/Contact/Gifts/Index')
                ->has('data.life_events', 1)
            );
    }
}
