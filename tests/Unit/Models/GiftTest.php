<?php

namespace Tests\Unit\Models;

use App\Models\Contact;
use App\Models\Currency;
use App\Models\Gift;
use App\Models\GiftOccasion;
use App\Models\GiftState;
use App\Models\LifeEvent;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class GiftTest extends TestCase
{
    use DatabaseTransactions;

    /** @test */
    public function it_has_a_contact_owner()
    {
        $gift = Gift::factory()->create();
        
        $this->assertTrue($gift->contact()->exists());
        $this->assertInstanceOf(Contact::class, $gift->contact);
    }

    /** @test */
    public function it_can_have_a_giver_contact()
    {
        $giver = Contact::factory()->create();
        $gift = Gift::factory()->create([
            'giver_contact_id' => $giver->id,
        ]);
        
        $this->assertTrue($gift->givenBy()->exists());
        $this->assertInstanceOf(Contact::class, $gift->givenBy);
        $this->assertEquals($giver->id, $gift->givenBy->id);
    }

    /** @test */
    public function it_can_have_a_recipient_contact()
    {
        $recipient = Contact::factory()->create();
        $gift = Gift::factory()->create([
            'recipient_contact_id' => $recipient->id,
        ]);
        
        $this->assertTrue($gift->givenTo()->exists());
        $this->assertInstanceOf(Contact::class, $gift->givenTo);
        $this->assertEquals($recipient->id, $gift->givenTo->id);
    }

    /** @test */
    public function it_can_belong_to_a_life_event()
    {
        $lifeEvent = LifeEvent::factory()->create();
        $gift = Gift::factory()->create([
            'life_event_id' => $lifeEvent->id,
        ]);
        
        $this->assertTrue($gift->lifeEvent()->exists());
        $this->assertInstanceOf(LifeEvent::class, $gift->lifeEvent);
        $this->assertEquals($lifeEvent->id, $gift->lifeEvent->id);
    }

    /** @test */
    public function it_can_have_a_gift_occasion()
    {
        $occasion = GiftOccasion::factory()->create();
        $gift = Gift::factory()->create([
            'gift_occasion_id' => $occasion->id,
        ]);
        
        $this->assertTrue($gift->giftOccasion()->exists());
        $this->assertInstanceOf(GiftOccasion::class, $gift->giftOccasion);
    }

    /** @test */
    public function it_can_have_a_gift_state()
    {
        $state = GiftState::factory()->create();
        $gift = Gift::factory()->create([
            'gift_state_id' => $state->id,
        ]);
        
        $this->assertTrue($gift->giftState()->exists());
        $this->assertInstanceOf(GiftState::class, $gift->giftState);
    }

    /** @test */
    public function it_can_have_a_currency()
    {
        $currency = Currency::factory()->create();
        $gift = Gift::factory()->create([
            'currency_id' => $currency->id,
        ]);
        
        $this->assertTrue($gift->currency()->exists());
        $this->assertInstanceOf(Currency::class, $gift->currency);
    }

    /** @test */
    public function it_scopes_to_received_gifts()
    {
        Gift::factory()->create(['type' => Gift::TYPE_RECEIVED]);
        Gift::factory()->create(['type' => Gift::TYPE_RECEIVED]);
        Gift::factory()->create(['type' => Gift::TYPE_GIVEN]);
        
        $receivedGifts = Gift::received()->get();
        
        $this->assertCount(2, $receivedGifts);
        $this->assertTrue($receivedGifts->every(fn($gift) => $gift->type === Gift::TYPE_RECEIVED));
    }

    /** @test */
    public function it_scopes_to_given_gifts()
    {
        Gift::factory()->create(['type' => Gift::TYPE_RECEIVED]);
        Gift::factory()->create(['type' => Gift::TYPE_GIVEN]);
        Gift::factory()->create(['type' => Gift::TYPE_GIVEN]);
        
        $givenGifts = Gift::given()->get();
        
        $this->assertCount(2, $givenGifts);
        $this->assertTrue($givenGifts->every(fn($gift) => $gift->type === Gift::TYPE_GIVEN));
    }

    /** @test */
    public function it_scopes_to_pending_thank_you_gifts()
    {
        Gift::factory()->create([
            'type' => Gift::TYPE_RECEIVED,
            'thank_you_sent' => false,
        ]);
        Gift::factory()->create([
            'type' => Gift::TYPE_RECEIVED,
            'thank_you_sent' => true,
        ]);
        Gift::factory()->create([
            'type' => Gift::TYPE_GIVEN,
            'thank_you_sent' => false,
        ]);
        
        $pendingGifts = Gift::pendingThankYou()->get();
        
        $this->assertCount(1, $pendingGifts);
        $this->assertEquals(Gift::TYPE_RECEIVED, $pendingGifts->first()->type);
        $this->assertFalse($pendingGifts->first()->thank_you_sent);
    }

    /**
     * @test
     */
    public function it_formats_price_with_currency_symbol()
    {
        $this->markTestSkipped('Formatted price is handled by ViewHelper, not model accessor');
        
        $currency = Currency::factory()->create(['symbol' => '$']);
        $gift = Gift::factory()->create([
            'estimated_price' => 12345, // $123.45 in cents
            'currency_id' => $currency->id,
        ]);
        
        $this->assertEquals('$123.45', $gift->formatted_price);
    }

    /** @test */
    public function it_returns_null_for_formatted_price_when_no_price()
    {
        $this->markTestSkipped('Formatted price is handled by ViewHelper, not model accessor');
        
        $gift = Gift::factory()->create([
            'estimated_price' => null,
        ]);
        
        $this->assertNull($gift->formatted_price);
    }

    /** @test */
    public function it_uses_default_currency_symbol_when_no_currency()
    {
        $this->markTestSkipped('Formatted price is handled by ViewHelper, not model accessor');
        
        $gift = Gift::factory()->create([
            'estimated_price' => 5000, // $50.00
            'currency_id' => null,
        ]);
        
        $this->assertEquals('$50.00', $gift->formatted_price);
    }

    /** @test */
    public function it_casts_boolean_fields_correctly()
    {
        $gift = Gift::factory()->create([
            'thank_you_sent' => true,
            'is_an_idea' => true,
        ]);
        
        $this->assertTrue($gift->thank_you_sent);
        $this->assertTrue($gift->is_an_idea);
        $this->assertIsBool($gift->thank_you_sent);
        $this->assertIsBool($gift->is_an_idea);
    }

    /** @test */
    public function it_casts_date_fields_correctly()
    {
        $gift = Gift::factory()->create([
            'received_at' => '2026-01-15',
            'given_at' => '2026-01-20',
            'bought_at' => '2026-01-10',
            'thank_you_sent_at' => '2026-01-25',
        ]);
        
        $this->assertInstanceOf(\Illuminate\Support\Carbon::class, $gift->received_at);
        $this->assertInstanceOf(\Illuminate\Support\Carbon::class, $gift->given_at);
        $this->assertInstanceOf(\Illuminate\Support\Carbon::class, $gift->bought_at);
        $this->assertInstanceOf(\Illuminate\Support\Carbon::class, $gift->thank_you_sent_at);
    }

    /** @test */
    public function it_casts_estimated_price_as_integer()
    {
        $gift = Gift::factory()->create([
            'estimated_price' => 9999,
        ]);
        
        $this->assertIsInt($gift->estimated_price);
        $this->assertEquals(9999, $gift->estimated_price);
    }

    /** @test */
    public function contact_has_gifts_relationship()
    {
        $contact = Contact::factory()->create();
        Gift::factory()->count(3)->create(['contact_id' => $contact->id]);
        
        $this->assertCount(3, $contact->gifts);
        $this->assertInstanceOf(Gift::class, $contact->gifts->first());
    }

    /** @test */
    public function contact_has_gifts_received_relationship()
    {
        $contact = Contact::factory()->create();
        Gift::factory()->count(2)->create([
            'recipient_contact_id' => $contact->id,
        ]);
        Gift::factory()->create(['recipient_contact_id' => Contact::factory()]);
        
        $this->assertCount(2, $contact->giftsReceived);
    }

    /** @test */
    public function contact_has_gifts_given_relationship()
    {
        $contact = Contact::factory()->create();
        Gift::factory()->count(2)->create([
            'giver_contact_id' => $contact->id,
        ]);
        Gift::factory()->create(['giver_contact_id' => Contact::factory()]);
        
        $this->assertCount(2, $contact->giftsGiven);
    }

    /** @test */
    public function life_event_has_gifts_relationship()
    {
        $lifeEvent = LifeEvent::factory()->create();
        Gift::factory()->count(3)->create(['life_event_id' => $lifeEvent->id]);
        
        $this->assertCount(3, $lifeEvent->gifts);
        $this->assertInstanceOf(Gift::class, $lifeEvent->gifts->first());
    }

    // ==============================================
    // FACTORY STATE TESTS
    // ==============================================

    /** @test */
    public function factory_received_state_creates_received_gift()
    {
        $gift = Gift::factory()->received()->create();
        
        $this->assertEquals(Gift::TYPE_RECEIVED, $gift->type);
        $this->assertNotNull($gift->giver_contact_id);
        $this->assertNotNull($gift->recipient_contact_id);
        $this->assertNotNull($gift->received_at);
        $this->assertNull($gift->given_at);
    }

    /** @test */
    public function factory_given_state_creates_given_gift()
    {
        $gift = Gift::factory()->given()->create();
        
        $this->assertEquals(Gift::TYPE_GIVEN, $gift->type);
        $this->assertNotNull($gift->giver_contact_id);
        $this->assertNotNull($gift->recipient_contact_id);
        $this->assertNull($gift->received_at);
        $this->assertNotNull($gift->given_at);
    }

    /** @test */
    public function factory_with_thank_you_state_creates_gift_with_thank_you_sent()
    {
        $gift = Gift::factory()->withThankYou()->create();
        
        $this->assertEquals(Gift::TYPE_RECEIVED, $gift->type);
        $this->assertTrue($gift->thank_you_sent);
        $this->assertNotNull($gift->thank_you_sent_at);
        $this->assertNotNull($gift->thank_you_note);
    }

    /** @test */
    public function factory_for_life_event_state_links_gift_to_life_event()
    {
        $gift = Gift::factory()->forLifeEvent()->create();
        
        $this->assertNotNull($gift->life_event_id);
        $this->assertTrue($gift->lifeEvent()->exists());
    }

    /** @test */
    public function factory_as_idea_state_creates_gift_idea()
    {
        $gift = Gift::factory()->asIdea()->create();
        
        $this->assertTrue($gift->is_an_idea);
        $this->assertNull($gift->gift_state_id);
        $this->assertNull($gift->received_at);
        $this->assertNull($gift->given_at);
        $this->assertNull($gift->bought_at);
    }

    /** @test */
    public function factory_with_occasion_state_assigns_occasion()
    {
        $gift = Gift::factory()->withOccasion()->create();
        
        $this->assertNotNull($gift->gift_occasion_id);
        $this->assertTrue($gift->giftOccasion()->exists());
    }

    /** @test */
    public function factory_with_state_assigns_gift_state()
    {
        $gift = Gift::factory()->withState()->create();
        
        $this->assertNotNull($gift->gift_state_id);
        $this->assertTrue($gift->giftState()->exists());
    }

    /** @test */
    public function factory_states_can_be_combined()
    {
        $gift = Gift::factory()
            ->received()
            ->withThankYou()
            ->forLifeEvent()
            ->withOccasion()
            ->create();
        
        $this->assertEquals(Gift::TYPE_RECEIVED, $gift->type);
        $this->assertTrue($gift->thank_you_sent);
        $this->assertNotNull($gift->life_event_id);
        $this->assertNotNull($gift->gift_occasion_id);
    }

    // ==============================================
    // CONSTANTS TESTS
    // ==============================================

    /** @test */
    public function it_has_type_received_constant()
    {
        $this->assertEquals('received', Gift::TYPE_RECEIVED);
    }

    /** @test */
    public function it_has_type_given_constant()
    {
        $this->assertEquals('given', Gift::TYPE_GIVEN);
    }

    // ==============================================
    // EDGE CASES & NULL HANDLING
    // ==============================================

    /** @test */
    public function it_handles_null_giver_gracefully()
    {
        $gift = Gift::factory()->create([
            'giver_contact_id' => null,
        ]);
        
        $this->assertNull($gift->giver_contact_id);
        $this->assertNull($gift->givenBy);
        $this->assertFalse($gift->givenBy()->exists());
    }

    /** @test */
    public function it_handles_null_recipient_gracefully()
    {
        $gift = Gift::factory()->create([
            'recipient_contact_id' => null,
        ]);
        
        $this->assertNull($gift->recipient_contact_id);
        $this->assertNull($gift->givenTo);
        $this->assertFalse($gift->givenTo()->exists());
    }

    /** @test */
    public function it_handles_null_life_event_gracefully()
    {
        $gift = Gift::factory()->create([
            'life_event_id' => null,
        ]);
        
        $this->assertNull($gift->life_event_id);
        $this->assertNull($gift->lifeEvent);
        $this->assertFalse($gift->lifeEvent()->exists());
    }

    /** @test */
    public function it_handles_null_occasion_gracefully()
    {
        $gift = Gift::factory()->create([
            'gift_occasion_id' => null,
        ]);
        
        $this->assertNull($gift->gift_occasion_id);
        $this->assertNull($gift->giftOccasion);
        $this->assertFalse($gift->giftOccasion()->exists());
    }

    /** @test */
    public function it_handles_null_state_gracefully()
    {
        $gift = Gift::factory()->create([
            'gift_state_id' => null,
        ]);
        
        $this->assertNull($gift->gift_state_id);
        $this->assertNull($gift->giftState);
        $this->assertFalse($gift->giftState()->exists());
    }

    /** @test */
    public function it_handles_null_currency_gracefully()
    {
        $gift = Gift::factory()->create([
            'currency_id' => null,
        ]);
        
        $this->assertNull($gift->currency_id);
        $this->assertNull($gift->currency);
        $this->assertFalse($gift->currency()->exists());
    }

    /** @test */
    public function it_allows_null_description()
    {
        $gift = Gift::factory()->create([
            'description' => null,
        ]);
        
        $this->assertNull($gift->description);
    }

    /** @test */
    public function it_allows_null_url()
    {
        $gift = Gift::factory()->create([
            'url' => null,
        ]);
        
        $this->assertNull($gift->url);
    }

    /** @test */
    public function it_allows_null_photo_url()
    {
        $gift = Gift::factory()->create([
            'photo_url' => null,
        ]);
        
        $this->assertNull($gift->photo_url);
    }

    /** @test */
    public function it_defaults_is_an_idea_to_false()
    {
        $gift = Gift::factory()->create();
        
        $this->assertFalse($gift->is_an_idea);
    }

    /** @test */
    public function it_defaults_thank_you_sent_to_false()
    {
        $gift = Gift::factory()->create();
        
        $this->assertFalse($gift->thank_you_sent);
    }

    // ==============================================
    // MULTIPLE GIFTS SCENARIOS
    // ==============================================

    /** @test */
    public function contact_can_have_multiple_received_gifts()
    {
        $contact = Contact::factory()->create();
        $gifts = Gift::factory()->count(5)->create([
            'contact_id' => $contact->id,
            'type' => Gift::TYPE_RECEIVED,
        ]);
        
        $this->assertCount(5, $contact->gifts);
        $this->assertCount(5, Gift::received()->where('contact_id', $contact->id)->get());
    }

    /** @test */
    public function contact_can_have_multiple_given_gifts()
    {
        $contact = Contact::factory()->create();
        $gifts = Gift::factory()->count(3)->create([
            'contact_id' => $contact->id,
            'type' => Gift::TYPE_GIVEN,
        ]);
        
        $this->assertCount(3, $contact->gifts);
        $this->assertCount(3, Gift::given()->where('contact_id', $contact->id)->get());
    }

    /** @test */
    public function contact_can_have_mix_of_received_and_given_gifts()
    {
        $contact = Contact::factory()->create();
        Gift::factory()->count(3)->create([
            'contact_id' => $contact->id,
            'type' => Gift::TYPE_RECEIVED,
        ]);
        Gift::factory()->count(2)->create([
            'contact_id' => $contact->id,
            'type' => Gift::TYPE_GIVEN,
        ]);
        
        $this->assertCount(5, $contact->gifts);
        $this->assertCount(3, $contact->gifts()->received()->get());
        $this->assertCount(2, $contact->gifts()->given()->get());
    }

    /** @test */
    public function life_event_can_have_multiple_gifts()
    {
        $lifeEvent = LifeEvent::factory()->create();
        Gift::factory()->count(4)->create([
            'life_event_id' => $lifeEvent->id,
        ]);
        
        $this->assertCount(4, $lifeEvent->gifts);
    }

    /** @test */
    public function multiple_contacts_can_give_gifts_to_one_contact()
    {
        $recipient = Contact::factory()->create();
        $giver1 = Contact::factory()->create();
        $giver2 = Contact::factory()->create();
        $giver3 = Contact::factory()->create();
        
        Gift::factory()->create([
            'recipient_contact_id' => $recipient->id,
            'giver_contact_id' => $giver1->id,
        ]);
        Gift::factory()->create([
            'recipient_contact_id' => $recipient->id,
            'giver_contact_id' => $giver2->id,
        ]);
        Gift::factory()->create([
            'recipient_contact_id' => $recipient->id,
            'giver_contact_id' => $giver3->id,
        ]);
        
        $this->assertCount(3, $recipient->giftsReceived);
    }

    /** @test */
    public function one_contact_can_give_gifts_to_multiple_contacts()
    {
        $giver = Contact::factory()->create();
        $recipient1 = Contact::factory()->create();
        $recipient2 = Contact::factory()->create();
        $recipient3 = Contact::factory()->create();
        
        Gift::factory()->create([
            'giver_contact_id' => $giver->id,
            'recipient_contact_id' => $recipient1->id,
        ]);
        Gift::factory()->create([
            'giver_contact_id' => $giver->id,
            'recipient_contact_id' => $recipient2->id,
        ]);
        Gift::factory()->create([
            'giver_contact_id' => $giver->id,
            'recipient_contact_id' => $recipient3->id,
        ]);
        
        $this->assertCount(3, $giver->giftsGiven);
    }

    // ==============================================
    // SCOPE COMBINATION TESTS
    // ==============================================

    /** @test */
    public function pending_thank_you_scope_excludes_given_gifts()
    {
        Gift::factory()->create([
            'type' => Gift::TYPE_GIVEN,
            'thank_you_sent' => false,
        ]);
        $receivedWithoutThankYou = Gift::factory()->create([
            'type' => Gift::TYPE_RECEIVED,
            'thank_you_sent' => false,
        ]);
        
        $pending = Gift::pendingThankYou()->get();
        
        $this->assertCount(1, $pending);
        $this->assertEquals($receivedWithoutThankYou->id, $pending->first()->id);
    }

    /** @test */
    public function pending_thank_you_scope_excludes_gifts_with_thank_you_sent()
    {
        Gift::factory()->create([
            'type' => Gift::TYPE_RECEIVED,
            'thank_you_sent' => true,
        ]);
        $pending = Gift::factory()->create([
            'type' => Gift::TYPE_RECEIVED,
            'thank_you_sent' => false,
        ]);
        
        $result = Gift::pendingThankYou()->get();
        
        $this->assertCount(1, $result);
        $this->assertEquals($pending->id, $result->first()->id);
    }

    /** @test */
    public function received_scope_can_be_combined_with_where_clauses()
    {
        $contact = Contact::factory()->create();
        Gift::factory()->count(2)->create([
            'contact_id' => $contact->id,
            'type' => Gift::TYPE_RECEIVED,
        ]);
        Gift::factory()->create([
            'contact_id' => Contact::factory(),
            'type' => Gift::TYPE_RECEIVED,
        ]);
        
        $gifts = Gift::received()->where('contact_id', $contact->id)->get();
        
        $this->assertCount(2, $gifts);
    }

    // ==============================================
    // FORMATTED PRICE EDGE CASES
    // ==============================================

    /** @test */
    public function formatted_price_handles_zero_price()
    {
        $this->markTestSkipped('Formatted price is handled by ViewHelper, not model accessor');
        
        $currency = Currency::factory()->create(['symbol' => '$']);
        $gift = Gift::factory()->create([
            'estimated_price' => 0,
            'currency_id' => $currency->id,
        ]);
        
        $this->assertEquals('$0.00', $gift->formatted_price);
    }

    /** @test */
    public function formatted_price_handles_large_amounts()
    {
        $this->markTestSkipped('Formatted price is handled by ViewHelper, not model accessor');
        
        $currency = Currency::factory()->create(['symbol' => '$']);
        $gift = Gift::factory()->create([
            'estimated_price' => 999999, // $9,999.99
            'currency_id' => $currency->id,
        ]);
        
        $this->assertEquals('$9,999.99', $gift->formatted_price);
    }

    /** @test */
    public function formatted_price_works_with_different_currency_symbols()
    {
        $this->markTestSkipped('Formatted price is handled by ViewHelper, not model accessor');
        
        $currency = Currency::factory()->create(['symbol' => '€']);
        $gift = Gift::factory()->create([
            'estimated_price' => 5000,
            'currency_id' => $currency->id,
        ]);
        
        $this->assertEquals('€50.00', $gift->formatted_price);
    }

    /** @test */
    public function formatted_price_handles_cents_correctly()
    {
        $this->markTestSkipped('Formatted price is handled by ViewHelper, not model accessor');
        
        $currency = Currency::factory()->create(['symbol' => '$']);
        $gift = Gift::factory()->create([
            'estimated_price' => 1, // $0.01
            'currency_id' => $currency->id,
        ]);
        
        $this->assertEquals('$0.01', $gift->formatted_price);
    }

    // ==============================================
    // DATE HANDLING TESTS
    // ==============================================

    /** @test */
    public function received_at_can_be_null()
    {
        $gift = Gift::factory()->create([
            'received_at' => null,
        ]);
        
        $this->assertNull($gift->received_at);
    }

    /** @test */
    public function given_at_can_be_null()
    {
        $gift = Gift::factory()->create([
            'given_at' => null,
        ]);
        
        $this->assertNull($gift->given_at);
    }

    /** @test */
    public function bought_at_can_be_null()
    {
        $gift = Gift::factory()->create([
            'bought_at' => null,
        ]);
        
        $this->assertNull($gift->bought_at);
    }

    /** @test */
    public function thank_you_sent_at_can_be_null()
    {
        $gift = Gift::factory()->create([
            'thank_you_sent_at' => null,
        ]);
        
        $this->assertNull($gift->thank_you_sent_at);
    }

    /** @test */
    public function thank_you_note_can_be_null()
    {
        $gift = Gift::factory()->create([
            'thank_you_note' => null,
        ]);
        
        $this->assertNull($gift->thank_you_note);
    }

    // ==============================================
    // BOOLEAN FIELD TESTS
    // ==============================================

    /** @test */
    public function is_an_idea_can_be_set_to_true()
    {
        $gift = Gift::factory()->create([
            'is_an_idea' => true,
        ]);
        
        $this->assertTrue($gift->is_an_idea);
    }

    /** @test */
    public function is_an_idea_can_be_set_to_false()
    {
        $gift = Gift::factory()->create([
            'is_an_idea' => false,
        ]);
        
        $this->assertFalse($gift->is_an_idea);
    }

    /** @test */
    public function thank_you_sent_can_be_toggled()
    {
        $gift = Gift::factory()->create([
            'thank_you_sent' => false,
        ]);
        
        $gift->update(['thank_you_sent' => true]);
        
        $this->assertTrue($gift->fresh()->thank_you_sent);
    }
}
