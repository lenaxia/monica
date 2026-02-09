<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Domains\Contact\ManageGifts\Services\CreateGift;
use App\Domains\Contact\ManageGifts\Services\DestroyGift;
use App\Domains\Contact\ManageGifts\Services\UpdateGift;
use App\Models\Account;
use App\Models\Contact;
use App\Models\Currency;
use App\Models\Gift;
use App\Models\GiftOccasion;
use App\Models\GiftState;
use App\Models\LifeEvent;
use App\Models\TimelineEvent;
use App\Models\User;
use App\Models\Vault;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GiftTrackingWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Test #1: Complete gift tracking workflow (create → edit → thank you → delete)
     * 
     * @test
     */
    public function it_completes_full_gift_tracking_workflow(): void
    {
        // Setup
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $giver = Contact::factory()->create(['vault_id' => $vault->id, 'first_name' => 'John', 'last_name' => 'Doe']);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $occasion = GiftOccasion::factory()->create(['account_id' => $account->id, 'label' => 'Birthday']);
        $state = GiftState::factory()->create(['account_id' => $account->id, 'label' => 'Received']);
        $currency = Currency::factory()->create(['code' => 'USD']);

        // Step 1: Create gift
        $gift = (new CreateGift())->execute([
            'account_id' => $account->id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'type' => 'received',
            'name' => 'iPhone 15 Pro',
            'description' => 'Latest model',
            'estimated_price' => 120000, // $1200.00
            'currency_id' => $currency->id,
            'gift_occasion_id' => $occasion->id,
            'gift_state_id' => $state->id,
            'received_at' => '2024-12-25',
        ]);

        $this->assertInstanceOf(Gift::class, $gift);
        $this->assertEquals('iPhone 15 Pro', $gift->name);
        $this->assertFalse($gift->thank_you_sent);
        $this->assertDatabaseHas('gifts', [
            'id' => $gift->id,
            'contact_id' => $contact->id,
            'type' => 'received',
        ]);

        // Step 2: Edit gift details
        $updatedGift = (new UpdateGift())->execute([
            'account_id' => $account->id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'gift_id' => $gift->id,
            'giver_contact_id' => $giver->id,
            'name' => 'iPhone 15 Pro Max',
            'description' => 'Latest model - upgraded to Max',
            'estimated_price' => 140000, // $1400.00
            'currency_id' => $currency->id,
            'gift_occasion_id' => $occasion->id,
            'gift_state_id' => $state->id,
            'received_at' => '2024-12-25',
        ]);

        $this->assertEquals('iPhone 15 Pro Max', $updatedGift->name);
        $this->assertEquals(140000, $updatedGift->estimated_price);

        // Step 3: Mark thank you as sent
        $gift->refresh();
        $gift->thank_you_sent = true;
        $gift->thank_you_sent_at = now();
        $gift->thank_you_note = 'Thank you for the amazing gift!';
        $gift->save();

        $gift->refresh();
        $this->assertTrue($gift->thank_you_sent);
        $this->assertNotNull($gift->thank_you_sent_at);
        $this->assertEquals('Thank you for the amazing gift!', $gift->thank_you_note);

        // Step 4: Delete gift
        (new DestroyGift())->execute([
            'account_id' => $account->id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'gift_id' => $gift->id,
        ]);

        $this->assertDatabaseMissing('gifts', [
            'id' => $gift->id,
        ]);
    }

    /**
     * Test #2: Gift with life event appears on event page
     * 
     * @test
     */
    public function it_associates_gift_with_life_event(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $giver = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        // Create life event
        $timelineEvent = TimelineEvent::factory()->create(['vault_id' => $vault->id, 'label' => 'Birthday Party']);
        $lifeEvent = LifeEvent::factory()->create([
            'timeline_event_id' => $timelineEvent->id,
            'summary' => '30th Birthday',
        ]);

        // Create gift linked to life event
        $gift = (new CreateGift())->execute([
            'account_id' => $account->id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'life_event_id' => $lifeEvent->id,
            'type' => 'received',
            'name' => 'Birthday Gift',
        ]);

        $this->assertEquals($lifeEvent->id, $gift->life_event_id);
        
        // Verify gift can be accessed through life event
        $gift->refresh();
        $this->assertNotNull($gift->lifeEvent);
        $this->assertEquals('30th Birthday', $gift->lifeEvent->summary);
        
        // Verify life event has the gift
        $lifeEvent->refresh();
        $relatedGifts = Gift::where('life_event_id', $lifeEvent->id)->get();
        $this->assertCount(1, $relatedGifts);
        $this->assertEquals('Birthday Gift', $relatedGifts->first()->name);
    }

    /**
     * Test #3: Deleting contact cascades to gifts
     * 
     * @test
     */
    public function it_cascades_delete_from_contact_to_gifts(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $giver = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        // Create multiple gifts for the contact
        $gift1 = Gift::factory()->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'recipient_contact_id' => $contact->id,
            'type' => 'received',
        ]);

        $gift2 = Gift::factory()->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'recipient_contact_id' => $contact->id,
            'type' => 'received',
        ]);

        $this->assertDatabaseHas('gifts', ['id' => $gift1->id]);
        $this->assertDatabaseHas('gifts', ['id' => $gift2->id]);

        // Force delete the contact (bypass soft deletes to trigger cascade)
        $contact->forceDelete();

        // Verify all gifts are deleted
        $this->assertDatabaseMissing('gifts', ['id' => $gift1->id]);
        $this->assertDatabaseMissing('gifts', ['id' => $gift2->id]);
    }

    /**
     * Test #4: Deleting giver sets giver_contact_id to NULL
     * 
     * @test
     */
    public function it_nullifies_giver_when_giver_contact_deleted(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $giver = Contact::factory()->create(['vault_id' => $vault->id, 'first_name' => 'Giver']);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'recipient_contact_id' => $contact->id,
            'type' => 'received',
        ]);

        $this->assertEquals($giver->id, $gift->giver_contact_id);

        // Force delete the giver contact (bypass soft deletes to trigger cascade)
        $giver->forceDelete();

        // Verify giver_contact_id is set to NULL but gift still exists
        $gift->refresh();
        $this->assertNull($gift->giver_contact_id);
        $this->assertDatabaseHas('gifts', [
            'id' => $gift->id,
            'contact_id' => $contact->id,
            'giver_contact_id' => null,
        ]);
    }

    /**
     * Test #5: Deleting life event sets life_event_id to NULL
     * 
     * @test
     */
    public function it_nullifies_life_event_when_life_event_deleted(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $giver = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $timelineEvent = TimelineEvent::factory()->create(['vault_id' => $vault->id]);
        $lifeEvent = LifeEvent::factory()->create(['timeline_event_id' => $timelineEvent->id]);

        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'life_event_id' => $lifeEvent->id,
            'type' => 'received',
        ]);

        $this->assertEquals($lifeEvent->id, $gift->life_event_id);

        // Delete the life event
        $lifeEvent->delete();

        // Verify life_event_id is set to NULL but gift still exists
        $gift->refresh();
        $this->assertNull($gift->life_event_id);
        $this->assertDatabaseHas('gifts', [
            'id' => $gift->id,
            'life_event_id' => null,
        ]);
    }

    /**
     * Test #6: Multiple gifts from same giver
     * 
     * @test
     */
    public function it_tracks_multiple_gifts_from_same_giver(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $giver = Contact::factory()->create(['vault_id' => $vault->id, 'first_name' => 'Generous', 'last_name' => 'Friend']);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        // Create multiple gifts from the same giver
        $gift1 = (new CreateGift())->execute([
            'account_id' => $account->id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'type' => 'received',
            'name' => 'Birthday Gift 2023',
            'received_at' => '2023-01-15',
        ]);

        $gift2 = (new CreateGift())->execute([
            'account_id' => $account->id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'type' => 'received',
            'name' => 'Christmas Gift 2023',
            'received_at' => '2023-12-25',
        ]);

        $gift3 = (new CreateGift())->execute([
            'account_id' => $account->id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'type' => 'received',
            'name' => 'Birthday Gift 2024',
            'received_at' => '2024-01-15',
        ]);

        // Verify all gifts are from the same giver
        $giftsFromGiver = Gift::where('giver_contact_id', $giver->id)->get();
        $this->assertCount(3, $giftsFromGiver);

        // Verify each gift is distinct
        $names = $giftsFromGiver->pluck('name')->toArray();
        $this->assertContains('Birthday Gift 2023', $names);
        $this->assertContains('Christmas Gift 2023', $names);
        $this->assertContains('Birthday Gift 2024', $names);
    }

    /**
     * Test #7: Pending thank you count is accurate
     * 
     * @test
     */
    public function it_accurately_tracks_pending_thank_you_count(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $giver = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        // Create received gifts with various thank you statuses
        Gift::factory()->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'type' => 'received',
            'thank_you_sent' => false,
        ]);

        Gift::factory()->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'type' => 'received',
            'thank_you_sent' => false,
        ]);

        Gift::factory()->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'type' => 'received',
            'thank_you_sent' => true,
            'thank_you_sent_at' => now(),
        ]);

        // Create given gift (should not count)
        $recipient = Contact::factory()->create(['vault_id' => $vault->id]);
        Gift::factory()->create([
            'contact_id' => $contact->id,
            'recipient_contact_id' => $recipient->id,
            'type' => 'given',
        ]);

        // Count pending thank you notes
        $pendingCount = Gift::where('contact_id', $contact->id)
            ->pendingThankYou()
            ->count();

        $this->assertEquals(2, $pendingCount);

        // Verify scope works correctly
        $receivedGifts = Gift::where('contact_id', $contact->id)
            ->received()
            ->count();
        $this->assertEquals(3, $receivedGifts);

        $sentThankYous = Gift::where('contact_id', $contact->id)
            ->where('type', 'received')
            ->where('thank_you_sent', true)
            ->count();
        $this->assertEquals(1, $sentThankYous);
    }

    /**
     * Test #8: Vault isolation is maintained
     * 
     * @test
     */
    public function it_maintains_vault_isolation_for_gifts(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        // Create two separate vaults
        $vault1 = Vault::factory()->create(['account_id' => $account->id, 'name' => 'Vault 1']);
        $vault2 = Vault::factory()->create(['account_id' => $account->id, 'name' => 'Vault 2']);

        $contact1 = Contact::factory()->create(['vault_id' => $vault1->id]);
        $contact2 = Contact::factory()->create(['vault_id' => $vault2->id]);

        $giver1 = Contact::factory()->create(['vault_id' => $vault1->id]);
        $giver2 = Contact::factory()->create(['vault_id' => $vault2->id]);

        $vault1->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact1->id]);
        $vault2->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact2->id]);

        // Create gifts in vault1
        $gift1 = Gift::factory()->create([
            'contact_id' => $contact1->id,
            'giver_contact_id' => $giver1->id,
            'type' => 'received',
            'name' => 'Gift in Vault 1',
        ]);

        // Create gifts in vault2
        $gift2 = Gift::factory()->create([
            'contact_id' => $contact2->id,
            'giver_contact_id' => $giver2->id,
            'type' => 'received',
            'name' => 'Gift in Vault 2',
        ]);

        // Verify gifts are isolated by vault
        $vault1Gifts = Gift::whereHas('contact', function ($query) use ($vault1) {
            $query->where('vault_id', $vault1->id);
        })->get();

        $vault2Gifts = Gift::whereHas('contact', function ($query) use ($vault2) {
            $query->where('vault_id', $vault2->id);
        })->get();

        $this->assertCount(1, $vault1Gifts);
        $this->assertCount(1, $vault2Gifts);
        $this->assertEquals('Gift in Vault 1', $vault1Gifts->first()->name);
        $this->assertEquals('Gift in Vault 2', $vault2Gifts->first()->name);

        // Verify cross-vault access prevention
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Giver must be in the same vault');

        // Try to create gift with giver from different vault
        (new CreateGift())->execute([
            'account_id' => $account->id,
            'vault_id' => $vault1->id,
            'author_id' => $user->id,
            'contact_id' => $contact1->id,
            'giver_contact_id' => $giver2->id, // From vault2!
            'type' => 'received',
            'name' => 'Cross-vault gift',
        ]);
    }

    /**
     * Test #9: Gift occasions are account-scoped
     * 
     * @test
     */
    public function it_scopes_gift_occasions_to_account(): void
    {
        $user1 = User::factory()->create();
        $account1 = Account::factory()->create();
        $user1->account_id = $account1->id;
        $user1->save();

        $user2 = User::factory()->create();
        $account2 = Account::factory()->create();
        $user2->account_id = $account2->id;
        $user2->save();

        // Create occasions for each account
        $occasion1 = GiftOccasion::factory()->create([
            'account_id' => $account1->id,
            'label' => 'Account 1 Birthday',
        ]);

        $occasion2 = GiftOccasion::factory()->create([
            'account_id' => $account2->id,
            'label' => 'Account 2 Anniversary',
        ]);

        // Verify occasions are scoped by account
        $account1Occasions = GiftOccasion::where('account_id', $account1->id)->get();
        $account2Occasions = GiftOccasion::where('account_id', $account2->id)->get();

        $this->assertCount(1, $account1Occasions);
        $this->assertCount(1, $account2Occasions);
        $this->assertEquals('Account 1 Birthday', $account1Occasions->first()->label);
        $this->assertEquals('Account 2 Anniversary', $account2Occasions->first()->label);

        // Create gifts with account-specific occasions
        $vault1 = Vault::factory()->create(['account_id' => $account1->id]);
        $contact1 = Contact::factory()->create(['vault_id' => $vault1->id]);
        $giver1 = Contact::factory()->create(['vault_id' => $vault1->id]);
        $vault1->users()->attach($user1, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact1->id]);

        $gift = (new CreateGift())->execute([
            'account_id' => $account1->id,
            'vault_id' => $vault1->id,
            'author_id' => $user1->id,
            'contact_id' => $contact1->id,
            'giver_contact_id' => $giver1->id,
            'gift_occasion_id' => $occasion1->id,
            'type' => 'received',
            'name' => 'Test Gift',
        ]);

        $this->assertEquals($occasion1->id, $gift->gift_occasion_id);
        $this->assertEquals('Account 1 Birthday', $gift->giftOccasion->label);
    }

    /**
     * Test #10: Eager loading prevents N+1 queries
     * 
     * @test
     */
    public function it_prevents_n_plus_one_queries_with_eager_loading(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        // Create multiple gifts with relationships
        for ($i = 1; $i <= 5; $i++) {
            $giver = Contact::factory()->create(['vault_id' => $vault->id]);
            $occasion = GiftOccasion::factory()->create(['account_id' => $account->id]);
            $state = GiftState::factory()->create(['account_id' => $account->id]);
            $currency = Currency::factory()->create();

            Gift::factory()->create([
                'contact_id' => $contact->id,
                'giver_contact_id' => $giver->id,
                'gift_occasion_id' => $occasion->id,
                'gift_state_id' => $state->id,
                'currency_id' => $currency->id,
                'type' => 'received',
                'name' => "Gift {$i}",
            ]);
        }

        // Test without eager loading (should have more queries)
        DB::connection('testing')->enableQueryLog();
        $giftsWithoutEager = Gift::where('contact_id', $contact->id)->get();
        foreach ($giftsWithoutEager as $gift) {
            $gift->givenBy?->name;
            $gift->giftOccasion?->label;
            $gift->giftState?->label;
            $gift->currency?->code;
        }
        $queriesWithoutEager = count(DB::connection('testing')->getQueryLog());
        DB::connection('testing')->disableQueryLog();

        // Reset query log
        DB::connection('testing')->flushQueryLog();

        // Test with eager loading (should have fewer queries)
        DB::connection('testing')->enableQueryLog();
        $giftsWithEager = Gift::where('contact_id', $contact->id)
            ->with(['givenBy', 'giftOccasion', 'giftState', 'currency'])
            ->get();
        foreach ($giftsWithEager as $gift) {
            $gift->givenBy?->name;
            $gift->giftOccasion?->label;
            $gift->giftState?->label;
            $gift->currency?->code;
        }
        $queriesWithEager = count(DB::connection('testing')->getQueryLog());
        DB::connection('testing')->disableQueryLog();

        // With eager loading, we should have significantly fewer queries
        // Without eager loading: 1 (gifts) + 5 gifts * 4 relations = 21 queries
        // With eager loading: 1 (gifts) + 4 (eager load all relations) = 5 queries
        $this->assertLessThan($queriesWithoutEager, $queriesWithEager, 
            "Expected eager loading ({$queriesWithEager}) to use fewer queries than without ({$queriesWithoutEager})");
    }

    /**
     * Test #11: Deleting recipient sets recipient_contact_id to NULL
     * 
     * @test
     */
    public function it_nullifies_recipient_when_recipient_contact_deleted(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $recipient = Contact::factory()->create(['vault_id' => $vault->id, 'first_name' => 'Recipient']);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'recipient_contact_id' => $recipient->id,
            'type' => 'given',
        ]);

        $this->assertEquals($recipient->id, $gift->recipient_contact_id);

        // Force delete the recipient contact (bypass soft deletes to trigger cascade)
        $recipient->forceDelete();

        // Verify recipient_contact_id is set to NULL but gift still exists
        $gift->refresh();
        $this->assertNull($gift->recipient_contact_id);
        $this->assertDatabaseHas('gifts', [
            'id' => $gift->id,
            'contact_id' => $contact->id,
            'recipient_contact_id' => null,
        ]);
    }

    /**
     * Test #12: scopeGiven filters given gifts correctly
     * 
     * @test
     */
    public function it_filters_given_gifts_correctly(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $giver = Contact::factory()->create(['vault_id' => $vault->id]);
        $recipient = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        // Create received gifts
        Gift::factory()->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'type' => 'received',
            'name' => 'Received Gift 1',
        ]);

        Gift::factory()->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'type' => 'received',
            'name' => 'Received Gift 2',
        ]);

        // Create given gifts
        $givenGift1 = Gift::factory()->create([
            'contact_id' => $contact->id,
            'recipient_contact_id' => $recipient->id,
            'type' => 'given',
            'name' => 'Given Gift 1',
        ]);

        $givenGift2 = Gift::factory()->create([
            'contact_id' => $contact->id,
            'recipient_contact_id' => $recipient->id,
            'type' => 'given',
            'name' => 'Given Gift 2',
        ]);

        // Test scopeGiven
        $givenGifts = Gift::where('contact_id', $contact->id)->given()->get();
        $this->assertCount(2, $givenGifts);
        $this->assertTrue($givenGifts->contains('id', $givenGift1->id));
        $this->assertTrue($givenGifts->contains('id', $givenGift2->id));

        // Verify only given gifts are returned
        foreach ($givenGifts as $gift) {
            $this->assertEquals('given', $gift->type);
        }
    }

    /**
     * Test #13: Deleting currency sets currency_id to NULL
     * 
     * @test
     */
    public function it_nullifies_currency_when_currency_deleted(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $giver = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $currency = Currency::factory()->create(['code' => 'EUR']);

        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'currency_id' => $currency->id,
            'estimated_price' => 100000,
            'type' => 'received',
        ]);

        $this->assertEquals($currency->id, $gift->currency_id);

        // Delete the currency
        $currency->delete();

        // Verify currency_id is set to NULL but gift still exists
        $gift->refresh();
        $this->assertNull($gift->currency_id);
        $this->assertDatabaseHas('gifts', [
            'id' => $gift->id,
            'currency_id' => null,
        ]);
    }

    /**
     * Test #14: Deleting gift state sets gift_state_id to NULL
     * 
     * @test
     */
    public function it_nullifies_state_when_state_deleted(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $giver = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $giftState = GiftState::factory()->create(['account_id' => $account->id, 'label' => 'Delivered']);

        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'gift_state_id' => $giftState->id,
            'type' => 'received',
        ]);

        $this->assertEquals($giftState->id, $gift->gift_state_id);

        // Delete the gift state
        $giftState->delete();

        // Verify gift_state_id is set to NULL but gift still exists
        $gift->refresh();
        $this->assertNull($gift->gift_state_id);
        $this->assertDatabaseHas('gifts', [
            'id' => $gift->id,
            'gift_state_id' => null,
        ]);
    }
}
