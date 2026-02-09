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

class ContactGiftUpdateTest extends TestCase
{
    use DatabaseTransactions;

    /** @test */
    public function it_updates_gift_via_form_submission(): void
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

        $gift = Gift::factory()->received()->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'name' => 'Old Name',
            'description' => 'Old Description',
        ]);

        $response = $this->actingAs($user)
            ->putJson(route('contact.gift.update', [$vault->id, $contact->id, $gift->id]), [
                'name' => 'Updated Book Title',
                'description' => 'Updated description',
                'estimated_price' => 3500,
                'currency_id' => $currency->id,
                'giver_contact_id' => $giver->id,
                'gift_occasion_id' => $occasion->id,
                'gift_state_id' => $state->id,
                'received_at' => '2024-02-20',
                'is_an_idea' => false,
            ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'id',
                'name',
                'description',
                'type',
                'amount',
                'giver',
                'occasion',
                'state',
                'received_at',
                'received_at_raw',
            ],
        ]);

        $this->assertDatabaseHas('gifts', [
            'id' => $gift->id,
            'name' => 'Updated Book Title',
            'description' => 'Updated description',
            'estimated_price' => 3500,
        ]);
    }

    /** @test */
    public function it_returns_full_dto_after_update(): void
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

        $gift = Gift::factory()->received()->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'currency_id' => $currency->id,
            'estimated_price' => 2500,
            'name' => 'Old Gift',
        ]);

        $response = $this->actingAs($user)
            ->putJson(route('contact.gift.update', [$vault->id, $contact->id, $gift->id]), [
                'name' => 'New Gift Name',
                'giver_contact_id' => $giver->id,
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'data' => [
                'id' => $gift->id,
                'name' => 'New Gift Name',
                'type' => 'received',
            ],
        ]);

        // Verify full DTO structure is present
        $this->assertArrayHasKey('giver', $response->json('data'));
        $this->assertArrayHasKey('url', $response->json('data'));
        $this->assertArrayHasKey('amount', $response->json('data'));
        $this->assertArrayHasKey('amount_formatted', $response->json('data'));
        $this->assertArrayHasKey('currency', $response->json('data'));
        $this->assertArrayHasKey('received_at_raw', $response->json('data'));
        $this->assertArrayHasKey('given_at_raw', $response->json('data'));
        $this->assertArrayHasKey('bought_at_raw', $response->json('data'));
    }

    /** @test */
    public function it_cannot_update_gift_type(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);
        
        $giver = Contact::factory()->create(['vault_id' => $vault->id]);
        $gift = Gift::factory()->received()->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'name' => 'Test Gift',
        ]);

        // Attempt to change type in update (should fail with validation error)
        $response = $this->actingAs($user)
            ->putJson(route('contact.gift.update', [$vault->id, $contact->id, $gift->id]), [
                'name' => 'Updated Gift',
                'type' => 'given', // Attempt to change type - SECURITY VIOLATION
                'giver_contact_id' => $giver->id,
            ]);

        // Should fail with 500 error (InvalidArgumentException from service layer)
        $response->assertStatus(500);

        // Verify type did not change
        $gift->refresh();
        $this->assertEquals('received', $gift->type);
    }

    /** @test */
    public function it_requires_authentication_to_update(): void
    {
        $account = Account::factory()->create();
        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $gift = Gift::factory()->create(['contact_id' => $contact->id]);

        $response = $this->putJson(route('contact.gift.update', [$vault->id, $contact->id, $gift->id]), [
            'name' => 'Updated Name',
        ]);

        $response->assertStatus(401);
    }

    /** @test */
    public function it_requires_vault_edit_permission_to_update(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_VIEW, 'contact_id' => $contact->id]);
        
        $gift = Gift::factory()->create(['contact_id' => $contact->id]);

        $response = $this->actingAs($user)
            ->putJson(route('contact.gift.update', [$vault->id, $contact->id, $gift->id]), [
                'name' => 'Updated Name',
            ]);

        $response->assertStatus(500);
    }

    /** @test */
    public function it_validates_gift_belongs_to_vault(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault1 = Vault::factory()->create(['account_id' => $account->id]);
        $contact1 = Contact::factory()->create(['vault_id' => $vault1->id]);
        $vault1->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact1->id]);
        
        $vault2 = Vault::factory()->create(['account_id' => $account->id]);
        $contact2 = Contact::factory()->create(['vault_id' => $vault2->id]);
        $gift = Gift::factory()->create(['contact_id' => $contact2->id]);

        $response = $this->actingAs($user)
            ->putJson(route('contact.gift.update', [$vault1->id, $contact1->id, $gift->id]), [
                'name' => 'Updated Name',
            ]);

        $response->assertStatus(404);
    }

    /** @test */
    public function it_updates_gift_without_optional_fields(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);
        
        $giver = Contact::factory()->create(['vault_id' => $vault->id]);
        
        $gift = Gift::factory()->received()->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'name' => 'Test Gift',
        ]);

        $response = $this->actingAs($user)
            ->putJson(route('contact.gift.update', [$vault->id, $contact->id, $gift->id]), [
                'name' => 'Updated Gift Name',
                'giver_contact_id' => $giver->id,
            ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('gifts', [
            'id' => $gift->id,
            'name' => 'Updated Gift Name',
        ]);
    }

    /** @test */
    public function it_validates_required_fields_on_update(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);
        
        $gift = Gift::factory()->create(['contact_id' => $contact->id]);

        $response = $this->actingAs($user)
            ->putJson(route('contact.gift.update', [$vault->id, $contact->id, $gift->id]), [
                'name' => '', // Empty name should fail
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name']);
    }

    /** @test */
    public function it_updates_contact_timestamp_when_gift_updated(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);
        
        $gift = Gift::factory()->create(['contact_id' => $contact->id]);
        
        $originalContactTimestamp = $contact->updated_at;
        
        sleep(1);

        $this->actingAs($user)
            ->putJson(route('contact.gift.update', [$vault->id, $contact->id, $gift->id]), [
                'name' => 'Updated Gift',
            ]);

        $contact->refresh();
        $this->assertNotEquals($originalContactTimestamp, $contact->updated_at);
    }

    /** @test */
    public function it_preserves_non_updated_fields(): void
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
        
        $gift = Gift::factory()->received()->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'name' => 'Original Gift',
            'description' => 'Original Description',
            'estimated_price' => 5000,
            'currency_id' => $currency->id,
            'url' => 'https://example.com',
            'received_at' => '2024-01-01',
        ]);

        // Update only name, all other fields should remain unchanged
        $this->actingAs($user)
            ->putJson(route('contact.gift.update', [$vault->id, $contact->id, $gift->id]), [
                'name' => 'Updated Name Only',
                'giver_contact_id' => $giver->id,
            ]);

        $gift->refresh();
        
        $this->assertEquals('Updated Name Only', $gift->name);
        $this->assertEquals('Original Description', $gift->description);
        $this->assertEquals(5000, $gift->estimated_price);
        $this->assertEquals($currency->id, $gift->currency_id);
        $this->assertEquals('https://example.com', $gift->url);
        $this->assertEquals('2024-01-01', $gift->received_at->format('Y-m-d'));
    }
}
