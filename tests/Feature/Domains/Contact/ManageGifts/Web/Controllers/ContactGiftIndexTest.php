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

class ContactGiftIndexTest extends TestCase
{
    use DatabaseTransactions;

    /** @test */
    public function it_renders_gift_index_page_with_inertia(): void
    {
        $this->withoutVite();
        
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $response = $this->actingAs($user)
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Vault/Contact/Gifts/Index')
            ->has('layoutData')
            ->has('layoutData.vault')
            ->has('data')
            ->has('data.gifts')
            ->has('data.pagination')
            ->has('data.url')
            ->has('data.url.index')
            ->has('data.url.store')
            ->has('data.url.contact')
            ->has('data.contact')
            ->where('data.contact.id', $contact->id)
            ->where('data.contact.name', $contact->name)
        );
    }

    /** @test */
    public function it_provides_dropdown_data(): void
    {
        $this->withoutVite();
        
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);
        $otherContact = Contact::factory()->create(['vault_id' => $vault->id]);

        $currency = Currency::factory()->create();
        $occasion = GiftOccasion::factory()->create(['account_id' => $account->id]);
        $state = GiftState::factory()->create(['account_id' => $account->id]);

        // Create a received gift
        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => $otherContact->id,
            'recipient_contact_id' => $contact->id,
            'type' => 'received',
            'name' => 'Book',
            'description' => 'A programming book',
            'estimated_price' => 2500,
            'currency_id' => $currency->id,
            'gift_occasion_id' => $occasion->id,
            'gift_state_id' => $state->id,
            'received_at' => '2024-01-15',
        ]);

        $response = $this->actingAs($user)
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Vault/Contact/Gifts/Index')
            ->has('data.gifts', 1)
            ->where('data.gifts.0.id', $gift->id)
            ->where('data.gifts.0.name', 'Book')
            ->where('data.gifts.0.type', 'received')
            ->where('data.gifts.0.amount', 2500)
            ->has('data.gifts.0.giver')
            ->where('data.gifts.0.giver.id', $otherContact->id)
            ->has('data.gifts.0.occasion')
            ->where('data.gifts.0.occasion.id', $occasion->id)
        );
    }

    /** @test */
    public function it_displays_thank_you_badge_for_received_gifts(): void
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
            'name' => 'Gift',
            'thank_you_sent' => true,
            'thank_you_sent_at' => '2024-01-20',
        ]);

        $response = $this->actingAs($user)
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Vault/Contact/Gifts/Index')
            ->where('data.gifts.0.thank_you_sent', true)
            ->has('data.gifts.0.thank_you_sent_at')
        );
    }

    /** @test */
    public function it_displays_empty_state(): void
    {
        $this->withoutVite();
        
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        // Create 20 gifts (more than default per_page of 15)
        Gift::factory()->count(20)->create([
            'contact_id' => $contact->id,
            'type' => 'received',
        ]);

        $response = $this->actingAs($user)
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Vault/Contact/Gifts/Index')
            ->has('data.gifts', 15) // Default per_page
            ->has('data.pagination')
            ->where('data.pagination.has_more', true)
            ->has('data.pagination.next_cursor')
        );
    }

    /** @test */
    public function it_shows_empty_state_when_no_gifts(): void
    {
        $this->withoutVite();
        
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $response = $this->actingAs($user)
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Vault/Contact/Gifts/Index')
            ->has('data.gifts', 0)
            ->where('data.pagination.has_more', false)
        );
    }

    /** @test */
    public function it_requires_vault_access(): void
    {
        $this->withoutVite();
        
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        // Note: NOT attaching user to vault - no permission

        $response = $this->actingAs($user)
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        $response->assertStatus(403);
    }

    /** @test */
    public function it_includes_helper_data_for_dropdowns(): void
    {
        $this->withoutVite();
        
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        // Create occasions and states
        GiftOccasion::factory()->count(3)->create(['account_id' => $account->id]);
        GiftState::factory()->count(3)->create(['account_id' => $account->id]);

        $response = $this->actingAs($user)
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Vault/Contact/Gifts/Index')
            ->has('data.occasions', 3)
            ->has('data.states', 3)
            ->has('data.contacts') // Should include other vault contacts
        );
    }

    /** @test */
    public function it_returns_json_for_ajax_pagination_requests(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        // Create 20 gifts to trigger pagination
        // Create givers in the same vault to satisfy business rules
        // Use a loop to ensure unique created_at timestamps for cursor pagination
        for ($i = 0; $i < 20; $i++) {
            $giver = Contact::factory()->create(['vault_id' => $vault->id]);
            Gift::factory()->create([
                'contact_id' => $contact->id,
                'type' => 'received',
                'giver_contact_id' => $giver->id,
                'recipient_contact_id' => $contact->id,
                'created_at' => now()->subSeconds(20 - $i), // Ensure unique timestamps
            ]);
        }

        // First request to get cursor
        $firstResponse = $this->actingAs($user)
            ->getJson(route('contact.gift.index', [$vault->id, $contact->id]));

        $firstResponse->assertStatus(200);
        $firstResponse->assertJsonStructure([
            'gifts',
            'pagination' => [
                'next_cursor',
                'has_more',
            ],
        ]);

        // Get the cursor for the next page
        $nextCursor = $firstResponse->json('pagination.next_cursor');
        $this->assertNotNull($nextCursor);

        // Make pagination request with cursor
        $paginationResponse = $this->actingAs($user)
            ->getJson(route('contact.gift.index', [$vault->id, $contact->id]) . '?cursor=' . $nextCursor);

        $paginationResponse->assertStatus(200);
        
        // Verify response has correct structure (not Inertia format)
        $paginationResponse->assertJsonStructure([
            'gifts',
            'pagination',
        ]);

        // Verify we can access gifts directly (Bug #1 fix verification)
        $gifts = $paginationResponse->json('gifts');
        $this->assertIsArray($gifts);
        $this->assertNotEmpty($gifts);
    }
}
