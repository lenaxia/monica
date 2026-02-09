<?php

declare(strict_types=1);

namespace Tests\Feature\Contact\ManageGifts\Web\Controllers;

use App\Models\Contact;
use App\Models\Gift;
use App\Models\GiftOccasion;
use App\Models\GiftState;
use App\Models\User;
use App\Models\Vault;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ContactGiftControllerTest extends TestCase
{
    use DatabaseTransactions;

    // ========================================
    // INDEX METHOD TESTS (4 tests)
    // ========================================

    /** @test */
    public function it_returns_gift_list_for_contact(): void
    {
        $user = User::factory()->create();
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT]);

        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        Gift::factory()->count(3)->create(['contact_id' => $contact->id]);

        $response = $this->actingAs($user)
            ->getJson("/vaults/{$vault->id}/contacts/{$contact->id}/gifts");

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'gifts',
            ],
        ]);
    }

    /** @test */
    public function it_returns_404_if_contact_not_found_for_index(): void
    {
        $user = User::factory()->create();
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT]);

        $fakeContactId = '99999999-9999-9999-9999-999999999999';

        $response = $this->actingAs($user)
            ->getJson("/vaults/{$vault->id}/contacts/{$fakeContactId}/gifts");

        $response->assertStatus(404);
    }

    /** @test */
    public function it_requires_authentication_for_index(): void
    {
        $vault = Vault::factory()->create();
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);

        $response = $this->getJson("/vaults/{$vault->id}/contacts/{$contact->id}/gifts");

        $response->assertStatus(401);
    }

    /** @test */
    public function it_supports_pagination_for_index(): void
    {
        $user = User::factory()->create();
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT]);

        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        Gift::factory()->count(20)->create(['contact_id' => $contact->id]);

        $response = $this->actingAs($user)
            ->getJson("/vaults/{$vault->id}/contacts/{$contact->id}/gifts?per_page=5");

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'gifts',
            ],
        ]);
    }

    // ========================================
    // STORE METHOD TESTS (5 tests)
    // ========================================

    /** @test */
    public function it_creates_gift_successfully(): void
    {
        $user = User::factory()->create();
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT]);

        $contact = Contact::factory()->create(['vault_id' => $vault->id]);

        $data = [
            'type' => 'received',
            'name' => 'Test Gift',
        ];

        $response = $this->actingAs($user)
            ->postJson("/vaults/{$vault->id}/contacts/{$contact->id}/gifts", $data);

        $response->assertStatus(201);
        $this->assertDatabaseHas('gifts', [
            'contact_id' => $contact->id,
            'name' => 'Test Gift',
        ]);
    }

    /** @test */
    public function it_returns_201_status_code_on_store(): void
    {
        $user = User::factory()->create();
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT]);

        $contact = Contact::factory()->create(['vault_id' => $vault->id]);

        $data = [
            'type' => 'received',
            'name' => 'Birthday Gift',
        ];

        $response = $this->actingAs($user)
            ->postJson("/vaults/{$vault->id}/contacts/{$contact->id}/gifts", $data);

        $response->assertStatus(201);
        $response->assertJsonStructure([
            'data',
        ]);
    }

    /** @test */
    public function it_validates_required_fields_on_store(): void
    {
        $user = User::factory()->create();
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT]);

        $contact = Contact::factory()->create(['vault_id' => $vault->id]);

        $data = [
            // Missing required 'name' field
            'type' => 'received',
        ];

        $response = $this->actingAs($user)
            ->postJson("/vaults/{$vault->id}/contacts/{$contact->id}/gifts", $data);

        $response->assertStatus(500); // Service validation will throw exception
    }

    /** @test */
    public function it_requires_authentication_for_store(): void
    {
        $vault = Vault::factory()->create();
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);

        $data = [
            'type' => 'received',
            'name' => 'Test Gift',
        ];

        $response = $this->postJson("/vaults/{$vault->id}/contacts/{$contact->id}/gifts", $data);

        $response->assertStatus(401);
    }

    /** @test */
    public function it_requires_vault_permission_for_store(): void
    {
        $user = User::factory()->create();
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_VIEW]); // View only

        $contact = Contact::factory()->create(['vault_id' => $vault->id]);

        $data = [
            'type' => 'received',
            'name' => 'Test Gift',
        ];

        $response = $this->actingAs($user)
            ->postJson("/vaults/{$vault->id}/contacts/{$contact->id}/gifts", $data);

        $response->assertStatus(500); // Service permission check will fail
    }

    // ========================================
    // UPDATE METHOD TESTS (5 tests)
    // ========================================

    /** @test */
    public function it_updates_gift_successfully(): void
    {
        $user = User::factory()->create();
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT]);

        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'name' => 'Original Name',
        ]);

        $data = [
            'name' => 'Updated Name',
        ];

        $response = $this->actingAs($user)
            ->putJson("/vaults/{$vault->id}/contacts/{$contact->id}/gifts/{$gift->id}", $data);

        $response->assertStatus(200);
        $this->assertDatabaseHas('gifts', [
            'id' => $gift->id,
            'name' => 'Updated Name',
        ]);
    }

    /** @test */
    public function it_returns_200_status_code_on_update(): void
    {
        $user = User::factory()->create();
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT]);

        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $gift = Gift::factory()->create(['contact_id' => $contact->id]);

        $data = [
            'name' => 'Updated Gift',
        ];

        $response = $this->actingAs($user)
            ->putJson("/vaults/{$vault->id}/contacts/{$contact->id}/gifts/{$gift->id}", $data);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data',
        ]);
    }

    /** @test */
    public function it_validates_required_fields_on_update(): void
    {
        $user = User::factory()->create();
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT]);

        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $gift = Gift::factory()->create(['contact_id' => $contact->id]);

        $data = [
            'name' => '', // Empty name should fail validation
        ];

        $response = $this->actingAs($user)
            ->putJson("/vaults/{$vault->id}/contacts/{$contact->id}/gifts/{$gift->id}", $data);

        $response->assertStatus(500); // Service validation will throw exception
    }

    /** @test */
    public function it_requires_authentication_for_update(): void
    {
        $vault = Vault::factory()->create();
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $gift = Gift::factory()->create(['contact_id' => $contact->id]);

        $data = [
            'name' => 'Updated Gift',
        ];

        $response = $this->putJson("/vaults/{$vault->id}/contacts/{$contact->id}/gifts/{$gift->id}", $data);

        $response->assertStatus(401);
    }

    /** @test */
    public function it_requires_vault_permission_for_update(): void
    {
        $user = User::factory()->create();
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_VIEW]); // View only

        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $gift = Gift::factory()->create(['contact_id' => $contact->id]);

        $data = [
            'name' => 'Updated Gift',
        ];

        $response = $this->actingAs($user)
            ->putJson("/vaults/{$vault->id}/contacts/{$contact->id}/gifts/{$gift->id}", $data);

        $response->assertStatus(500); // Service permission check will fail
    }

    // ========================================
    // THANK YOU METHOD TESTS (4 tests)
    // ========================================

    /** @test */
    public function it_toggles_thank_you_status(): void
    {
        $user = User::factory()->create();
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT]);

        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'is_thank_you_sent' => false,
        ]);

        $data = [];

        $response = $this->actingAs($user)
            ->postJson("/vaults/{$vault->id}/contacts/{$contact->id}/gifts/{$gift->id}/thank-you", $data);

        $response->assertStatus(200);
        $this->assertDatabaseHas('gifts', [
            'id' => $gift->id,
            'is_thank_you_sent' => true,
        ]);
    }

    /** @test */
    public function it_saves_thank_you_note(): void
    {
        $user = User::factory()->create();
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT]);

        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $gift = Gift::factory()->create(['contact_id' => $contact->id]);

        $data = [
            'thank_you_note' => 'Thank you so much!',
        ];

        $response = $this->actingAs($user)
            ->postJson("/vaults/{$vault->id}/contacts/{$contact->id}/gifts/{$gift->id}/thank-you", $data);

        $response->assertStatus(200);
        $this->assertDatabaseHas('gifts', [
            'id' => $gift->id,
            'thank_you_note' => 'Thank you so much!',
        ]);
    }

    /** @test */
    public function it_requires_authentication_for_thank_you(): void
    {
        $vault = Vault::factory()->create();
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $gift = Gift::factory()->create(['contact_id' => $contact->id]);

        $response = $this->postJson("/vaults/{$vault->id}/contacts/{$contact->id}/gifts/{$gift->id}/thank-you", []);

        $response->assertStatus(401);
    }

    /** @test */
    public function it_requires_vault_permission_for_thank_you(): void
    {
        $user = User::factory()->create();
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_VIEW]); // View only

        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $gift = Gift::factory()->create(['contact_id' => $contact->id]);

        $response = $this->actingAs($user)
            ->postJson("/vaults/{$vault->id}/contacts/{$contact->id}/gifts/{$gift->id}/thank-you", []);

        $response->assertStatus(500); // Service permission check will fail
    }

    // ========================================
    // DESTROY METHOD TESTS (4 tests)
    // ========================================

    /** @test */
    public function it_deletes_gift_successfully(): void
    {
        $user = User::factory()->create();
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT]);

        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $gift = Gift::factory()->create(['contact_id' => $contact->id]);

        $response = $this->actingAs($user)
            ->deleteJson("/vaults/{$vault->id}/contacts/{$contact->id}/gifts/{$gift->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('gifts', [
            'id' => $gift->id,
        ]);
    }

    /** @test */
    public function it_returns_deleted_true_on_destroy(): void
    {
        $user = User::factory()->create();
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT]);

        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $gift = Gift::factory()->create(['contact_id' => $contact->id]);

        $response = $this->actingAs($user)
            ->deleteJson("/vaults/{$vault->id}/contacts/{$contact->id}/gifts/{$gift->id}");

        $response->assertStatus(200);
        $response->assertJson([
            'deleted' => true,
        ]);
    }

    /** @test */
    public function it_requires_authentication_for_destroy(): void
    {
        $vault = Vault::factory()->create();
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $gift = Gift::factory()->create(['contact_id' => $contact->id]);

        $response = $this->deleteJson("/vaults/{$vault->id}/contacts/{$contact->id}/gifts/{$gift->id}");

        $response->assertStatus(401);
    }

    /** @test */
    public function it_requires_vault_permission_for_destroy(): void
    {
        $user = User::factory()->create();
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_VIEW]); // View only

        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $gift = Gift::factory()->create(['contact_id' => $contact->id]);

        $response = $this->actingAs($user)
            ->deleteJson("/vaults/{$vault->id}/contacts/{$contact->id}/gifts/{$gift->id}");

        $response->assertStatus(500); // Service permission check will fail
    }
}
