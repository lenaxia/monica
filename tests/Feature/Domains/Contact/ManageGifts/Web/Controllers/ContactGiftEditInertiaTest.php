<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Contact\ManageGifts\Web\Controllers;

use App\Models\Account;
use App\Models\Contact;
use App\Models\Currency;
use App\Models\Gift;
use App\Models\GiftOccasion;
use App\Models\GiftState;
use App\Models\User;
use App\Models\Vault;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * E2E/Integration tests for Gift Edit flow.
 * Tests the complete flow: Index page → Edit form data → Update API → Updated DTO.
 */
class ContactGiftEditInertiaTest extends TestCase
{
    use DatabaseTransactions;

    /** @test */
    public function it_provides_complete_gift_data_for_editing(): void
    {
        $this->withoutVite();
        
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $giver = Contact::factory()->create(['vault_id' => $vault->id]);
        $currency = Currency::factory()->create();
        $occasion = GiftOccasion::factory()->create(['account_id' => $account->id]);
        $state = GiftState::factory()->create(['account_id' => $account->id]);

        // Create a gift with all fields populated
        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'type' => 'received',
            'name' => 'Programming Book',
            'description' => 'Advanced Laravel techniques',
            'estimated_price' => 4500,
            'currency_id' => $currency->id,
            'gift_occasion_id' => $occasion->id,
            'gift_state_id' => $state->id,
            'received_at' => '2024-02-15',
            'url' => 'https://example.com/book',
            'is_an_idea' => false,
        ]);

        $response = $this->actingAs($user)
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Vault/Contact/Gifts/Index')
            ->has('data.gifts.0')
            
            // Verify basic fields
            ->where('data.gifts.0.id', $gift->id)
            ->where('data.gifts.0.name', 'Programming Book')
            ->where('data.gifts.0.description', 'Advanced Laravel techniques')
            ->where('data.gifts.0.type', 'received')
            ->where('data.gifts.0.url', 'https://example.com/book')
            ->where('data.gifts.0.is_an_idea', false)
            
            // Verify amount field (not estimated_price)
            ->where('data.gifts.0.amount', 4500)
            ->has('data.gifts.0.amount_formatted')
            
            // CRITICAL: Verify raw date fields exist for form pre-fill
            ->has('data.gifts.0.received_at_raw')
            ->has('data.gifts.0.given_at_raw')
            ->has('data.gifts.0.bought_at_raw')
            
            // Verify formatted dates for display
            ->has('data.gifts.0.received_at')
            
            // Verify related objects have 'id' field for form pre-fill
            ->has('data.gifts.0.currency')
            ->has('data.gifts.0.currency.id')
            ->where('data.gifts.0.currency.id', $currency->id)
            
            ->has('data.gifts.0.giver')
            ->has('data.gifts.0.giver.id')
            ->where('data.gifts.0.giver.id', $giver->id)
            
            ->has('data.gifts.0.occasion')
            ->has('data.gifts.0.occasion.id')
            ->where('data.gifts.0.occasion.id', $occasion->id)
            
            ->has('data.gifts.0.state')
            ->has('data.gifts.0.state.id')
            ->where('data.gifts.0.state.id', $state->id)
            
            // Verify edit URL exists
            ->has('data.gifts.0.actions')
            ->has('data.gifts.0.actions.update')
        );
    }

    /** @test */
    public function it_provides_raw_dates_in_iso_format_for_date_pickers(): void
    {
        $this->withoutVite();
        
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'received',
            'name' => 'Test Gift',
            'received_at' => '2024-03-20',
            'bought_at' => '2024-03-15',
            'given_at' => null,
        ]);

        $response = $this->actingAs($user)
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Vault/Contact/Gifts/Index')
            ->where('data.gifts.0.received_at_raw', '2024-03-20')
            ->where('data.gifts.0.bought_at_raw', '2024-03-15')
            ->where('data.gifts.0.given_at_raw', null)
        );
    }

    /** @test */
    public function it_handles_null_optional_fields_for_editing(): void
    {
        $this->withoutVite();
        
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        // Create gift with minimal fields (all optional fields null)
        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'received',
            'name' => 'Minimal Gift',
            'description' => null,
            'estimated_price' => null,
            'currency_id' => null,
            'gift_occasion_id' => null,
            'gift_state_id' => null,
            'received_at' => null,
            'given_at' => null,
            'bought_at' => null,
            'url' => null,
        ]);

        $response = $this->actingAs($user)
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Vault/Contact/Gifts/Index')
            ->where('data.gifts.0.id', $gift->id)
            ->where('data.gifts.0.name', 'Minimal Gift')
            ->where('data.gifts.0.description', null)
            ->where('data.gifts.0.amount', null)
            ->where('data.gifts.0.amount_formatted', null)
            ->where('data.gifts.0.currency', null)
            ->where('data.gifts.0.occasion', null)
            ->where('data.gifts.0.state', null)
            ->where('data.gifts.0.received_at_raw', null)
            ->where('data.gifts.0.given_at_raw', null)
            ->where('data.gifts.0.bought_at_raw', null)
            ->where('data.gifts.0.url', null)
        );
    }

    /** @test */
    public function it_returns_full_dto_after_update_for_ui_refresh(): void
    {
        $this->withoutVite();
        
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $giver = Contact::factory()->create(['vault_id' => $vault->id]);
        $currency = Currency::factory()->create();
        $occasion = GiftOccasion::factory()->create(['account_id' => $account->id]);
        $state = GiftState::factory()->create(['account_id' => $account->id]);

        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'type' => 'received',
            'name' => 'Original Name',
            'estimated_price' => 3000,
            'currency_id' => $currency->id,
            'gift_occasion_id' => $occasion->id,
            'gift_state_id' => $state->id,
            'received_at' => '2024-01-10',
        ]);

        // Update gift
        $response = $this->actingAs($user)
            ->putJson(route('contact.gift.update', [$vault->id, $contact->id, $gift->id]), [
                'name' => 'Updated Name',
                'description' => 'New description',
                'estimated_price' => 3500,
                'currency_id' => $currency->id,
                'giver_contact_id' => $giver->id,
                'gift_occasion_id' => $occasion->id,
                'gift_state_id' => $state->id,
                'received_at' => '2024-01-15',
            ]);

        $response->assertStatus(200);
        
        // Verify complete DTO structure is returned
        $response->assertJsonStructure([
            'data' => [
                'id',
                'name',
                'description',
                'type',
                'amount',
                'amount_formatted',
                'currency' => [
                    'id',
                    'code',
                ],
                'url',
                'is_an_idea',
                'received_at',
                'received_at_raw',
                'given_at',
                'given_at_raw',
                'bought_at',
                'bought_at_raw',
                'giver' => [
                    'id',
                    'name',
                    'avatar',
                ],
                'occasion' => [
                    'id',
                    'label',
                ],
                'state' => [
                    'id',
                    'label',
                ],
                'actions' => [
                    'update',
                    'destroy',
                    'thank_you',
                ],
            ],
        ]);

        // Verify updated values
        $response->assertJson([
            'data' => [
                'id' => $gift->id,
                'name' => 'Updated Name',
                'description' => 'New description',
                'amount' => 3500,
                'type' => 'received', // Type should remain unchanged
            ],
        ]);

        // Verify raw date is in correct format
        $this->assertEquals('2024-01-15', $response->json('data.received_at_raw'));
    }

    /** @test */
    public function it_provides_dropdown_data_for_edit_form(): void
    {
        $this->withoutVite();
        
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $otherContact = Contact::factory()->create(['vault_id' => $vault->id]);

        // Create occasions and states for dropdowns
        $occasion1 = GiftOccasion::factory()->create(['account_id' => $account->id, 'label' => 'Birthday', 'position' => 1]);
        $occasion2 = GiftOccasion::factory()->create(['account_id' => $account->id, 'label' => 'Christmas', 'position' => 2]);
        
        $state1 = GiftState::factory()->create(['account_id' => $account->id, 'label' => 'Purchased', 'position' => 1]);
        $state2 = GiftState::factory()->create(['account_id' => $account->id, 'label' => 'Received', 'position' => 2]);

        Gift::factory()->create([
            'contact_id' => $contact->id,
            'name' => 'Test Gift',
        ]);

        $response = $this->actingAs($user)
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Vault/Contact/Gifts/Index')
            
            // Verify occasions dropdown data
            ->has('data.occasions', 2)
            ->where('data.occasions.0.id', $occasion1->id)
            ->where('data.occasions.0.label', 'Birthday')
            ->where('data.occasions.1.id', $occasion2->id)
            ->where('data.occasions.1.label', 'Christmas')
            
            // Verify states dropdown data
            ->has('data.states', 2)
            ->where('data.states.0.id', $state1->id)
            ->where('data.states.0.label', 'Purchased')
            ->where('data.states.1.id', $state2->id)
            ->where('data.states.1.label', 'Received')
            
            // Verify contacts dropdown data (for giver/recipient)
            ->has('data.contacts')
        );
    }

    /** @test */
    public function it_completes_full_edit_flow_end_to_end(): void
    {
        $this->withoutVite();
        
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $giver = Contact::factory()->create(['vault_id' => $vault->id]);
        $currency = Currency::factory()->create();

        // Step 1: Create initial gift
        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'type' => 'received',
            'name' => 'Original Gift',
            'estimated_price' => 2000,
            'currency_id' => $currency->id,
            'received_at' => '2024-01-01',
        ]);

        // Step 2: Load index page (simulates user viewing gifts)
        $indexResponse = $this->actingAs($user)
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        $indexResponse->assertStatus(200);
        
        // Step 3: Verify gift data is available for editing
        $indexResponse->assertInertia(fn (Assert $page) => $page
            ->where('data.gifts.0.id', $gift->id)
            ->where('data.gifts.0.name', 'Original Gift')
            ->where('data.gifts.0.amount', 2000)
            ->where('data.gifts.0.received_at_raw', '2024-01-01')
            ->has('data.gifts.0.giver.id')
        );

        // Step 4: Update gift (simulates form submission after editing)
        $updateResponse = $this->actingAs($user)
            ->putJson(route('contact.gift.update', [$vault->id, $contact->id, $gift->id]), [
                'name' => 'Updated Gift Name',
                'estimated_price' => 2500,
                'currency_id' => $currency->id,
                'giver_contact_id' => $giver->id,
                'received_at' => '2024-01-05',
                'description' => 'Added description',
            ]);

        $updateResponse->assertStatus(200);

        // Step 5: Verify updated DTO can be used to refresh UI
        $updateResponse->assertJson([
            'data' => [
                'id' => $gift->id,
                'name' => 'Updated Gift Name',
                'amount' => 2500,
                'description' => 'Added description',
            ],
        ]);

        // Verify raw date updated correctly
        $this->assertEquals('2024-01-05', $updateResponse->json('data.received_at_raw'));

        // Step 6: Verify database persisted changes
        $this->assertDatabaseHas('gifts', [
            'id' => $gift->id,
            'name' => 'Updated Gift Name',
            'estimated_price' => 2500,
            'description' => 'Added description',
        ]);

        // Step 7: Reload index page to verify changes appear
        $reloadResponse = $this->actingAs($user)
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        $reloadResponse->assertStatus(200);
        $reloadResponse->assertInertia(fn (Assert $page) => $page
            ->where('data.gifts.0.name', 'Updated Gift Name')
            ->where('data.gifts.0.amount', 2500)
            ->where('data.gifts.0.description', 'Added description')
            ->where('data.gifts.0.received_at_raw', '2024-01-05')
        );
    }
}
