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
use Tests\TestCase;

class ContactGiftCreateTest extends TestCase
{
    use DatabaseTransactions;

    /** @test */
    public function it_creates_gift_via_form_submission(): void
    {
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

        $response = $this->actingAs($user)
            ->postJson(route('contact.gift.store', [$vault->id, $contact->id]), [
                'type' => 'received',
                'name' => 'Book',
                'description' => 'Great programming book',
                'estimated_price' => 2500,
                'currency_id' => $currency->id,
                'giver_contact_id' => $giver->id,
                'gift_occasion_id' => $occasion->id,
                'gift_state_id' => $state->id,
                'received_at' => '2024-01-15',
                'is_an_idea' => false,
            ]);

        $response->assertStatus(201);
        $response->assertJsonStructure([
            'data' => [
                'id',
                'name',
                'type',
                'amount',
                'amount_formatted',
                'giver',
                'occasion',
                'state',
                'received_at',
                'url',
            ],
        ]);

        $this->assertDatabaseHas('gifts', [
            'contact_id' => $contact->id,
            'name' => 'Book',
            'type' => 'received',
            'estimated_price' => 2500,
        ]);
    }

    /** @test */
    public function it_returns_full_dto_with_all_relationships(): void
    {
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

        $response = $this->actingAs($user)
            ->postJson(route('contact.gift.store', [$vault->id, $contact->id]), [
                'type' => 'received',
                'name' => 'Book',
                'estimated_price' => 2500,
                'currency_id' => $currency->id,
                'giver_contact_id' => $giver->id,
                'gift_occasion_id' => $occasion->id,
                'gift_state_id' => $state->id,
            ]);

        $response->assertStatus(201);
        
        // Verify full DTO structure
        $data = $response->json('data');
        $this->assertArrayHasKey('id', $data);
        $this->assertArrayHasKey('name', $data);
        $this->assertArrayHasKey('type', $data);
        $this->assertArrayHasKey('amount', $data);
        $this->assertArrayHasKey('amount_formatted', $data);
        $this->assertArrayHasKey('currency', $data);
        $this->assertArrayHasKey('giver', $data);
        $this->assertArrayHasKey('recipient', $data);
        $this->assertArrayHasKey('occasion', $data);
        $this->assertArrayHasKey('state', $data);
        $this->assertArrayHasKey('url', $data);
        
        // Verify relationships are populated
        $this->assertEquals($giver->id, $data['giver']['id']);
        $this->assertEquals($giver->name, $data['giver']['name']);
        $this->assertEquals($occasion->id, $data['occasion']['id']);
        $this->assertEquals($state->id, $data['state']['id']);
        $this->assertNotNull($data['amount_formatted']);
    }

    /** @test */
    public function it_validates_required_fields(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $response = $this->actingAs($user)
            ->postJson(route('contact.gift.store', [$vault->id, $contact->id]), [
                // Missing required fields: type, name, giver_contact_id
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name']);
    }

    /** @test */
    public function it_validates_giver_required_for_received_gifts(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $response = $this->actingAs($user)
            ->postJson(route('contact.gift.store', [$vault->id, $contact->id]), [
                'type' => 'received',
                'name' => 'Book',
                // Missing giver_contact_id
            ]);

        $response->assertStatus(500); // Service throws exception
    }

    /** @test */
    public function it_validates_recipient_required_for_given_gifts(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $response = $this->actingAs($user)
            ->postJson(route('contact.gift.store', [$vault->id, $contact->id]), [
                'type' => 'given',
                'name' => 'Book',
                // Missing recipient_contact_id
            ]);

        $response->assertStatus(500); // Service throws exception
    }

    /** @test */
    public function it_creates_received_gift_with_giver(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $giver = Contact::factory()->create(['vault_id' => $vault->id]);

        $response = $this->actingAs($user)
            ->postJson(route('contact.gift.store', [$vault->id, $contact->id]), [
                'type' => 'received',
                'name' => 'Book',
                'giver_contact_id' => $giver->id,
            ]);

        $response->assertStatus(201);
        
        $gift = Gift::where('name', 'Book')->first();
        $this->assertEquals('received', $gift->type);
        $this->assertEquals($giver->id, $gift->giver_contact_id);
        $this->assertEquals($contact->id, $gift->recipient_contact_id);
    }

    /** @test */
    public function it_creates_given_gift_with_recipient(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $recipient = Contact::factory()->create(['vault_id' => $vault->id]);

        $response = $this->actingAs($user)
            ->postJson(route('contact.gift.store', [$vault->id, $contact->id]), [
                'type' => 'given',
                'name' => 'Book',
                'recipient_contact_id' => $recipient->id,
            ]);

        $response->assertStatus(201);
        
        $gift = Gift::where('name', 'Book')->first();
        $this->assertEquals('given', $gift->type);
        $this->assertEquals($recipient->id, $gift->recipient_contact_id);
    }

    /** @test */
    public function it_creates_gift_with_all_optional_fields(): void
    {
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

        $response = $this->actingAs($user)
            ->postJson(route('contact.gift.store', [$vault->id, $contact->id]), [
                'type' => 'received',
                'name' => 'Book',
                'description' => 'Programming book about Laravel',
                'estimated_price' => 2500,
                'currency_id' => $currency->id,
                'giver_contact_id' => $giver->id,
                'gift_occasion_id' => $occasion->id,
                'gift_state_id' => $state->id,
                'received_at' => '2024-01-15',
                'bought_at' => '2024-01-10',
                'url' => 'https://example.com/book',
                'is_an_idea' => false,
            ]);

        $response->assertStatus(201);
        
        $gift = Gift::where('name', 'Book')->first();
        $this->assertEquals('Programming book about Laravel', $gift->description);
        $this->assertEquals(2500, $gift->estimated_price);
        $this->assertEquals($currency->id, $gift->currency_id);
        $this->assertEquals('2024-01-15', $gift->received_at->format('Y-m-d'));
        $this->assertEquals('2024-01-10', $gift->bought_at->format('Y-m-d'));
        $this->assertEquals('https://example.com/book', $gift->url);
        $this->assertFalse($gift->is_an_idea);
    }

    /** @test */
    public function it_returns_formatted_amount_with_currency(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $giver = Contact::factory()->create(['vault_id' => $vault->id]);
        $currency = Currency::factory()->create(['code' => 'USD']);

        $response = $this->actingAs($user)
            ->postJson(route('contact.gift.store', [$vault->id, $contact->id]), [
                'type' => 'received',
                'name' => 'Book',
                'estimated_price' => 2500,
                'currency_id' => $currency->id,
                'giver_contact_id' => $giver->id,
            ]);

        $response->assertStatus(201);
        
        $data = $response->json('data');
        $this->assertEquals(2500, $data['amount']);
        $this->assertNotNull($data['amount_formatted']);
        $this->assertArrayHasKey('currency', $data);
        $this->assertEquals('USD', $data['currency']['code']);
    }

    /** @test */
    public function it_prevents_contact_from_giving_gift_to_themselves(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        // Try to create a gift where contact is both giver (for received gift)
        $response = $this->actingAs($user)
            ->postJson(route('contact.gift.store', [$vault->id, $contact->id]), [
                'type' => 'received',
                'name' => 'Self-given Book',
                'giver_contact_id' => $contact->id, // Same as the contact - should fail
            ]);

        $response->assertStatus(500); // Service throws InvalidArgumentException
        
        $this->assertDatabaseMissing('gifts', [
            'contact_id' => $contact->id,
            'name' => 'Self-given Book',
        ]);
    }

    /** @test */
    public function it_prevents_contact_from_receiving_gift_from_themselves(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        // Try to create a gift where contact is both recipient (for given gift)
        $response = $this->actingAs($user)
            ->postJson(route('contact.gift.store', [$vault->id, $contact->id]), [
                'type' => 'given',
                'name' => 'Self-received Book',
                'recipient_contact_id' => $contact->id, // Same as the contact - should fail
            ]);

        $response->assertStatus(500); // Service throws InvalidArgumentException
        
        $this->assertDatabaseMissing('gifts', [
            'contact_id' => $contact->id,
            'name' => 'Self-received Book',
        ]);
    }
}
