<?php

namespace Tests\Unit\Domains\Contact\ManageGifts\Services;

use App\Domains\Contact\ManageGifts\Services\CreateGift;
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

class CreateGiftTest extends TestCase
{
    use DatabaseTransactions;

    // ===================================================================
    // VALIDATION TESTS (5 tests)
    // ===================================================================

    /** @test */
    public function it_validates_required_fields(): void
    {
        $this->expectException(ValidationException::class);
        
        (new CreateGift())->execute([]);
    }

    /** @test */
    public function it_validates_type_must_be_received_or_given(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);

        $this->expectException(ValidationException::class);

        (new CreateGift())->execute([
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'contact_id' => $contact->id,
            'type' => 'invalid_type',
            'name' => 'Test Gift',
        ]);
    }

    /** @test */
    public function it_validates_contact_id_exists(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);

        $this->expectException(ValidationException::class);

        (new CreateGift())->execute([
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'contact_id' => 9999999, // Non-existent contact
            'type' => 'received',
            'name' => 'Test Gift',
        ]);
    }

    /** @test */
    public function it_validates_giver_contact_exists_when_provided(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);

        $this->expectException(ValidationException::class);

        (new CreateGift())->execute([
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'contact_id' => $contact->id,
            'giver_contact_id' => 9999999, // Non-existent
            'type' => 'received',
            'name' => 'Test Gift',
        ]);
    }

    /** @test */
    public function it_validates_recipient_contact_exists_when_provided(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);

        $this->expectException(ValidationException::class);

        (new CreateGift())->execute([
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'contact_id' => $contact->id,
            'recipient_contact_id' => 9999999, // Non-existent
            'type' => 'given',
            'name' => 'Test Gift',
        ]);
    }

    // ===================================================================
    // PERMISSION TESTS (4 tests)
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

        (new CreateGift())->execute([
            'account_id' => $otherAccount->id, // Different account
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'contact_id' => $contact->id,
            'type' => 'received',
            'name' => 'Test Gift',
        ]);
    }

    /** @test */
    public function it_fails_if_vault_not_in_account(): void
    {
        $this->expectException(ModelNotFoundException::class);

        $user = $this->createUser();
        $otherVault = Vault::factory()->create(); // Different account
        $contact = Contact::factory()->create(['vault_id' => $otherVault->id]);

        (new CreateGift())->execute([
            'account_id' => $user->account_id,
            'vault_id' => $otherVault->id,
            'author_id' => $user->id,
            'contact_id' => $contact->id,
            'type' => 'received',
            'name' => 'Test Gift',
        ]);
    }

    /** @test */
    public function it_fails_if_author_not_vault_editor(): void
    {
        $this->expectException(NotEnoughPermissionException::class);

        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_VIEW, $vault); // VIEW only
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);

        (new CreateGift())->execute([
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'contact_id' => $contact->id,
            'type' => 'received',
            'name' => 'Test Gift',
        ]);
    }

    /** @test */
    public function it_fails_if_contact_not_in_vault(): void
    {
        $this->expectException(ModelNotFoundException::class);

        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);
        $otherVault = Vault::factory()->create(['account_id' => $user->account_id]);
        $contact = Contact::factory()->create(['vault_id' => $otherVault->id]); // Different vault

        (new CreateGift())->execute([
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'contact_id' => $contact->id,
            'type' => 'received',
            'name' => 'Test Gift',
        ]);
    }

    // ===================================================================
    // BUSINESS LOGIC TESTS (9 tests)
    // ===================================================================

    /** @test */
    public function it_creates_received_gift_successfully(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);
        
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $giver = Contact::factory()->create(['vault_id' => $vault->id]);

        $data = [
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'type' => 'received',
            'name' => 'iPhone 15',
        ];

        $gift = (new CreateGift())->execute($data);

        $this->assertInstanceOf(Gift::class, $gift);
        $this->assertEquals('received', $gift->type);
        $this->assertEquals('iPhone 15', $gift->name);
        $this->assertEquals($contact->id, $gift->contact_id);
        $this->assertEquals($giver->id, $gift->giver_contact_id);
        $this->assertEquals($contact->id, $gift->recipient_contact_id); // Auto-set for received gifts
        $this->assertFalse($gift->is_an_idea);
        $this->assertFalse($gift->thank_you_sent);

        $this->assertDatabaseHas('gifts', [
            'id' => $gift->id,
            'contact_id' => $contact->id,
            'type' => 'received',
            'name' => 'iPhone 15',
        ]);
    }

    /** @test */
    public function it_creates_given_gift_successfully(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);
        
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $recipient = Contact::factory()->create(['vault_id' => $vault->id]);

        $data = [
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'contact_id' => $contact->id,
            'recipient_contact_id' => $recipient->id,
            'type' => 'given',
            'name' => 'Birthday Cake',
        ];

        $gift = (new CreateGift())->execute($data);

        $this->assertInstanceOf(Gift::class, $gift);
        $this->assertEquals('given', $gift->type);
        $this->assertEquals('Birthday Cake', $gift->name);
        $this->assertEquals($contact->id, $gift->contact_id);
        $this->assertNull($gift->giver_contact_id); // Not set for given gifts
        $this->assertEquals($recipient->id, $gift->recipient_contact_id);

        $this->assertDatabaseHas('gifts', [
            'id' => $gift->id,
            'contact_id' => $contact->id,
            'type' => 'given',
            'name' => 'Birthday Cake',
        ]);
    }

    /** @test */
    public function it_fails_if_received_gift_missing_giver(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Given by contact is required for received gifts');

        (new CreateGift())->execute([
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'contact_id' => $contact->id,
            'type' => 'received',
            'name' => 'Test Gift',
            // Missing giver_contact_id
        ]);
    }

    /** @test */
    public function it_fails_if_given_gift_missing_recipient(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Given to contact is required for given gifts');

        (new CreateGift())->execute([
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'contact_id' => $contact->id,
            'type' => 'given',
            'name' => 'Test Gift',
            // Missing recipient_contact_id
        ]);
    }

    /** @test */
    public function it_fails_if_giver_not_in_same_vault(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);
        $otherVault = Vault::factory()->create(['account_id' => $user->account_id]);
        
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $giver = Contact::factory()->create(['vault_id' => $otherVault->id]); // Different vault

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Giver must be in the same vault');

        (new CreateGift())->execute([
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'type' => 'received',
            'name' => 'Test Gift',
        ]);
    }

    /** @test */
    public function it_fails_if_recipient_not_in_same_vault(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);
        $otherVault = Vault::factory()->create(['account_id' => $user->account_id]);
        
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $recipient = Contact::factory()->create(['vault_id' => $otherVault->id]); // Different vault

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Recipient must be in the same vault');

        (new CreateGift())->execute([
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'contact_id' => $contact->id,
            'recipient_contact_id' => $recipient->id,
            'type' => 'given',
            'name' => 'Test Gift',
        ]);
    }

    /** @test */
    public function it_fails_if_giver_equals_recipient(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);
        
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $sameContact = Contact::factory()->create(['vault_id' => $vault->id]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Giver and recipient cannot be the same contact');

        (new CreateGift())->execute([
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'contact_id' => $contact->id,
            'giver_contact_id' => $sameContact->id,
            'recipient_contact_id' => $sameContact->id, // Same as giver
            'type' => 'received',
            'name' => 'Test Gift',
        ]);
    }

    /** @test */
    public function it_updates_contact_timestamp(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);
        
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $giver = Contact::factory()->create(['vault_id' => $vault->id]);
        
        $originalTimestamp = $contact->updated_at;

        // Wait a second to ensure timestamp changes
        sleep(1);

        $data = [
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'type' => 'received',
            'name' => 'Test Gift',
        ];

        (new CreateGift())->execute($data);

        $contact->refresh();
        $this->assertNotEquals($originalTimestamp, $contact->updated_at);
    }

    /** @test */
    public function it_creates_gift_with_all_optional_fields(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);
        
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $giver = Contact::factory()->create(['vault_id' => $vault->id]);
        $lifeEvent = LifeEvent::factory()->create(['timeline_event_id' => TimelineEvent::factory()->create(['vault_id' => $vault->id])->id]);
        $giftOccasion = GiftOccasion::factory()->create(['account_id' => $user->account_id]);
        $giftState = GiftState::factory()->create(['account_id' => $user->account_id]);
        $currency = Currency::factory()->create();

        $data = [
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'life_event_id' => $lifeEvent->id,
            'gift_occasion_id' => $giftOccasion->id,
            'gift_state_id' => $giftState->id,
            'type' => 'received',
            'name' => 'Luxury Watch',
            'description' => 'A beautiful Rolex watch',
            'estimated_price' => 50000, // $500.00
            'currency_id' => $currency->id,
            'received_at' => '2024-12-25',
            'photo_url' => 'https://example.com/photo.jpg',
            'is_an_idea' => true,
            'url' => 'https://example.com/product',
        ];

        $gift = (new CreateGift())->execute($data);

        $this->assertInstanceOf(Gift::class, $gift);
        $this->assertEquals('Luxury Watch', $gift->name);
        $this->assertEquals('A beautiful Rolex watch', $gift->description);
        $this->assertEquals(50000, $gift->estimated_price);
        $this->assertEquals($currency->id, $gift->currency_id);
        $this->assertEquals($lifeEvent->id, $gift->life_event_id);
        $this->assertEquals($giftOccasion->id, $gift->gift_occasion_id);
        $this->assertEquals($giftState->id, $gift->gift_state_id);
        $this->assertTrue($gift->is_an_idea);
        $this->assertEquals('https://example.com/photo.jpg', $gift->photo_url);
        $this->assertEquals('https://example.com/product', $gift->url);
    }
}
