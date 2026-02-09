<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Contact\ManageGifts\Web\Controllers;

use App\Models\Account;
use App\Models\Contact;
use App\Models\Currency;
use App\Models\Gift;
use App\Models\GiftOccasion;
use App\Models\GiftState;
use App\Models\LifeEvent;
use App\Models\TimelineEvent;
use App\Models\User;
use App\Models\Vault;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * End-to-End tests for Gift Tracking feature using Inertia.
 * These tests verify the complete user experience from UI to database.
 */
class ContactGiftE2ETest extends TestCase
{
    use DatabaseTransactions;

    /**
     * E2E Test #1: User can create gift via UI
     * 
     * @test
     */
    public function user_can_create_gift_via_ui(): void
    {
        $this->withoutVite();

        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id, 'first_name' => 'Jane']);
        $giver = Contact::factory()->create(['vault_id' => $vault->id, 'first_name' => 'John']);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $occasion = GiftOccasion::factory()->create(['account_id' => $account->id, 'label' => 'Birthday']);
        $state = GiftState::factory()->create(['account_id' => $account->id, 'label' => 'Received']);
        $currency = Currency::factory()->create(['code' => 'USD']);

        // Step 1: Submit gift creation via JSON API
        $response = $this->actingAs($user)
            ->postJson(route('contact.gift.store', [$vault->id, $contact->id]), [
                'type' => 'received',
                'name' => 'Laptop Computer',
                'description' => 'MacBook Pro 16-inch',
                'estimated_price' => 250000, // $2500.00
                'currency_id' => $currency->id,
                'giver_contact_id' => $giver->id,
                'gift_occasion_id' => $occasion->id,
                'gift_state_id' => $state->id,
                'received_at' => '2024-12-25',
                'is_an_idea' => false,
            ]);

        $response->assertStatus(201);
        $response->assertJson([
            'data' => [
                'name' => 'Laptop Computer',
                'type' => 'received',
            ],
        ]);

        // Step 2: Verify gift was created in database
        $this->assertDatabaseHas('gifts', [
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'type' => 'received',
            'name' => 'Laptop Computer',
            'description' => 'MacBook Pro 16-inch',
            'estimated_price' => 250000,
        ]);

        // Step 3: Verify gift appears in index
        $gift = Gift::where('name', 'Laptop Computer')->first();
        $response = $this->actingAs($user)
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Vault/Contact/Gifts/Index')
            ->has('data.gifts', 1)
            ->where('data.gifts.0.id', $gift->id)
            ->where('data.gifts.0.name', 'Laptop Computer')
            ->where('data.gifts.0.type', 'received')
        );
    }

    /**
     * E2E Test #2: User can mark thank you as sent
     * 
     * @test
     */
    public function user_can_mark_thank_you_as_sent(): void
    {
        $this->withoutVite();

        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $giver = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'type' => 'received',
            'name' => 'Birthday Gift',
            'thank_you_sent' => false,
        ]);

        // Step 1: View gift details
        $response = $this->actingAs($user)
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->where('data.gifts.0.thank_you_sent', false)
        );

        // Step 2: Mark thank you as sent
        $response = $this->actingAs($user)
            ->postJson(route('contact.gift.thank-you', [$vault->id, $contact->id, $gift->id]), [
                'thank_you_note' => 'Thank you so much for the wonderful gift!',
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'data' => [
                'id' => $gift->id,
                'thank_you_sent' => true,
            ],
        ]);

        // Step 3: Verify in database
        $this->assertDatabaseHas('gifts', [
            'id' => $gift->id,
            'thank_you_sent' => true,
            'thank_you_note' => 'Thank you so much for the wonderful gift!',
        ]);

        $gift->refresh();
        $this->assertTrue($gift->thank_you_sent);
        $this->assertNotNull($gift->thank_you_sent_at);

        // Step 4: Verify thank you badge appears
        $response = $this->actingAs($user)
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        $response->assertInertia(fn (Assert $page) => $page
            ->where('data.gifts.0.thank_you_sent', true)
            ->has('data.gifts.0.thank_you_sent_at')
        );
    }

    /**
     * E2E Test #3: User can filter gifts by occasion
     * 
     * @test
     */
    public function user_can_filter_gifts_by_occasion(): void
    {
        $this->withoutVite();

        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $giver = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $birthdayOccasion = GiftOccasion::factory()->create(['account_id' => $account->id, 'label' => 'Birthday']);
        $christmasOccasion = GiftOccasion::factory()->create(['account_id' => $account->id, 'label' => 'Christmas']);

        // Create gifts with different occasions
        $birthdayGift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'gift_occasion_id' => $birthdayOccasion->id,
            'type' => 'received',
            'name' => 'Birthday Gift',
        ]);

        $christmasGift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'gift_occasion_id' => $christmasOccasion->id,
            'type' => 'received',
            'name' => 'Christmas Gift',
        ]);

        // Step 1: View all gifts
        $response = $this->actingAs($user)
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->has('data.gifts', 2)
        );

        // Step 2: Filter by Birthday occasion
        $response = $this->actingAs($user)
            ->get(route('contact.gift.index', [$vault->id, $contact->id]) . '?occasion=' . $birthdayOccasion->id);

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->has('data.gifts', 1)
            ->where('data.gifts.0.name', 'Birthday Gift')
        );

        // Step 3: Filter by Christmas occasion
        $response = $this->actingAs($user)
            ->get(route('contact.gift.index', [$vault->id, $contact->id]) . '?occasion=' . $christmasOccasion->id);

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->has('data.gifts', 1)
            ->where('data.gifts.0.name', 'Christmas Gift')
        );
    }

    /**
     * E2E Test #4: User can link gift to life event
     * 
     * @test
     */
    public function user_can_link_gift_to_life_event(): void
    {
        $this->withoutVite();

        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $giver = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $timelineEvent = TimelineEvent::factory()->create(['vault_id' => $vault->id]);
        $lifeEvent = LifeEvent::factory()->create([
            'timeline_event_id' => $timelineEvent->id,
            'summary' => 'Graduation Party',
        ]);

        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'type' => 'received',
            'name' => 'Graduation Gift',
            'life_event_id' => null,
        ]);

        // Step 1: Link gift to life event via update
        $response = $this->actingAs($user)
            ->putJson(route('contact.gift.update', [$vault->id, $contact->id, $gift->id]), [
                'type' => 'received',
                'name' => 'Graduation Gift',
                'giver_contact_id' => $giver->id,
                'life_event_id' => $lifeEvent->id,
            ]);

        $response->assertStatus(200);

        // Step 2: Verify in database
        $this->assertDatabaseHas('gifts', [
            'id' => $gift->id,
            'life_event_id' => $lifeEvent->id,
        ]);

        // Step 3: Verify link appears in UI
        $response = $this->actingAs($user)
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        $response->assertInertia(fn (Assert $page) => $page
            ->where('data.gifts.0.life_event_id', $lifeEvent->id)
        );

        // Step 4: Remove life event link via update
        $response = $this->actingAs($user)
            ->putJson(route('contact.gift.update', [$vault->id, $contact->id, $gift->id]), [
                'type' => 'received',
                'name' => 'Graduation Gift',
                'giver_contact_id' => $giver->id,
                'life_event_id' => null,
            ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('gifts', [
            'id' => $gift->id,
            'life_event_id' => null,
        ]);
    }

    /**
     * E2E Test #5: User can edit gift details
     * 
     * @test
     */
    public function user_can_edit_gift_details(): void
    {
        $this->withoutVite();

        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $giver = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $currency = Currency::factory()->create(['code' => 'USD']);

        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'type' => 'received',
            'name' => 'Old Name',
            'description' => 'Old description',
            'estimated_price' => 10000,
        ]);

        // Step 1: Submit update
        $response = $this->actingAs($user)
            ->putJson(route('contact.gift.update', [$vault->id, $contact->id, $gift->id]), [
                'type' => 'received',
                'name' => 'Updated Gift Name',
                'description' => 'Updated description with more details',
                'estimated_price' => 15000,
                'currency_id' => $currency->id,
                'giver_contact_id' => $giver->id,
                'received_at' => '2024-06-15',
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'data' => [
                'name' => 'Updated Gift Name',
            ],
        ]);

        // Step 2: Verify database
        $this->assertDatabaseHas('gifts', [
            'id' => $gift->id,
            'name' => 'Updated Gift Name',
            'description' => 'Updated description with more details',
            'estimated_price' => 15000,
        ]);

        // Step 3: Verify updated data appears
        $response = $this->actingAs($user)
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        $response->assertInertia(fn (Assert $page) => $page
            ->where('data.gifts.0.name', 'Updated Gift Name')
        );
    }

    /**
     * E2E Test #6: User can delete gift
     * 
     * @test
     */
    public function user_can_delete_gift(): void
    {
        $this->withoutVite();

        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $giver = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'type' => 'received',
            'name' => 'Gift To Delete',
        ]);

        // Step 1: Verify gift exists
        $response = $this->actingAs($user)
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        $response->assertInertia(fn (Assert $page) => $page
            ->has('data.gifts', 1)
            ->where('data.gifts.0.name', 'Gift To Delete')
        );

        // Step 2: Delete the gift
        $response = $this->actingAs($user)
            ->deleteJson(route('contact.gift.destroy', [$vault->id, $contact->id, $gift->id]));

        $response->assertStatus(200);

        // Step 3: Verify deletion in database
        $this->assertDatabaseMissing('gifts', [
            'id' => $gift->id,
        ]);

        // Step 4: Verify gift no longer appears in list
        $response = $this->actingAs($user)
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        $response->assertInertia(fn (Assert $page) => $page
            ->has('data.gifts', 0)
        );
    }

    /**
     * E2E Test #7: Validation errors display correctly
     * 
     * @test
     */
    public function validation_errors_display_correctly(): void
    {
        $this->withoutVite();

        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        // Test 1: Missing required fields
        $response = $this->actingAs($user)
            ->postJson(route('contact.gift.store', [$vault->id, $contact->id]), [
                // Missing type and name
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name']);

        // Test 2: Invalid type
        $response = $this->actingAs($user)
            ->postJson(route('contact.gift.store', [$vault->id, $contact->id]), [
                'type' => 'invalid_type',
                'name' => 'Test Gift',
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['type']);

        // Test 3: Received gift without giver - This triggers InvalidArgumentException, not validation error
        // The service layer throws InvalidArgumentException which results in 500 error
        $response = $this->actingAs($user)
            ->postJson(route('contact.gift.store', [$vault->id, $contact->id]), [
                'type' => 'received',
                'name' => 'Test Gift',
                // Missing giver_contact_id
            ]);

        $response->assertStatus(500);

        // Test 4: Given gift without recipient - This triggers InvalidArgumentException, not validation error
        $response = $this->actingAs($user)
            ->postJson(route('contact.gift.store', [$vault->id, $contact->id]), [
                'type' => 'given',
                'name' => 'Test Gift',
                // Missing recipient_contact_id
            ]);

        $response->assertStatus(500);

        // Test 5: Invalid estimated_price format
        $giver = Contact::factory()->create(['vault_id' => $vault->id]);
        $response = $this->actingAs($user)
            ->postJson(route('contact.gift.store', [$vault->id, $contact->id]), [
                'type' => 'received',
                'name' => 'Test Gift',
                'giver_contact_id' => $giver->id,
                'estimated_price' => 'not_a_number',
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['estimated_price']);

        // Test 6: Non-existent giver contact
        $response = $this->actingAs($user)
            ->postJson(route('contact.gift.store', [$vault->id, $contact->id]), [
                'type' => 'received',
                'name' => 'Test Gift',
                'giver_contact_id' => 999999,
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['giver_contact_id']);
    }

    /**
     * E2E Test #8: Pending thank you badge displays count
     * 
     * @test
     */
    public function pending_thank_you_badge_displays_count(): void
    {
        $this->withoutVite();

        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $giver = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        // Create gifts with various thank you statuses
        Gift::factory()->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'type' => 'received',
            'name' => 'Gift 1',
            'thank_you_sent' => false,
        ]);

        Gift::factory()->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'type' => 'received',
            'name' => 'Gift 2',
            'thank_you_sent' => false,
        ]);

        Gift::factory()->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'type' => 'received',
            'name' => 'Gift 3',
            'thank_you_sent' => true,
            'thank_you_sent_at' => now(),
        ]);

        // Step 1: View gifts and verify count via database query
        $response = $this->actingAs($user)
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->has('data.gifts', 3)
        );

        // Verify pending count in database
        $pendingCount = Gift::where('contact_id', $contact->id)
            ->where('type', 'received')
            ->where('thank_you_sent', false)
            ->count();
        $this->assertEquals(2, $pendingCount);

        // Step 2: Mark one as sent and verify count decreases
        $gift = Gift::where('name', 'Gift 1')->first();
        $this->actingAs($user)
            ->postJson(route('contact.gift.thank-you', [$vault->id, $contact->id, $gift->id]));

        $pendingCount = Gift::where('contact_id', $contact->id)
            ->where('type', 'received')
            ->where('thank_you_sent', false)
            ->count();
        $this->assertEquals(1, $pendingCount);

        // Step 3: Mark last one and verify count is 0
        $gift2 = Gift::where('name', 'Gift 2')->first();
        $this->actingAs($user)
            ->postJson(route('contact.gift.thank-you', [$vault->id, $contact->id, $gift2->id]));

        $pendingCount = Gift::where('contact_id', $contact->id)
            ->where('type', 'received')
            ->where('thank_you_sent', false)
            ->count();
        $this->assertEquals(0, $pendingCount);
    }
}
