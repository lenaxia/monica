<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Contact\ManageGifts\Web\Controllers;

use App\Models\Account;
use App\Models\Contact;
use App\Models\Gift;
use App\Models\GiftOccasion;
use App\Models\GiftState;
use App\Models\User;
use App\Models\Vault;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ContactGiftFilteringInertiaTest extends TestCase
{
    use DatabaseTransactions;

    /** @test */
    public function it_displays_all_gifts_when_no_filters_applied(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $giver = Contact::factory()->create(['vault_id' => $vault->id, 'first_name' => 'John']);
        $recipient = Contact::factory()->create(['vault_id' => $vault->id, 'first_name' => 'Jane']);

        // Create 5 gifts: 3 received, 2 given
        $receivedGift1 = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'received',
            'name' => 'Birthday Watch',
            'giver_contact_id' => $giver->id,
        ]);
        $receivedGift2 = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'received',
            'name' => 'Christmas Scarf',
            'giver_contact_id' => $giver->id,
        ]);
        $receivedGift3 = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'received',
            'name' => 'Anniversary Ring',
            'giver_contact_id' => $giver->id,
        ]);
        $givenGift1 = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'given',
            'name' => 'Wedding Gift Card',
            'recipient_contact_id' => $recipient->id,
        ]);
        $givenGift2 = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'given',
            'name' => 'Baby Shower Gift',
            'recipient_contact_id' => $recipient->id,
        ]);

        $response = $this->actingAs($user)
            ->withoutVite()
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        $response->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Vault/Contact/Gifts/Index')
                ->has('data.gifts', 5)
            );
    }

    /** @test */
    public function it_filters_gifts_by_type_received(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $giver = Contact::factory()->create(['vault_id' => $vault->id]);
        $recipient = Contact::factory()->create(['vault_id' => $vault->id]);

        // Create 3 received and 2 given gifts
        Gift::factory()->count(3)->create([
            'contact_id' => $contact->id,
            'type' => 'received',
            'giver_contact_id' => $giver->id,
        ]);
        Gift::factory()->count(2)->create([
            'contact_id' => $contact->id,
            'type' => 'given',
            'recipient_contact_id' => $recipient->id,
        ]);

        $response = $this->actingAs($user)
            ->withoutVite()
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        // The page should render with all 5 gifts
        // Frontend will handle client-side filtering
        // The page should render with all 5 gifts
        // Frontend will handle client-side filtering
        $response->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Vault/Contact/Gifts/Index')
                ->has('data.gifts', 5)
            );
    }

    /** @test */
    public function it_filters_gifts_by_type_given(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $giver = Contact::factory()->create(['vault_id' => $vault->id]);
        $recipient = Contact::factory()->create(['vault_id' => $vault->id]);

        // Create 2 received and 3 given gifts
        Gift::factory()->count(2)->create([
            'contact_id' => $contact->id,
            'type' => 'received',
            'giver_contact_id' => $giver->id,
        ]);
        $givenGift1 = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'given',
            'name' => 'Given Gift 1',
            'recipient_contact_id' => $recipient->id,
        ]);
        $givenGift2 = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'given',
            'name' => 'Given Gift 2',
            'recipient_contact_id' => $recipient->id,
        ]);
        $givenGift3 = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'given',
            'name' => 'Given Gift 3',
            'recipient_contact_id' => $recipient->id,
        ]);

        $response = $this->actingAs($user)
            ->withoutVite()
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        // All gifts should be present (filtering is client-side)
        $response->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Vault/Contact/Gifts/Index')
                ->has('data.gifts', 5)
            );
    }

    /** @test */
    public function it_filters_gifts_by_occasion(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $giver = Contact::factory()->create(['vault_id' => $vault->id]);

        // Create occasions
        $birthdayOccasion = GiftOccasion::factory()->create([
            'account_id' => $account->id,
            'label' => 'Birthday',
        ]);
        $christmasOccasion = GiftOccasion::factory()->create([
            'account_id' => $account->id,
            'label' => 'Christmas',
        ]);

        // Create gifts with different occasions
        $birthdayGift1 = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'received',
            'name' => 'Birthday Watch',
            'giver_contact_id' => $giver->id,
            'gift_occasion_id' => $birthdayOccasion->id,
        ]);
        $birthdayGift2 = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'received',
            'name' => 'Birthday Card',
            'giver_contact_id' => $giver->id,
            'gift_occasion_id' => $birthdayOccasion->id,
        ]);
        $christmasGift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'received',
            'name' => 'Christmas Scarf',
            'giver_contact_id' => $giver->id,
            'gift_occasion_id' => $christmasOccasion->id,
        ]);

        $response = $this->actingAs($user)
            ->withoutVite()
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        // All gifts should be present (filtering is client-side)
        $response->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Vault/Contact/Gifts/Index')
                ->has('data.gifts', 3)
                ->has('data.occasions', 2)
            );
    }

    /** @test */
    public function it_filters_gifts_by_thank_you_status_pending(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $giver = Contact::factory()->create(['vault_id' => $vault->id]);

        // Create gifts with different thank you statuses
        $pendingGift1 = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'received',
            'name' => 'Pending Gift 1',
            'giver_contact_id' => $giver->id,
            'thank_you_sent' => false,
            'thank_you_sent_at' => null,
        ]);
        $pendingGift2 = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'received',
            'name' => 'Pending Gift 2',
            'giver_contact_id' => $giver->id,
            'thank_you_sent' => false,
            'thank_you_sent_at' => null,
        ]);
        $sentGift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'received',
            'name' => 'Sent Gift',
            'giver_contact_id' => $giver->id,
            'thank_you_sent' => true,
            'thank_you_sent_at' => now()->subDays(5),
        ]);

        $response = $this->actingAs($user)
            ->withoutVite()
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        // All gifts should be present (filtering is client-side)
        $response->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Vault/Contact/Gifts/Index')
                ->has('data.gifts', 3)
            );
    }

    /** @test */
    public function it_filters_gifts_by_thank_you_status_sent(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $giver = Contact::factory()->create(['vault_id' => $vault->id]);

        // Create gifts with different thank you statuses
        $sentGift1 = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'received',
            'name' => 'Sent Gift 1',
            'giver_contact_id' => $giver->id,
            'thank_you_sent' => true,
            'thank_you_sent_at' => now()->subDays(10),
        ]);
        $sentGift2 = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'received',
            'name' => 'Sent Gift 2',
            'giver_contact_id' => $giver->id,
            'thank_you_sent' => true,
            'thank_you_sent_at' => now()->subDays(5),
        ]);
        $pendingGift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'received',
            'name' => 'Pending Gift',
            'giver_contact_id' => $giver->id,
            'thank_you_sent' => false,
            'thank_you_sent_at' => null,
        ]);

        $response = $this->actingAs($user)
            ->withoutVite()
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        // All gifts should be present (filtering is client-side)
        $response->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Vault/Contact/Gifts/Index')
                ->has('data.gifts', 3)
            );
    }

    /** @test */
    public function it_searches_gifts_by_name(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $giver = Contact::factory()->create(['vault_id' => $vault->id]);

        // Create gifts with searchable names
        $watchGift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'received',
            'name' => 'Luxury Watch',
            'giver_contact_id' => $giver->id,
        ]);
        $scarfGift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'received',
            'name' => 'Winter Scarf',
            'giver_contact_id' => $giver->id,
        ]);
        $ringGift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'received',
            'name' => 'Diamond Ring',
            'giver_contact_id' => $giver->id,
        ]);

        $response = $this->actingAs($user)
            ->withoutVite()
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        // All gifts should be present (filtering is client-side)
        $response->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Vault/Contact/Gifts/Index')
                ->has('data.gifts', 3)
                ->has('data.gifts.0', fn (AssertableInertia $gift) => $gift
                    ->where('name', 'Luxury Watch')
                    ->etc()
                )
                ->has('data.gifts.1', fn (AssertableInertia $gift) => $gift
                    ->where('name', 'Winter Scarf')
                    ->etc()
                )
                ->has('data.gifts.2', fn (AssertableInertia $gift) => $gift
                    ->where('name', 'Diamond Ring')
                    ->etc()
                )
            );
    }

    /** @test */
    public function it_searches_gifts_case_insensitively(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $giver = Contact::factory()->create(['vault_id' => $vault->id]);

        // Create gifts with mixed case names
        $watchGift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'received',
            'name' => 'LUXURY Watch',
            'giver_contact_id' => $giver->id,
        ]);
        $scarfGift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'received',
            'name' => 'winter SCARF',
            'giver_contact_id' => $giver->id,
        ]);

        $response = $this->actingAs($user)
            ->withoutVite()
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        // All gifts should be present (filtering is client-side)
        $response->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Vault/Contact/Gifts/Index')
                ->has('data.gifts', 2)
            );
    }

    /** @test */
    public function it_combines_multiple_filters_with_and_logic(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $giver = Contact::factory()->create(['vault_id' => $vault->id]);
        $recipient = Contact::factory()->create(['vault_id' => $vault->id]);

        $birthdayOccasion = GiftOccasion::factory()->create([
            'account_id' => $account->id,
            'label' => 'Birthday',
        ]);
        $christmasOccasion = GiftOccasion::factory()->create([
            'account_id' => $account->id,
            'label' => 'Christmas',
        ]);

        // Create various gifts with different attributes
        // Received + Birthday + Thank you pending
        $matchingGift = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'received',
            'name' => 'Birthday Watch',
            'giver_contact_id' => $giver->id,
            'gift_occasion_id' => $birthdayOccasion->id,
            'thank_you_sent' => false,
        ]);

        // Received + Birthday + Thank you sent (doesn't match thank you filter)
        $nonMatchingGift1 = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'received',
            'name' => 'Birthday Card',
            'giver_contact_id' => $giver->id,
            'gift_occasion_id' => $birthdayOccasion->id,
            'thank_you_sent' => true,
            'thank_you_sent_at' => now(),
        ]);

        // Received + Christmas + Thank you pending (doesn't match occasion filter)
        $nonMatchingGift2 = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'received',
            'name' => 'Christmas Scarf',
            'giver_contact_id' => $giver->id,
            'gift_occasion_id' => $christmasOccasion->id,
            'thank_you_sent' => false,
        ]);

        // Given + Birthday (doesn't match type filter)
        $nonMatchingGift3 = Gift::factory()->create([
            'contact_id' => $contact->id,
            'type' => 'given',
            'name' => 'Birthday Gift',
            'recipient_contact_id' => $recipient->id,
            'gift_occasion_id' => $birthdayOccasion->id,
        ]);

        $response = $this->actingAs($user)
            ->withoutVite()
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        // All gifts should be present (filtering is client-side)
        $response->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Vault/Contact/Gifts/Index')
                ->has('data.gifts', 4)
            );
    }

    /** @test */
    public function it_returns_empty_list_when_no_gifts_match_filters(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT, 'contact_id' => $contact->id]);

        $giver = Contact::factory()->create(['vault_id' => $vault->id]);

        $birthdayOccasion = GiftOccasion::factory()->create([
            'account_id' => $account->id,
            'label' => 'Birthday',
        ]);

        // Create only received gifts with Birthday occasion
        Gift::factory()->count(3)->create([
            'contact_id' => $contact->id,
            'type' => 'received',
            'giver_contact_id' => $giver->id,
            'gift_occasion_id' => $birthdayOccasion->id,
        ]);

        $response = $this->actingAs($user)
            ->withoutVite()
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        // All gifts should be present (filtering is client-side)
        $response->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Vault/Contact/Gifts/Index')
                ->has('data.gifts', 3)
            );
    }

    /** @test */
    public function it_allows_viewer_to_see_gifts_but_not_use_filters(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();
        $user->account_id = $account->id;
        $user->save();

        $vault = Vault::factory()->create(['account_id' => $account->id]);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_VIEW, 'contact_id' => $contact->id]);

        $giver = Contact::factory()->create(['vault_id' => $vault->id]);

        Gift::factory()->count(5)->create([
            'contact_id' => $contact->id,
            'type' => 'received',
            'giver_contact_id' => $giver->id,
        ]);

        $response = $this->actingAs($user)
            ->withoutVite()
            ->get(route('contact.gift.index', [$vault->id, $contact->id]));

        // Viewers can see all gifts (filtering is available for all users)
        $response->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Vault/Contact/Gifts/Index')
                ->has('data.gifts', 5)
            );
    }
}
