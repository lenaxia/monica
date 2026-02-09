<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Contact\ManageGifts\Web\Controllers;

use App\Models\Account;
use App\Models\Contact;
use App\Models\Gift;
use App\Models\User;
use App\Models\Vault;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ContactGiftDeleteInertiaTest extends TestCase
{
    use DatabaseTransactions;

    /** @test */
    public function it_deletes_a_gift(): void
    {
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
        ]);

        $this->assertDatabaseHas('gifts', [
            'id' => $gift->id,
            'name' => 'Test Gift',
        ]);

        $response = $this->actingAs($user)
            ->delete(route('contact.gift.destroy', [$vault->id, $contact->id, $gift->id]));

        $response->assertStatus(200);
        $response->assertJson([
            'deleted' => true,
        ]);

        $this->assertDatabaseMissing('gifts', [
            'id' => $gift->id,
        ]);
    }

    /** @test */
    public function it_prevents_unauthorized_users_from_deleting_gifts(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        // User is not attached to vault (no permission)

        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'received',
            'name' => 'Test Gift',
        ]);

        $response = $this->actingAs($user)
            ->delete(route('contact.gift.destroy', [$vault->id, $contact->id, $gift->id]));

        $response->assertStatus(403);

        // Gift should still exist
        $this->assertDatabaseHas('gifts', [
            'id' => $gift->id,
            'name' => 'Test Gift',
        ]);
    }

    /** @test */
    public function it_prevents_viewers_from_deleting_gifts(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_VIEW, 'contact_id' => $contact->id]);

        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'received',
            'name' => 'Test Gift',
        ]);

        $response = $this->actingAs($user)
            ->delete(route('contact.gift.destroy', [$vault->id, $contact->id, $gift->id]));

        $response->assertStatus(500);

        // Gift should still exist
        $this->assertDatabaseHas('gifts', [
            'id' => $gift->id,
            'name' => 'Test Gift',
        ]);
    }

    /** @test */
    public function it_returns_error_for_non_existent_gift(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $response = $this->actingAs($user)
            ->delete(route('contact.gift.destroy', [$vault->id, $contact->id, 999999]));

        // Monica returns 302 redirect with validation error for non-existent gift_id
        $response->assertStatus(302);
        $response->assertSessionHasErrors('gift_id');
    }

    /** @test */
    public function it_prevents_deleting_gift_from_different_vault(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        // Create two vaults
        $vault1 = Vault::factory()->create(['account_id' => $account->id]);
        $vault2 = Vault::factory()->create(['account_id' => $account->id]);

        $contact1 = Contact::factory()->create(['vault_id' => $vault1->id]);
        $contact2 = Contact::factory()->create(['vault_id' => $vault2->id]);

        // User has permission to vault1
        $vault1->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact1->id]);

        // Gift belongs to contact in vault2
        $gift = Gift::factory()->create([
            'contact_id' => $contact2->id,
            'type' => 'received',
            'name' => 'Test Gift',
        ]);

        // Try to delete gift from vault2 while accessing through vault1
        $response = $this->actingAs($user)
            ->delete(route('contact.gift.destroy', [$vault1->id, $contact2->id, $gift->id]));

        // Monica returns 403 for vault permission violations
        $response->assertStatus(403);

        // Gift should still exist
        $this->assertDatabaseHas('gifts', [
            'id' => $gift->id,
            'name' => 'Test Gift',
        ]);
    }

    /** @test */
    public function it_touches_contact_when_deleting_gift(): void
    {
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
        ]);

        $originalUpdatedAt = $contact->updated_at;

        // Wait a second to ensure timestamp difference
        sleep(1);

        $response = $this->actingAs($user)
            ->delete(route('contact.gift.destroy', [$vault->id, $contact->id, $gift->id]));

        $response->assertStatus(200);

        // Refresh contact from database
        $contact->refresh();

        // Contact's updated_at should be newer
        $this->assertTrue($contact->updated_at->isAfter($originalUpdatedAt));
    }

    /** @test */
    public function it_deletes_received_gift_with_giver(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $giverContact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => $giverContact->id,
            'type' => 'received',
            'name' => 'Birthday Gift',
        ]);

        $response = $this->actingAs($user)
            ->delete(route('contact.gift.destroy', [$vault->id, $contact->id, $gift->id]));

        $response->assertStatus(200);

        $this->assertDatabaseMissing('gifts', [
            'id' => $gift->id,
        ]);

        // Giver contact should still exist
        $this->assertDatabaseHas('contacts', [
            'id' => $giverContact->id,
        ]);
    }

    /** @test */
    public function it_deletes_given_gift_with_recipient(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $recipientContact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'recipient_contact_id' => $recipientContact->id,
            'type' => 'given',
            'name' => 'Birthday Gift',
        ]);

        $response = $this->actingAs($user)
            ->delete(route('contact.gift.destroy', [$vault->id, $contact->id, $gift->id]));

        $response->assertStatus(200);

        $this->assertDatabaseMissing('gifts', [
            'id' => $gift->id,
        ]);

        // Recipient contact should still exist
        $this->assertDatabaseHas('contacts', [
            'id' => $recipientContact->id,
        ]);
    }
}
