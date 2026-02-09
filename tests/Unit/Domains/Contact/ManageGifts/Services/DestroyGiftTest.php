<?php

namespace Tests\Unit\Domains\Contact\ManageGifts\Services;

use App\Domains\Contact\ManageGifts\Services\DestroyGift;
use App\Exceptions\NotEnoughPermissionException;
use App\Models\Contact;
use App\Models\Gift;
use App\Models\User;
use App\Models\Vault;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DestroyGiftTest extends TestCase
{
    use DatabaseTransactions;

    // ===================================================================
    // TEST 1: HAPPY PATH - DELETES GIFT SUCCESSFULLY
    // ===================================================================

    /** @test */
    public function it_deletes_gift_successfully(): void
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

        $giftId = $gift->id;

        $data = [
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'gift_id' => $gift->id,
        ];

        $result = (new DestroyGift())->execute($data);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('gifts', [
            'id' => $giftId,
        ]);
    }

    // ===================================================================
    // TEST 2: VALIDATION - REQUIRED FIELDS
    // ===================================================================

    /** @test */
    public function it_validates_required_fields(): void
    {
        $this->expectException(ValidationException::class);
        
        (new DestroyGift())->execute([]);
    }

    // ===================================================================
    // TEST 3: PERMISSION - AUTHOR NOT IN ACCOUNT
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

        (new DestroyGift())->execute([
            'account_id' => $otherAccount->id, // Different account
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'gift_id' => $gift->id,
        ]);
    }

    // ===================================================================
    // TEST 4: PERMISSION - VAULT NOT IN ACCOUNT
    // ===================================================================

    /** @test */
    public function it_fails_if_vault_not_in_account(): void
    {
        $this->expectException(ModelNotFoundException::class);

        $user = $this->createUser();
        $otherVault = Vault::factory()->create(); // Different account
        
        $contact = Contact::factory()->create(['vault_id' => $otherVault->id]);
        $gift = Gift::factory()->create(['contact_id' => $contact->id]);

        (new DestroyGift())->execute([
            'account_id' => $user->account_id,
            'vault_id' => $otherVault->id,
            'author_id' => $user->id,
            'gift_id' => $gift->id,
        ]);
    }

    // ===================================================================
    // TEST 5: PERMISSION - AUTHOR NOT VAULT EDITOR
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

        (new DestroyGift())->execute([
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'gift_id' => $gift->id,
        ]);
    }

    // ===================================================================
    // TEST 6: PERMISSION - GIFT NOT IN VAULT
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

        (new DestroyGift())->execute([
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'gift_id' => $gift->id,
        ]);
    }

    // ===================================================================
    // TEST 7: BUSINESS LOGIC - UPDATES CONTACT TIMESTAMP AFTER DELETION
    // ===================================================================

    /** @test */
    public function it_updates_contact_timestamp_after_deletion(): void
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
        ];

        (new DestroyGift())->execute($data);

        $contact->refresh();
        $this->assertNotEquals($originalTimestamp, $contact->updated_at);
    }
}
