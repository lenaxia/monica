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

class ContactGiftThankYouInertiaTest extends TestCase
{
    use DatabaseTransactions;

    /** @test */
    public function it_toggles_thank_you_sent_to_true(): void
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
            'thank_you_sent' => false,
        ]);

        $response = $this->actingAs($user)
            ->postJson(route('contact.gift.thank-you', [$vault->id, $contact->id, $gift->id]), [
                'thank_you_note' => 'Thank you for the lovely gift!',
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'data' => [
                'id' => $gift->id,
                'thank_you_sent' => true,
                'thank_you_note' => 'Thank you for the lovely gift!',
            ],
        ]);

        $gift->refresh();
        $this->assertTrue($gift->thank_you_sent);
        $this->assertNotNull($gift->thank_you_sent_at);
        $this->assertEquals('Thank you for the lovely gift!', $gift->thank_you_note);
    }

    /** @test */
    public function it_toggles_thank_you_sent_to_false(): void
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
            'thank_you_sent' => true,
            'thank_you_sent_at' => now(),
            'thank_you_note' => 'Old note',
        ]);

        $response = $this->actingAs($user)
            ->postJson(route('contact.gift.thank-you', [$vault->id, $contact->id, $gift->id]));

        $response->assertStatus(200);
        $response->assertJson([
            'data' => [
                'id' => $gift->id,
                'thank_you_sent' => false,
                'thank_you_sent_at' => null,
            ],
        ]);

        $gift->refresh();
        $this->assertFalse($gift->thank_you_sent);
        $this->assertNull($gift->thank_you_sent_at);
    }

    /** @test */
    public function it_allows_updating_thank_you_note(): void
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
            'thank_you_sent' => true,
            'thank_you_note' => 'Original note',
        ]);

        $response = $this->actingAs($user)
            ->postJson(route('contact.gift.thank-you', [$vault->id, $contact->id, $gift->id]), [
                'thank_you_note' => 'Updated thank you note',
            ]);

        $response->assertStatus(200);

        $gift->refresh();
        $this->assertFalse($gift->thank_you_sent); // Toggles to false
        $this->assertEquals('Updated thank you note', $gift->thank_you_note);
    }

    /** @test */
    public function it_fails_for_given_gifts(): void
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
            'name' => 'Test Gift',
        ]);

        $response = $this->actingAs($user)
            ->postJson(route('contact.gift.thank-you', [$vault->id, $contact->id, $gift->id]));

        $response->assertStatus(500);

        $gift->refresh();
        $this->assertFalse($gift->thank_you_sent);
    }

    /** @test */
    public function it_prevents_unauthorized_users_from_toggling_thank_you(): void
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
            ->postJson(route('contact.gift.thank-you', [$vault->id, $contact->id, $gift->id]));

        $response->assertStatus(403);
    }

    /** @test */
    public function it_prevents_viewers_from_toggling_thank_you(): void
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
            ->postJson(route('contact.gift.thank-you', [$vault->id, $contact->id, $gift->id]));

        $response->assertStatus(500);
    }

    /** @test */
    public function it_touches_contact_when_toggling_thank_you(): void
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
            'thank_you_sent' => false,
        ]);

        $originalUpdatedAt = $contact->updated_at;

        // Wait a second to ensure timestamp difference
        sleep(1);

        $response = $this->actingAs($user)
            ->postJson(route('contact.gift.thank-you', [$vault->id, $contact->id, $gift->id]));

        $response->assertStatus(200);

        // Refresh contact from database
        $contact->refresh();

        // Contact's updated_at should be newer
        $this->assertTrue($contact->updated_at->isAfter($originalUpdatedAt));
    }

    /** @test */
    public function it_handles_null_thank_you_note(): void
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
            'thank_you_sent' => false,
        ]);

        $response = $this->actingAs($user)
            ->postJson(route('contact.gift.thank-you', [$vault->id, $contact->id, $gift->id]));

        $response->assertStatus(200);

        $gift->refresh();
        $this->assertTrue($gift->thank_you_sent);
        $this->assertNull($gift->thank_you_note);
    }

    /** @test */
    public function it_prevents_toggling_thank_you_for_gift_in_different_vault(): void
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

        // Try to toggle gift from vault2 while accessing through vault1
        $response = $this->actingAs($user)
            ->postJson(route('contact.gift.thank-you', [$vault1->id, $contact2->id, $gift->id]));

        // Monica returns 403 for vault permission violations
        $response->assertStatus(403);

        // Gift should remain unchanged
        $gift->refresh();
        $this->assertFalse($gift->thank_you_sent);
    }
}
