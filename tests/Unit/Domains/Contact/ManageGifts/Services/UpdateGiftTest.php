<?php

namespace Tests\Unit\Domains\Contact\ManageGifts\Services;

use App\Domains\Contact\ManageGifts\Services\UpdateGift;
use App\Exceptions\NotEnoughPermissionException;
use App\Models\Contact;
use App\Models\Currency;
use App\Models\Gift;
use App\Models\GiftOccasion;
use App\Models\GiftState;
use App\Models\LifeEvent;
use App\Models\TimelineEvent;
use App\Models\User;
use App\Models\Vault;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class UpdateGiftTest extends TestCase
{
    use DatabaseTransactions;

    // ===================================================================
    // TEST 1: HAPPY PATH
    // ===================================================================

    /** @test */
    public function it_updates_gift_successfully(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);
        
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'name' => 'Old Name',
            'description' => 'Old Description',
            'type' => 'received',
        ]);

        $data = [
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'gift_id' => $gift->id,
            'name' => 'Updated Name',
            'description' => 'Updated Description',
        ];

        $updatedGift = (new UpdateGift())->execute($data);

        $this->assertInstanceOf(Gift::class, $updatedGift);
        $this->assertEquals('Updated Name', $updatedGift->name);
        $this->assertEquals('Updated Description', $updatedGift->description);
        $this->assertDatabaseHas('gifts', [
            'id' => $gift->id,
            'name' => 'Updated Name',
            'description' => 'Updated Description',
        ]);
    }

    // ===================================================================
    // TEST 2: VALIDATION - REQUIRED FIELDS
    // ===================================================================

    /** @test */
    public function it_validates_required_fields(): void
    {
        $this->expectException(ValidationException::class);
        
        (new UpdateGift())->execute([]);
    }

    // ===================================================================
    // TEST 3: VALIDATION - GIFT ID EXISTS
    // ===================================================================

    /** @test */
    public function it_validates_gift_id_exists(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);

        $this->expectException(ValidationException::class);

        (new UpdateGift())->execute([
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'gift_id' => 9999999, // Non-existent gift
            'name' => 'Updated Name',
        ]);
    }

    // ===================================================================
    // TEST 4: PERMISSION - AUTHOR NOT IN ACCOUNT
    // ===================================================================

    /** @test */
    public function it_fails_if_author_not_in_account(): void
    {
        $this->expectException(ModelNotFoundException::class);

        $user = $this->createUser();
        $otherAccount = $this->createAccount();
        $vault = $this->createVault($user->account);
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);
        
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $gift = Gift::factory()->create(['contact_id' => $contact->id]);

        (new UpdateGift())->execute([
            'account_id' => $otherAccount->id, // Different account
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'gift_id' => $gift->id,
            'name' => 'Updated Name',
        ]);
    }

    // ===================================================================
    // TEST 5: PERMISSION - VAULT NOT IN ACCOUNT
    // ===================================================================

    /** @test */
    public function it_fails_if_vault_not_in_account(): void
    {
        $this->expectException(ModelNotFoundException::class);

        $user = $this->createUser();
        $otherVault = Vault::factory()->create(); // Different account
        
        $contact = Contact::factory()->create(['vault_id' => $otherVault->id]);
        $gift = Gift::factory()->create(['contact_id' => $contact->id]);

        (new UpdateGift())->execute([
            'account_id' => $user->account_id,
            'vault_id' => $otherVault->id,
            'author_id' => $user->id,
            'gift_id' => $gift->id,
            'name' => 'Updated Name',
        ]);
    }

    // ===================================================================
    // TEST 6: PERMISSION - AUTHOR NOT VAULT EDITOR
    // ===================================================================

    /** @test */
    public function it_fails_if_author_not_vault_editor(): void
    {
        $this->expectException(NotEnoughPermissionException::class);

        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_VIEW, $vault); // VIEW only
        
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $gift = Gift::factory()->create(['contact_id' => $contact->id]);

        (new UpdateGift())->execute([
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'gift_id' => $gift->id,
            'name' => 'Updated Name',
        ]);
    }

    // ===================================================================
    // TEST 7: PERMISSION - GIFT NOT IN VAULT
    // ===================================================================

    /** @test */
    public function it_fails_if_gift_not_in_vault(): void
    {
        $this->expectException(ModelNotFoundException::class);

        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);
        
        $otherVault = Vault::factory()->create(['account_id' => $user->account_id]);
        $contact = Contact::factory()->create(['vault_id' => $otherVault->id]); // Different vault
        $gift = Gift::factory()->create(['contact_id' => $contact->id]);

        (new UpdateGift())->execute([
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'gift_id' => $gift->id,
            'name' => 'Updated Name',
        ]);
    }

    // ===================================================================
    // TEST 8: BUSINESS LOGIC - UPDATES CONTACT TIMESTAMP
    // ===================================================================

    /** @test */
    public function it_updates_contact_timestamp(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);
        
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $gift = Gift::factory()->create(['contact_id' => $contact->id]);
        
        $originalTimestamp = $contact->updated_at;

        // Wait a second to ensure timestamp changes
        sleep(1);

        $data = [
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'gift_id' => $gift->id,
            'name' => 'Updated Name',
        ];

        (new UpdateGift())->execute($data);

        $contact->refresh();
        $this->assertNotEquals($originalTimestamp, $contact->updated_at);
    }

    // ===================================================================
    // TEST 9: BUSINESS LOGIC - UPDATES ALL OPTIONAL FIELDS
    // ===================================================================

    /** @test */
    public function it_updates_all_optional_fields(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);
        
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $giver = Contact::factory()->create(['vault_id' => $vault->id]);
        $recipient = Contact::factory()->create(['vault_id' => $vault->id]);
        $lifeEvent = LifeEvent::factory()->create(['timeline_event_id' => TimelineEvent::factory()->create(['vault_id' => $vault->id])->id]);
        $giftOccasion = GiftOccasion::factory()->create(['account_id' => $user->account_id]);
        $giftState = GiftState::factory()->create(['account_id' => $user->account_id]);
        $currency = Currency::factory()->create();
        
        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'name' => 'Old Name',
            'type' => 'received',
        ]);

        $data = [
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'gift_id' => $gift->id,
            'giver_contact_id' => $giver->id,
            'recipient_contact_id' => $recipient->id,
            'life_event_id' => $lifeEvent->id,
            'gift_occasion_id' => $giftOccasion->id,
            'gift_state_id' => $giftState->id,
            'name' => 'New Name',
            'description' => 'New Description',
            'estimated_price' => 100000, // $1000.00
            'currency_id' => $currency->id,
            'received_at' => '2025-01-15',
            'given_at' => '2025-01-20',
            'bought_at' => '2025-01-10',
            'photo_url' => 'https://example.com/new-photo.jpg',
            'is_an_idea' => true,
            'url' => 'https://example.com/new-product',
        ];

        $updatedGift = (new UpdateGift())->execute($data);

        $this->assertEquals('New Name', $updatedGift->name);
        $this->assertEquals('New Description', $updatedGift->description);
        $this->assertEquals($giver->id, $updatedGift->giver_contact_id);
        $this->assertEquals($recipient->id, $updatedGift->recipient_contact_id);
        $this->assertEquals($lifeEvent->id, $updatedGift->life_event_id);
        $this->assertEquals($giftOccasion->id, $updatedGift->gift_occasion_id);
        $this->assertEquals($giftState->id, $updatedGift->gift_state_id);
        $this->assertEquals(100000, $updatedGift->estimated_price);
        $this->assertEquals($currency->id, $updatedGift->currency_id);
        $this->assertEquals('2025-01-15', $updatedGift->received_at->format('Y-m-d'));
        $this->assertEquals('2025-01-20', $updatedGift->given_at->format('Y-m-d'));
        $this->assertEquals('2025-01-10', $updatedGift->bought_at->format('Y-m-d'));
        $this->assertEquals('https://example.com/new-photo.jpg', $updatedGift->photo_url);
        $this->assertTrue($updatedGift->is_an_idea);
        $this->assertEquals('https://example.com/new-product', $updatedGift->url);
    }

    // ===================================================================
    // TEST 10: BUSINESS LOGIC - DOES NOT UPDATE TYPE FIELD
    // ===================================================================

    /** @test */
    public function it_does_not_update_type_field(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);
        
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'name' => 'Test Gift',
            'type' => 'received',
        ]);

        $data = [
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'gift_id' => $gift->id,
            'name' => 'Updated Name',
            'type' => 'given', // Try to change type
        ];

        $updatedGift = (new UpdateGift())->execute($data);

        // Type should remain 'received' (immutable)
        $this->assertEquals('received', $updatedGift->type);
        $this->assertDatabaseHas('gifts', [
            'id' => $gift->id,
            'type' => 'received',
        ]);
    }

    // ===================================================================
    // TEST 11: BUSINESS LOGIC - DOES NOT UPDATE CONTACT_ID
    // ===================================================================

    /** @test */
    public function it_does_not_update_contact_id(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);
        
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $otherContact = Contact::factory()->create(['vault_id' => $vault->id]);
        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'name' => 'Test Gift',
            'type' => 'received',
        ]);

        $originalContactId = $gift->contact_id;

        $data = [
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'gift_id' => $gift->id,
            'contact_id' => $otherContact->id, // Try to change contact
            'name' => 'Updated Name',
        ];

        $updatedGift = (new UpdateGift())->execute($data);

        // Contact ID should remain unchanged (immutable)
        $this->assertEquals($originalContactId, $updatedGift->contact_id);
        $this->assertEquals($contact->id, $updatedGift->contact_id);
        $this->assertDatabaseHas('gifts', [
            'id' => $gift->id,
            'contact_id' => $contact->id,
        ]);
    }

    // ===================================================================
    // TEST 12: SECURITY - CROSS-VAULT GIVER UPDATE FAILS
    // ===================================================================

    /** @test */
    public function it_fails_when_updating_giver_to_cross_vault_contact(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Giver must be in the same vault');

        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);
        
        // Create gift in vault
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'name' => 'Test Gift',
            'type' => 'received',
        ]);

        // Create giver in DIFFERENT vault (cross-vault)
        $otherVault = Vault::factory()->create(['account_id' => $user->account_id]);
        $crossVaultGiver = Contact::factory()->create(['vault_id' => $otherVault->id]);

        $data = [
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'gift_id' => $gift->id,
            'giver_contact_id' => $crossVaultGiver->id, // Cross-vault giver
            'name' => 'Updated Name',
        ];

        (new UpdateGift())->execute($data);
    }

    // ===================================================================
    // TEST 13: SECURITY - CROSS-VAULT RECIPIENT UPDATE FAILS
    // ===================================================================

    /** @test */
    public function it_fails_when_updating_recipient_to_cross_vault_contact(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Recipient must be in the same vault');

        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);
        
        // Create gift in vault
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'name' => 'Test Gift',
            'type' => 'given',
        ]);

        // Create recipient in DIFFERENT vault (cross-vault)
        $otherVault = Vault::factory()->create(['account_id' => $user->account_id]);
        $crossVaultRecipient = Contact::factory()->create(['vault_id' => $otherVault->id]);

        $data = [
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'gift_id' => $gift->id,
            'recipient_contact_id' => $crossVaultRecipient->id, // Cross-vault recipient
            'name' => 'Updated Name',
        ];

        (new UpdateGift())->execute($data);
    }

    // ===================================================================
    // TEST 14: SECURITY - SAME CONTACT AS GIVER AND RECIPIENT FAILS
    // ===================================================================

    /** @test */
    public function it_fails_when_updating_giver_and_recipient_to_same_contact(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Giver and recipient cannot be the same contact');

        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);
        
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $sameContact = Contact::factory()->create(['vault_id' => $vault->id]);
        
        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'name' => 'Test Gift',
            'type' => 'received',
        ]);

        $data = [
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'gift_id' => $gift->id,
            'giver_contact_id' => $sameContact->id, // Same contact
            'recipient_contact_id' => $sameContact->id, // Same contact
            'name' => 'Updated Name',
        ];

        (new UpdateGift())->execute($data);
    }
}
