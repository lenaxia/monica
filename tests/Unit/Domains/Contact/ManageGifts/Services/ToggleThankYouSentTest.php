<?php

namespace Tests\Unit\Domains\Contact\ManageGifts\Services;

use App\Domains\Contact\ManageGifts\Services\ToggleThankYouSent;
use App\Exceptions\NotEnoughPermissionException;
use App\Models\Contact;
use App\Models\Gift;
use App\Models\User;
use App\Models\Vault;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ToggleThankYouSentTest extends TestCase
{
    use DatabaseTransactions;

    // ===================================================================
    // VALIDATION TESTS (3 tests)
    // ===================================================================

    /** @test */
    public function it_validates_required_fields(): void
    {
        $this->expectException(ValidationException::class);
        
        (new ToggleThankYouSent())->execute([]);
    }

    /** @test */
    public function it_validates_gift_id_exists(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);

        $this->expectException(ValidationException::class);

        (new ToggleThankYouSent())->execute([
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'gift_id' => 9999999, // Non-existent gift
        ]);
    }

    /** @test */
    public function it_fails_if_gift_is_given_type(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);
        
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'given', // Given gifts can't have thank you notes
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Thank you notes only apply to received gifts');

        (new ToggleThankYouSent())->execute([
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'gift_id' => $gift->id,
        ]);
    }

    // ===================================================================
    // PERMISSION TESTS (3 tests)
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
        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'received',
        ]);

        (new ToggleThankYouSent())->execute([
            'account_id' => $otherAccount->id, // Different account
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'gift_id' => $gift->id,
        ]);
    }

    /** @test */
    public function it_fails_if_vault_not_in_account(): void
    {
        $this->expectException(ModelNotFoundException::class);

        $user = $this->createUser();
        $otherVault = Vault::factory()->create(); // Different account
        
        $contact = Contact::factory()->create(['vault_id' => $otherVault->id]);
        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'received',
        ]);

        (new ToggleThankYouSent())->execute([
            'account_id' => $user->account_id,
            'vault_id' => $otherVault->id,
            'author_id' => $user->id,
            'gift_id' => $gift->id,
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
        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'received',
        ]);

        (new ToggleThankYouSent())->execute([
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'gift_id' => $gift->id,
        ]);
    }

    // ===================================================================
    // BUSINESS LOGIC TESTS (5 tests)
    // ===================================================================

    /** @test */
    public function it_marks_thank_you_as_sent(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);
        
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'received',
            'thank_you_sent' => false,
            'thank_you_sent_at' => null,
        ]);

        $data = [
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'gift_id' => $gift->id,
        ];

        $result = (new ToggleThankYouSent())->execute($data);

        $this->assertInstanceOf(Gift::class, $result);
        $this->assertTrue($result->thank_you_sent);
        $this->assertNotNull($result->thank_you_sent_at);
        $this->assertEquals(Carbon::now()->toDateString(), $result->thank_you_sent_at->toDateString());
        
        $this->assertDatabaseHas('gifts', [
            'id' => $gift->id,
            'thank_you_sent' => true,
        ]);
        
        $gift->refresh();
        $this->assertEquals(Carbon::now()->toDateString(), $gift->thank_you_sent_at->toDateString());
    }

    /** @test */
    public function it_unmarks_thank_you_as_sent(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);
        
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'received',
            'thank_you_sent' => true,
            'thank_you_sent_at' => '2024-12-25',
        ]);

        $data = [
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'gift_id' => $gift->id,
        ];

        $result = (new ToggleThankYouSent())->execute($data);

        $this->assertInstanceOf(Gift::class, $result);
        $this->assertFalse($result->thank_you_sent);
        $this->assertNull($result->thank_you_sent_at);
        
        $this->assertDatabaseHas('gifts', [
            'id' => $gift->id,
            'thank_you_sent' => false,
            'thank_you_sent_at' => null,
        ]);
    }

    /** @test */
    public function it_saves_thank_you_note(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);
        
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'received',
            'thank_you_sent' => false,
            'thank_you_sent_at' => null,
            'thank_you_note' => null,
        ]);

        $data = [
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'gift_id' => $gift->id,
            'thank_you_note' => 'Sent a handwritten card with flowers',
        ];

        $result = (new ToggleThankYouSent())->execute($data);

        $this->assertInstanceOf(Gift::class, $result);
        $this->assertTrue($result->thank_you_sent);
        $this->assertEquals('Sent a handwritten card with flowers', $result->thank_you_note);
        
        $this->assertDatabaseHas('gifts', [
            'id' => $gift->id,
            'thank_you_sent' => true,
            'thank_you_note' => 'Sent a handwritten card with flowers',
        ]);
    }

    /** @test */
    public function it_updates_contact_timestamp(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);
        
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'received',
            'thank_you_sent' => false,
        ]);
        
        $originalTimestamp = $contact->updated_at;

        // Wait a second to ensure timestamp changes
        sleep(1);

        $data = [
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'gift_id' => $gift->id,
        ];

        (new ToggleThankYouSent())->execute($data);

        $contact->refresh();
        $this->assertNotEquals($originalTimestamp, $contact->updated_at);
    }

    /** @test */
    public function it_fails_if_gift_not_in_vault(): void
    {
        $this->expectException(NotEnoughPermissionException::class);

        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $vault = $this->setPermissionInVault($user, Vault::PERMISSION_EDIT, $vault);
        $otherVault = Vault::factory()->create(['account_id' => $user->account_id]);
        
        $contact = Contact::factory()->create(['vault_id' => $otherVault->id]); // Different vault
        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'received',
        ]);

        (new ToggleThankYouSent())->execute([
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'gift_id' => $gift->id,
        ]);
    }
}
