<?php

declare(strict_types=1);

namespace Tests\Unit\Domains\Contact\ManageGifts\Web\ViewHelpers;

use App\Domains\Contact\ManageGifts\Web\ViewHelpers\ModuleGiftViewHelper;
use App\Helpers\DateHelper;
use App\Helpers\MonetaryNumberHelper;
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

class ModuleGiftViewHelperTest extends TestCase
{
    use DatabaseTransactions;

    // ===================================================================
    // PHASE 1 - RED: Write Tests BEFORE Implementation
    // ===================================================================

    /** @test */
    public function test_data_returns_complete_structure(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);

        $result = ModuleGiftViewHelper::data($contact, $user);

        // Assert top-level keys exist
        $this->assertArrayHasKey('gifts', $result);
        $this->assertArrayHasKey('pagination', $result);
        $this->assertArrayHasKey('occasions', $result);
        $this->assertArrayHasKey('states', $result);
        $this->assertArrayHasKey('contacts', $result);
        $this->assertArrayHasKey('url', $result);

        // Assert pagination structure
        $this->assertArrayHasKey('next_cursor', $result['pagination']);
        $this->assertArrayHasKey('previous_cursor', $result['pagination']);
        $this->assertArrayHasKey('has_more', $result['pagination']);
        $this->assertArrayHasKey('per_page', $result['pagination']);

        // Assert URL structure
        $this->assertArrayHasKey('store', $result['url']);
    }

    /** @test */
    public function test_data_includes_pagination_metadata(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);

        // Create 20 gifts to test pagination
        Gift::factory()->count(20)->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => Contact::factory()->create(['vault_id' => $vault->id])->id,
            'recipient_contact_id' => $contact->id,
            'type' => 'received',
        ]);

        $result = ModuleGiftViewHelper::data($contact, $user, null, 10);

        $this->assertEquals(10, $result['pagination']['per_page']);
        $this->assertCount(10, $result['gifts']);
        $this->assertTrue($result['pagination']['has_more']);
        $this->assertNotNull($result['pagination']['next_cursor']);
    }

    /** @test */
    public function test_data_includes_helper_arrays(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);

        // Create occasions and states
        $occasion1 = GiftOccasion::factory()->create([
            'account_id' => $user->account_id,
            'position' => 1,
        ]);
        $occasion2 = GiftOccasion::factory()->create([
            'account_id' => $user->account_id,
            'position' => 2,
        ]);

        $state1 = GiftState::factory()->create([
            'account_id' => $user->account_id,
            'position' => 1,
        ]);
        $state2 = GiftState::factory()->create([
            'account_id' => $user->account_id,
            'position' => 2,
        ]);

        // Create other contacts in vault
        $otherContact1 = Contact::factory()->create(['vault_id' => $vault->id]);
        $otherContact2 = Contact::factory()->create(['vault_id' => $vault->id]);

        $result = ModuleGiftViewHelper::data($contact, $user);

        // Check occasions
        $this->assertCount(2, $result['occasions']);
        $this->assertEquals($occasion1->id, $result['occasions'][0]['id']);
        $this->assertEquals($occasion1->label, $result['occasions'][0]['label']);

        // Check states
        $this->assertCount(2, $result['states']);
        $this->assertEquals($state1->id, $result['states'][0]['id']);
        $this->assertEquals($state1->label, $result['states'][0]['label']);

        // Check contacts (should not include current contact)
        $this->assertCount(2, $result['contacts']);
        $contactIds = collect($result['contacts'])->pluck('id')->toArray();
        $this->assertContains($otherContact1->id, $contactIds);
        $this->assertContains($otherContact2->id, $contactIds);
        $this->assertNotContains($contact->id, $contactIds);
    }

    /** @test */
    public function test_dto_gift_transforms_all_fields(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $giver = Contact::factory()->create(['vault_id' => $vault->id]);
        $recipient = Contact::factory()->create(['vault_id' => $vault->id]);
        $lifeEvent = LifeEvent::factory()->create(['timeline_event_id' => TimelineEvent::factory()->create(['vault_id' => $vault->id])->id]);
        $occasion = GiftOccasion::factory()->create(['account_id' => $user->account_id]);
        $state = GiftState::factory()->create(['account_id' => $user->account_id]);
        $currency = Currency::factory()->create(['code' => 'USD']);

        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'recipient_contact_id' => $recipient->id,
            'life_event_id' => $lifeEvent->id,
            'gift_occasion_id' => $occasion->id,
            'gift_state_id' => $state->id,
            'currency_id' => $currency->id,
            'type' => 'received',
            'name' => 'Test Gift',
            'description' => 'Test Description',
            'estimated_price' => 10000, // $100.00
            'url' => 'https://example.com',
            'photo_url' => 'https://example.com/photo.jpg',
            'is_an_idea' => true,
            'thank_you_sent' => true,
            'thank_you_note' => 'Thank you!',
            'received_at' => now(),
            'given_at' => now(),
            'bought_at' => now(),
            'thank_you_sent_at' => now(),
        ]);

        // Eager load relationships
        $gift->load(['givenBy', 'givenTo', 'lifeEvent', 'giftOccasion', 'giftState', 'currency']);

        $result = ModuleGiftViewHelper::dtoGift($gift, $contact, $user);

        // Assert all required fields exist
        $this->assertArrayHasKey('id', $result);
        $this->assertArrayHasKey('name', $result);
        $this->assertArrayHasKey('description', $result);
        $this->assertArrayHasKey('type', $result);
        $this->assertArrayHasKey('amount', $result);
        $this->assertArrayHasKey('amount_formatted', $result);
        $this->assertArrayHasKey('currency', $result);
        $this->assertArrayHasKey('url', $result);
        $this->assertArrayHasKey('is_an_idea', $result);
        $this->assertArrayHasKey('received_at', $result);
        $this->assertArrayHasKey('given_at', $result);
        $this->assertArrayHasKey('bought_at', $result);
        $this->assertArrayHasKey('thank_you_sent', $result);
        $this->assertArrayHasKey('thank_you_sent_at', $result);
        $this->assertArrayHasKey('thank_you_note', $result);
        $this->assertArrayHasKey('photo_url', $result);
        $this->assertArrayHasKey('giver', $result);
        $this->assertArrayHasKey('recipient', $result);
        $this->assertArrayHasKey('life_event', $result);
        $this->assertArrayHasKey('occasion', $result);
        $this->assertArrayHasKey('state', $result);
        $this->assertArrayHasKey('created_at', $result);
        $this->assertArrayHasKey('updated_at', $result);

        // Assert values
        $this->assertEquals($gift->id, $result['id']);
        $this->assertEquals('Test Gift', $result['name']);
        $this->assertEquals('Test Description', $result['description']);
        $this->assertEquals('received', $result['type']);
        $this->assertEquals(10000, $result['amount']);
        $this->assertTrue($result['is_an_idea']);
        $this->assertTrue($result['thank_you_sent']);
        $this->assertEquals('Thank you!', $result['thank_you_note']);

        // Assert relationship structures
        $this->assertIsArray($result['giver']);
        $this->assertEquals($giver->id, $result['giver']['id']);
        $this->assertEquals($giver->name, $result['giver']['name']);

        $this->assertIsArray($result['recipient']);
        $this->assertEquals($recipient->id, $result['recipient']['id']);

        $this->assertIsArray($result['life_event']);
        $this->assertEquals($lifeEvent->id, $result['life_event']['id']);

        $this->assertIsArray($result['occasion']);
        $this->assertEquals($occasion->id, $result['occasion']['id']);

        $this->assertIsArray($result['state']);
        $this->assertEquals($state->id, $result['state']['id']);

        $this->assertIsArray($result['currency']);
        $this->assertEquals($currency->id, $result['currency']['id']);
        $this->assertEquals($currency->code, $result['currency']['code']);

        // Assert actions URL structure
        $this->assertArrayHasKey('actions', $result);
        $this->assertArrayHasKey('update', $result['actions']);
        $this->assertArrayHasKey('destroy', $result['actions']);
        $this->assertArrayHasKey('thank_you', $result['actions']);
    }

    /** @test */
    public function test_dto_uses_date_helper_for_dates(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $giver = Contact::factory()->create(['vault_id' => $vault->id]);

        $receivedAt = now()->subDays(10);
        $givenAt = now()->subDays(5);
        $boughtAt = now()->subDays(15);
        $thankYouAt = now()->subDays(3);

        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'recipient_contact_id' => $contact->id,
            'type' => 'received',
            'received_at' => $receivedAt,
            'given_at' => $givenAt,
            'bought_at' => $boughtAt,
            'thank_you_sent_at' => $thankYouAt,
        ]);

        $gift->load(['givenBy', 'givenTo']);

        $result = ModuleGiftViewHelper::dtoGift($gift, $contact, $user);

        // Verify dates are formatted using DateHelper
        $this->assertEquals(
            DateHelper::format($receivedAt, $user),
            $result['received_at']
        );
        $this->assertEquals(
            DateHelper::format($givenAt, $user),
            $result['given_at']
        );
        $this->assertEquals(
            DateHelper::format($boughtAt, $user),
            $result['bought_at']
        );
        $this->assertEquals(
            DateHelper::format($thankYouAt, $user),
            $result['thank_you_sent_at']
        );
        $this->assertEquals(
            DateHelper::format($gift->created_at, $user),
            $result['created_at']
        );
        $this->assertEquals(
            DateHelper::format($gift->updated_at, $user),
            $result['updated_at']
        );
    }

    /** @test */
    public function test_dto_formats_currency_correctly(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $giver = Contact::factory()->create(['vault_id' => $vault->id]);
        $currency = Currency::factory()->create(['code' => 'USD']);

        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'recipient_contact_id' => $contact->id,
            'type' => 'received',
            'estimated_price' => 12345, // $123.45
            'currency_id' => $currency->id,
        ]);

        $gift->load(['givenBy', 'givenTo', 'currency']);

        $result = ModuleGiftViewHelper::dtoGift($gift, $contact, $user);

        // Assert amount is mapped from estimated_price
        $this->assertEquals(12345, $result['amount']);

        // Assert currency is properly formatted
        $this->assertNotNull($result['amount_formatted']);
        $this->assertIsString($result['amount_formatted']);

        // Verify MonetaryNumberHelper::format was used
        $expected = MonetaryNumberHelper::format($user, 12345, 'USD');
        $this->assertEquals($expected, $result['amount_formatted']);

        // Assert currency object
        $this->assertIsArray($result['currency']);
        $this->assertEquals($currency->id, $result['currency']['id']);
        $this->assertEquals('USD', $result['currency']['code']);
    }

    /** @test */
    public function test_dto_handles_null_relationships(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $giver = Contact::factory()->create(['vault_id' => $vault->id]);

        // Create minimal gift with no optional relationships
        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => $giver->id,
            'recipient_contact_id' => $contact->id,
            'type' => 'received',
            'name' => 'Simple Gift',
            'life_event_id' => null,
            'gift_occasion_id' => null,
            'gift_state_id' => null,
            'currency_id' => null,
            'estimated_price' => null,
            'received_at' => null,
            'given_at' => null,
            'bought_at' => null,
            'thank_you_sent_at' => null,
        ]);

        $gift->load(['givenBy', 'givenTo', 'lifeEvent', 'giftOccasion', 'giftState', 'currency']);

        $result = ModuleGiftViewHelper::dtoGift($gift, $contact, $user);

        // Assert nullable relationships are null
        $this->assertNull($result['life_event']);
        $this->assertNull($result['occasion']);
        $this->assertNull($result['state']);
        $this->assertNull($result['currency']);
        $this->assertNull($result['amount']);
        $this->assertNull($result['amount_formatted']);
        $this->assertNull($result['received_at']);
        $this->assertNull($result['given_at']);
        $this->assertNull($result['bought_at']);
        $this->assertNull($result['thank_you_sent_at']);

        // Assert required relationships are present
        $this->assertNotNull($result['giver']);
        $this->assertNotNull($result['recipient']);
    }

    /** @test */
    public function test_data_uses_eager_loading(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);

        // Create 5 gifts with all relationships
        for ($i = 0; $i < 5; $i++) {
            $giver = Contact::factory()->create(['vault_id' => $vault->id]);
            $recipient = Contact::factory()->create(['vault_id' => $vault->id]);
            $lifeEvent = LifeEvent::factory()->create(['timeline_event_id' => TimelineEvent::factory()->create(['vault_id' => $vault->id])->id]);
            $occasion = GiftOccasion::factory()->create(['account_id' => $user->account_id]);
            $state = GiftState::factory()->create(['account_id' => $user->account_id]);
            $currency = Currency::factory()->create();

            Gift::factory()->create([
                'contact_id' => $contact->id,
                'giver_contact_id' => $giver->id,
                'recipient_contact_id' => $recipient->id,
                'life_event_id' => $lifeEvent->id,
                'gift_occasion_id' => $occasion->id,
                'gift_state_id' => $state->id,
                'currency_id' => $currency->id,
                'type' => 'received',
            ]);
        }

        // Enable query logging
        DB::enableQueryLog();

        $result = ModuleGiftViewHelper::data($contact, $user);

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        // Should have:
        // 1. Query for gifts with eager loading
        // 2. Query for occasions
        // 3. Query for states
        // 4. Query for vault contacts
        // NO additional queries for relationships (thanks to eager loading)
        
        // Filter out setup queries and count only data() queries
        $relevantQueries = array_filter($queries, function ($query) {
            return str_contains($query['query'], 'gifts') ||
                   str_contains($query['query'], 'gift_occasions') ||
                   str_contains($query['query'], 'gift_states') ||
                   str_contains($query['query'], 'contacts');
        });

        // Should be around 4-13 queries (gifts with eager load, occasions, states, contacts, timeline events for life events)
        // Definitely not 5 * 6 = 30 queries (N+1 problem)
        $this->assertLessThan(15, count($relevantQueries), 
            'Too many queries detected. Expected around 4-13, got '.count($relevantQueries));
    }

    /** @test */
    public function test_dto_handles_gift_with_null_giver(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $recipient = Contact::factory()->create(['vault_id' => $vault->id]);

        // Create gift without giver (given gift)
        $gift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'giver_contact_id' => null,
            'recipient_contact_id' => $recipient->id,
            'type' => 'given',
            'name' => 'Given Gift',
        ]);

        $gift->load(['givenBy', 'givenTo']);

        $result = ModuleGiftViewHelper::dtoGift($gift, $contact, $user);

        $this->assertNull($result['giver']);
        $this->assertNotNull($result['recipient']);
    }

    /** @test */
    public function test_data_returns_correct_url_for_store(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);

        $result = ModuleGiftViewHelper::data($contact, $user);

        $expectedUrl = route('contact.gift.store', [$vault->id, $contact->id]);
        $this->assertEquals($expectedUrl, $result['url']['store']);
    }
}
