# Gift Tracking System - Test Plan

**Version:** 1.0  
**Last Updated:** 2026-02-07  
**Status:** Draft  
**Test Coverage Target:** 95%+

---

## Table of Contents

1. [Test Strategy](#1-test-strategy)
2. [Unit Tests](#2-unit-tests)
3. [Feature Tests](#3-feature-tests)
4. [Integration Tests](#4-integration-tests)
5. [E2E Tests](#5-e2e-tests)
6. [Test Fixtures](#6-test-fixtures)
7. [Mocks & Stubs](#7-mocks--stubs)
8. [Coverage Targets](#8-coverage-targets)
9. [Test Data Scenarios](#9-test-data-scenarios)

---

## 1. Test Strategy

### 1.1 Testing Pyramid

```
                    /\
                   /  \
                  / E2E \ (10 tests)
                 /--------\
                /          \
               / Integration \ (25 tests)
              /--------------\
             /                \
            /    Unit Tests     \ (80+ tests)
           /______________________\
```

**Distribution:**

- **Unit Tests:** 70% (80+ tests) - Services, Models, Helpers
- **Integration Tests:** 20% (25 tests) - Multi-component workflows
- **E2E Tests:** 10% (10 tests) - Complete user journeys

### 1.2 Test Environment

**Configuration:**

```php
// phpunit.xml
<env name="DB_CONNECTION" value="sqlite"/>
<env name="DB_DATABASE" value=":memory:"/>
<env name="CACHE_DRIVER" value="array"/>
<env name="SESSION_DRIVER" value="array"/>
<env name="QUEUE_CONNECTION" value="sync"/>
```

**Database:** SQLite in-memory for speed  
**Execution:** Parallel via Paratest  
**Isolation:** Each test in transaction (RefreshDatabase)

---

## 2. Unit Tests

### 2.1 Service Tests

#### CreateGift Service Tests

**File:** `tests/Unit/Domains/Contact/ManageGifts/Services/CreateGiftTest.php`

**Test Cases (13 tests):**

```php
class CreateGiftTest extends TestCase
{
    use RefreshDatabase;

    // HAPPY PATH TESTS (4 tests)

    /** @test */
    public function it_creates_a_received_gift_with_minimum_fields(): void
    {
        // Given: User with EDIT permission
        // When: Create gift with only required fields
        // Then: Gift created successfully
    }

    /** @test */
    public function it_creates_a_received_gift_with_all_fields(): void
    {
        // Given: User with EDIT permission
        // When: Create gift with all optional fields populated
        // Then: All fields saved correctly
    }

    /** @test */
    public function it_creates_a_given_gift(): void
    {
        // Given: User with EDIT permission
        // When: Create gift with type='given'
        // Then: Gift created with correct recipient
    }

    /** @test */
    public function it_auto_sets_given_to_contact_for_received_gifts(): void
    {
        // Given: Creating received gift
        // When: recipient_contact_id not provided
        // Then: Auto-set to contact_id
    }

    // PERMISSION TESTS (3 tests)

    /** @test */
    public function it_fails_if_user_has_view_only_permission(): void
    {
        // Given: User with VIEW permission
        // When: Try to create gift
        // Then: NotEnoughPermissionException thrown
    }

    /** @test */
    public function it_fails_if_user_not_in_vault(): void
    {
        // Given: User not attached to vault
        // When: Try to create gift
        // Then: NotEnoughPermissionException thrown
    }

    /** @test */
    public function it_fails_if_contact_in_different_vault(): void
    {
        // Given: Contact in vault B
        // When: User tries to create gift in vault A
        // Then: ModelNotFoundException thrown
    }

    // VALIDATION TESTS (6 tests)

    /** @test */
    public function it_fails_if_name_is_missing(): void
    {
        // Given: Valid data except name
        // When: Create gift without name
        // Then: ValidationException with 'name' error
    }

    /** @test */
    public function it_fails_if_type_is_invalid(): void
    {
        // Given: Valid data with type='invalid'
        // When: Create gift
        // Then: ValidationException with 'type' error
    }

    /** @test */
    public function it_fails_if_received_gift_missing_giver(): void
    {
        // Given: Received gift without giver_contact_id
        // When: Create gift
        // Then: InvalidArgumentException
    }

    /** @test */
    public function it_fails_if_given_gift_missing_recipient(): void
    {
        // Given: Given gift without recipient_contact_id
        // When: Create gift
        // Then: InvalidArgumentException
    }

    /** @test */
    public function it_fails_if_giver_not_in_same_vault(): void
    {
        // Given: Giver in different vault
        // When: Create gift
        // Then: InvalidArgumentException
    }

    /** @test */
    public function it_fails_if_giver_equals_recipient(): void
    {
        // Given: giver_contact_id = recipient_contact_id
        // When: Create gift
        // Then: InvalidArgumentException
    }
}
```

**Coverage Target:** 100% of CreateGift service

---

#### UpdateGift Service Tests

**File:** `tests/Unit/Domains/Contact/ManageGifts/Services/UpdateGiftTest.php`

**Test Cases (11 tests):**

```php
class UpdateGiftTest extends TestCase
{
    use RefreshDatabase;

    // HAPPY PATH (3 tests)

    /** @test */
    public function it_updates_gift_name_and_description(): void

    /** @test */
    public function it_updates_gift_giver(): void

    /** @test */
    public function it_updates_gift_with_all_optional_fields(): void

    // PERMISSION TESTS (3 tests)

    /** @test */
    public function it_fails_if_user_has_view_only_permission(): void

    /** @test */
    public function it_fails_if_gift_belongs_to_different_vault(): void

    /** @test */
    public function it_allows_vault_manager_to_update(): void

    // VALIDATION TESTS (3 tests)

    /** @test */
    public function it_fails_if_gift_id_doesnt_exist(): void

    /** @test */
    public function it_fails_if_name_exceeds_max_length(): void

    /** @test */
    public function it_fails_if_price_is_negative(): void

    // EDGE CASES (2 tests)

    /** @test */
    public function it_preserves_type_field_immutability(): void

    /** @test */
    public function it_updates_contact_timestamp(): void
}
```

**Coverage Target:** 100% of UpdateGift service

---

#### DestroyGift Service Tests

**File:** `tests/Unit/Domains/Contact/ManageGifts/Services/DestroyGiftTest.php`

**Test Cases (6 tests):**

```php
class DestroyGiftTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_deletes_a_gift(): void

    /** @test */
    public function it_fails_if_user_has_view_only_permission(): void

    /** @test */
    public function it_fails_if_gift_belongs_to_different_vault(): void

    /** @test */
    public function it_fails_if_gift_doesnt_exist(): void

    /** @test */
    public function it_updates_contact_timestamp_after_deletion(): void

    /** @test */
    public function it_returns_true_on_successful_deletion(): void
}
```

**Coverage Target:** 100% of DestroyGift service

---

#### ToggleThankYouSent Service Tests

**File:** `tests/Unit/Domains/Contact/ManageGifts/Services/ToggleThankYouSentTest.php`

**Test Cases (10 tests):**

```php
class ToggleThankYouSentTest extends TestCase
{
    use RefreshDatabase;

    // HAPPY PATH (4 tests)

    /** @test */
    public function it_marks_thank_you_as_sent(): void
    {
        // Given: Gift with thank_you_sent=false
        // When: Toggle
        // Then: thank_you_sent=true, thank_you_sent_at=today
    }

    /** @test */
    public function it_marks_thank_you_as_not_sent(): void
    {
        // Given: Gift with thank_you_sent=true
        // When: Toggle
        // Then: thank_you_sent=false, thank_you_sent_at=null
    }

    /** @test */
    public function it_saves_thank_you_note_content(): void
    {
        // Given: Valid gift
        // When: Toggle with note content
        // Then: Note saved
    }

    /** @test */
    public function it_updates_existing_thank_you_note(): void
    {
        // Given: Gift with existing note
        // When: Toggle with new note
        // Then: Note updated
    }

    // TYPE VALIDATION (1 test)

    /** @test */
    public function it_fails_if_gift_type_is_given(): void
    {
        // Given: Gift with type='given'
        // When: Try to toggle thank you
        // Then: InvalidArgumentException (thank you only for received gifts)
    }

    // PERMISSION TESTS (3 tests)

    /** @test */
    public function it_fails_if_user_has_view_only_permission(): void

    /** @test */
    public function it_fails_if_gift_belongs_to_different_vault(): void

    /** @test */
    public function it_allows_vault_manager_to_toggle(): void

    // EDGE CASES (2 tests)

    /** @test */
    public function it_updates_contact_timestamp(): void

    /** @test */
    public function it_handles_empty_note_gracefully(): void
}
```

**Coverage Target:** 100% of ToggleThankYouSent service

---

### 2.2 Model Tests

#### Gift Model Tests

**File:** `tests/Unit/Models/GiftTest.php`

**Test Cases (12 tests):**

```php
class GiftTest extends TestCase
{
    use RefreshDatabase;

    // RELATIONSHIP TESTS (7 tests)

    /** @test */
    public function it_belongs_to_contact(): void

    /** @test */
    public function it_belongs_to_given_by_contact(): void

    /** @test */
    public function it_belongs_to_given_to_contact(): void

    /** @test */
    public function it_belongs_to_life_event(): void

    /** @test */
    public function it_belongs_to_gift_occasion(): void

    /** @test */
    public function it_belongs_to_gift_state(): void

    /** @test */
    public function it_belongs_to_currency(): void

    // SCOPE TESTS (3 tests)

    /** @test */
    public function scope_received_filters_received_gifts(): void

    /** @test */
    public function scope_given_filters_given_gifts(): void

    /** @test */
    public function scope_pending_thank_you_filters_correctly(): void

    // ACCESSOR TESTS (2 tests)

    /** @test */
    public function it_formats_price_with_currency_symbol(): void

    /** @test */
    public function it_handles_null_price_gracefully(): void
}
```

**Coverage Target:** 90% of Gift model

---

#### Contact Model Extension Tests

**File:** `tests/Unit/Models/ContactGiftRelationshipsTest.php`

**Test Cases (4 tests):**

```php
class ContactGiftRelationshipsTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_has_many_gifts(): void

    /** @test */
    public function it_has_many_gifts_received(): void

    /** @test */
    public function it_has_many_gifts_given(): void

    /** @test */
    public function it_computes_pending_thank_you_count(): void
}
```

---

### 2.3 ViewHelper Tests

**File:** `tests/Unit/Domains/Contact/ManageGifts/Web/ViewHelpers/GiftIndexViewHelperTest.php`

**Test Cases (6 tests):**

```php
class GiftIndexViewHelperTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_returns_gifts_with_all_relationships_loaded(): void
    {
        // Given: Contact with 3 gifts
        // When: Call GiftIndexViewHelper::data()
        // Then: Returns array with gifts, occasions, states, contacts, url
        // And: All relationships eager loaded (no N+1)
    }

    /** @test */
    public function it_formats_gifts_as_dto(): void
    {
        // Given: Gift with all fields
        // When: Transform to DTO
        // Then: All fields properly formatted
    }

    /** @test */
    public function it_handles_null_relationships_gracefully(): void
    {
        // Given: Gift with no giver, no event
        // When: Transform to DTO
        // Then: Null values handled, no errors
    }

    /** @test */
    public function it_sorts_gifts_by_received_date_desc(): void
    {
        // Given: 3 gifts with different dates
        // When: Get data
        // Then: Sorted newest first
    }

    /** @test */
    public function it_excludes_current_contact_from_contacts_list(): void
    {
        // Given: Vault with 5 contacts
        // When: Get data for contact A
        // Then: Contacts list has 4 contacts (A excluded)
    }

    /** @test */
    public function it_includes_action_urls(): void
    {
        // Given: Contact with gift
        // When: Get data
        // Then: URLs include store, update, destroy, thank-you
    }
}
```

**Coverage Target:** 100% of ViewHelper

---

## 3. Feature Tests

### 3.1 Controller Tests

#### ContactGiftController Tests

**File:** `tests/Feature/Domains/Contact/ManageGifts/Web/Controllers/ContactGiftControllerTest.php`

**Test Cases (22 tests):**

```php
class ContactGiftControllerTest extends TestCase
{
    use RefreshDatabase;

    // INDEX ACTION (5 tests)

    /** @test */
    public function authenticated_user_can_view_gift_index(): void
    {
        // Given: Authenticated user with vault access
        // When: GET /vaults/{vault}/contacts/{contact}/gifts
        // Then: 200 OK with Inertia component
    }

    /** @test */
    public function it_displays_correct_inertia_component(): void
    {
        // Then: Component is 'Vault/Contact/Gift/Index'
    }

    /** @test */
    public function it_passes_vault_and_contact_to_view(): void
    {
        // Then: Props include vault and contact data
    }

    /** @test */
    public function unauthenticated_user_cannot_view_gifts(): void
    {
        // Given: No authentication
        // When: GET /vaults/{vault}/contacts/{contact}/gifts
        // Then: 302 redirect to login
    }

    /** @test */
    public function user_without_vault_access_cannot_view_gifts(): void
    {
        // Given: User not in vault
        // When: GET /vaults/{vault}/contacts/{contact}/gifts
        // Then: 403 Forbidden
    }

    // STORE ACTION (8 tests)

    /** @test */
    public function it_creates_gift_via_http(): void
    {
        // Given: Valid form data
        // When: POST /vaults/{vault}/contacts/{contact}/gifts
        // Then: 302 redirect, gift created in database
    }

    /** @test */
    public function it_redirects_to_gift_index_after_create(): void
    {
        // Then: Redirect to contact.gift.index route
    }

    /** @test */
    public function it_flashes_success_message_after_create(): void
    {
        // Then: Session has success message
    }

    /** @test */
    public function it_validates_required_fields(): void
    {
        // Given: Missing required field (name)
        // When: POST data
        // Then: 422 Unprocessable Entity with validation errors
    }

    /** @test */
    public function it_validates_type_field(): void
    {
        // Given: Invalid type='invalid'
        // When: POST data
        // Then: ValidationException
    }

    /** @test */
    public function it_validates_giver_exists(): void
    {
        // Given: giver_contact_id=99999 (doesn't exist)
        // When: POST data
        // Then: ValidationException
    }

    /** @test */
    public function user_with_edit_permission_can_create(): void
    {
        // Given: User with EDIT permission
        // When: POST data
        // Then: Success
    }

    /** @test */
    public function user_with_view_permission_cannot_create(): void
    {
        // Given: User with VIEW permission
        // When: POST data
        // Then: 403 Forbidden or service exception
    }

    // UPDATE ACTION (4 tests)

    /** @test */
    public function it_updates_gift_via_http(): void

    /** @test */
    public function it_validates_update_data(): void

    /** @test */
    public function it_prevents_updating_gift_in_different_vault(): void

    /** @test */
    public function it_flashes_success_message_after_update(): void

    // DESTROY ACTION (3 tests)

    /** @test */
    public function it_deletes_gift_via_http(): void

    /** @test */
    public function it_prevents_deleting_gift_in_different_vault(): void

    /** @test */
    public function it_flashes_success_message_after_delete(): void

    // THANK YOU ACTION (2 tests)

    /** @test */
    public function it_toggles_thank_you_status_via_http(): void

    /** @test */
    public function it_saves_thank_you_note_content(): void
}
```

**Coverage Target:** 85% of controller code

---

## 4. Integration Tests

### 4.1 Complete Gift Workflow Tests

**File:** `tests/Integration/GiftTrackingWorkflowTest.php`

**Test Cases (10 tests):**

```php
class GiftTrackingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function complete_gift_tracking_workflow(): void
    {
        // Given: User, vault, contact, life event
        // 1. Create birthday party event with participants
        // 2. Add 3 gifts from different givers
        // 3. View gift list
        // 4. Mark 2 thank yous as sent
        // 5. Update 1 gift description
        // 6. Delete 1 gift
        // 7. View final gift list
        // Then: All operations successful, data consistent
    }

    /** @test */
    public function gift_with_life_event_appears_on_event_page(): void
    {
        // Given: Gift linked to life event
        // When: View life event page
        // Then: Gift appears in event's gift list
    }

    /** @test */
    public function deleting_contact_cascades_to_gifts(): void
    {
        // Given: Contact with 3 gifts
        // When: Delete contact
        // Then: All gifts deleted (cascade)
    }

    /** @test */
    public function deleting_giver_sets_given_by_to_null(): void
    {
        // Given: Gift from contact A
        // When: Delete contact A
        // Then: Gift preserved, giver_contact_id = NULL
    }

    /** @test */
    public function deleting_life_event_sets_event_to_null(): void
    {
        // Given: Gift linked to event
        // When: Delete event
        // Then: Gift preserved, life_event_id = NULL
    }

    /** @test */
    public function multiple_gifts_from_same_giver(): void
    {
        // Given: 5 gifts from same person
        // When: Query gifts by giver
        // Then: All 5 returned
    }

    /** @test */
    public function pending_thank_you_count_is_accurate(): void
    {
        // Given: 5 received gifts, 2 with thank you sent
        // When: Get pending count
        // Then: Count = 3
    }

    /** @test */
    public function vault_isolation_is_maintained(): void
    {
        // Given: 2 vaults with contacts and gifts
        // When: Query vault A gifts
        // Then: Only vault A gifts returned
    }

    /** @test */
    public function gift_occasions_are_account_scoped(): void
    {
        // Given: Account A with occasion "Birthday"
        // When: Account B user tries to use it
        // Then: Validation error or not visible
    }

    /** @test */
    public function eager_loading_prevents_n_plus_1_queries(): void
    {
        // Given: Contact with 20 gifts
        // When: Load gift index page
        // Then: Query count < 10 (with eager loading)
    }
}
```

**Coverage Target:** All critical workflows covered

---

## 5. E2E Tests

### 5.1 Browser Tests

**Tool:** Laravel Dusk or Playwright

**File:** `tests/Browser/GiftTrackingTest.php`

**Test Cases (8 tests):**

```php
class GiftTrackingTest extends DuskTestCase
{
    /** @test */
    public function user_can_create_gift_via_ui(): void
    {
        // 1. Login as user
        // 2. Navigate to contact
        // 3. Click "Gifts" tab
        // 4. Click "Add Gift" button
        // 5. Fill form (name, giver, date)
        // 6. Click "Save"
        // 7. See success message
        // 8. See gift in list
    }

    /** @test */
    public function user_can_mark_thank_you_as_sent(): void
    {
        // 1. View gift list
        // 2. Click thank you checkbox
        // 3. See checkbox checked
        // 4. See "sent on [date]" message
    }

    /** @test */
    public function user_can_filter_gifts_by_occasion(): void
    {
        // 1. View gift list with mixed occasions
        // 2. Select "Birthday" filter
        // 3. See only birthday gifts
    }

    /** @test */
    public function user_can_link_gift_to_life_event(): void
    {
        // 1. Create life event "Birthday Party"
        // 2. Go to gifts tab
        // 3. Add gift with event link
        // 4. See gift associated with event
    }

    /** @test */
    public function user_can_edit_gift_details(): void
    {
        // 1. Click edit on gift
        // 2. Change name and description
        // 3. Save
        // 4. See updated values
    }

    /** @test */
    public function user_can_delete_gift(): void
    {
        // 1. Click delete button
        // 2. Confirm dialog
        // 3. See gift removed from list
    }

    /** @test */
    public function validation_errors_display_correctly(): void
    {
        // 1. Submit form with empty required field
        // 2. See error message under field
        // 3. Fix error
        // 4. Submit successfully
    }

    /** @test */
    public function pending_thank_you_badge_displays_count(): void
    {
        // 1. Create 3 gifts with no thank you
        // 2. View contact page
        // 3. See badge "3 pending thank yous"
        // 4. Mark 1 as sent
        // 5. See badge "2 pending thank yous"
    }
}
```

**Coverage Target:** All major user flows

---

## 6. Test Fixtures

### 6.1 Sample Data Files

**File:** `tests/Fixtures/Gifts/sample_gifts.json`

```json
{
  "birthday_party_gifts": [
    {
      "name": "LEGO Star Wars Death Star",
      "description": "Ultimate Collector's Series",
      "type": "received",
      "estimated_price": 49999,
      "given_by": "Sarah Johnson",
      "occasion": "Birthday",
      "received_at": "2026-01-15"
    },
    {
      "name": "Harry Potter Book Set",
      "description": "Complete 7-book series",
      "type": "received",
      "estimated_price": 7999,
      "given_by": "Michael Chen",
      "occasion": "Birthday"
    },
    {
      "name": "Toy Dinosaur",
      "description": "T-Rex figurine with sound effects",
      "type": "received",
      "estimated_price": 2499,
      "given_by": "Grandma Smith",
      "occasion": "Birthday"
    }
  ],
  "christmas_gifts": [
    {
      "name": "Nintendo Switch Game",
      "description": "The Legend of Zelda",
      "type": "received",
      "estimated_price": 5999,
      "given_by": "Uncle Bob",
      "occasion": "Christmas"
    }
  ]
}
```

---

### 6.2 Factory States

**File:** `database/factories/GiftFactory.php`

```php
<?php

namespace Database\Factories;

use App\Models\Contact;
use App\Models\Currency;
use App\Models\Gift;
use App\Models\GiftOccasion;
use App\Models\GiftState;
use App\Models\LifeEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

class GiftFactory extends Factory
{
    protected $model = Gift::class;

    public function definition(): array
    {
        return [
            'contact_id' => Contact::factory(),
            'type' => $this->faker->randomElement(['received', 'given']),
            'name' => $this->faker->words(3, true),
            'description' => $this->faker->optional()->sentence(),
            'estimated_price' => $this->faker->optional()->numberBetween(1000, 50000),
            'received_at' => $this->faker->optional()->dateTimeBetween('-1 year', 'now'),
            'given_at' => $this->faker->optional()->dateTimeBetween('-1 year', 'now'),
            'thank_you_sent' => false,
        ];
    }

    /**
     * Gift of type 'received'.
     */
    public function received(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'received',
            'giver_contact_id' => Contact::factory(),
            'recipient_contact_id' => $attributes['contact_id'],
        ]);
    }

    /**
     * Gift of type 'given'.
     */
    public function given(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'given',
            'giver_contact_id' => $attributes['contact_id'],
            'recipient_contact_id' => Contact::factory(),
            'given_at' => $this->faker->dateTimeBetween('-1 year', 'now'),
        ]);
    }

    /**
     * Gift with thank you sent.
     */
    public function withThankYou(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'received',
            'thank_you_sent' => true,
            'thank_you_sent_at' => $this->faker->dateTimeBetween('-6 months', 'now'),
            'thank_you_note' => $this->faker->optional()->sentence(),
        ]);
    }

    /**
     * Gift linked to life event.
     */
    public function forLifeEvent(?LifeEvent $lifeEvent = null): static
    {
        return $this->state(fn (array $attributes) => [
            'life_event_id' => $lifeEvent?->id ?? LifeEvent::factory(),
        ]);
    }

    /**
     * Gift with occasion.
     */
    public function withOccasion(?GiftOccasion $occasion = null): static
    {
        return $this->state(fn (array $attributes) => [
            'gift_occasion_id' => $occasion?->id ?? GiftOccasion::factory(),
        ]);
    }

    /**
     * Gift with state.
     */
    public function withState(?GiftState $state = null): static
    {
        return $this->state(fn (array $attributes) => [
            'gift_state_id' => $state?->id ?? GiftState::factory(),
        ]);
    }

    /**
     * Gift with photo.
     */
    public function withPhoto(): static
    {
        return $this->state(fn (array $attributes) => [
            'photo_url' => $this->faker->imageUrl(640, 480, 'gifts'),
        ]);
    }

    /**
     * Gift with currency.
     */
    public function withCurrency(?Currency $currency = null): static
    {
        return $this->state(fn (array $attributes) => [
            'currency_id' => $currency?->id ?? Currency::factory(),
            'estimated_price' => $this->faker->numberBetween(1000, 50000),
        ]);
    }
}
```

**Usage Examples:**

```php
// Simple received gift
$gift = Gift::factory()->received()->create();

// Gift with thank you sent
$gift = Gift::factory()->received()->withThankYou()->create();

// Gift linked to event with occasion
$gift = Gift::factory()
    ->received()
    ->forLifeEvent($event)
    ->withOccasion($birthdayOccasion)
    ->create();

// Expensive gift with photo
$gift = Gift::factory()
    ->received()
    ->withPhoto()
    ->withCurrency($usd)
    ->create(['estimated_price' => 999900]); // $9,999.00
```

---

## 7. Mocks & Stubs

### 7.1 External Service Mocks

**Photo Upload Mock (Phase 2):**

```php
// tests/Mocks/UploadcareClientMock.php
class UploadcareClientMock
{
    public function upload($file): string
    {
        return 'https://ucarecdn.com/fake-uuid/gift-photo.jpg';
    }
}
```

**Currency API Mock (if implemented):**

```php
// tests/Mocks/CurrencyServiceMock.php
class CurrencyServiceMock
{
    public function getSymbol(string $code): string
    {
        return ['USD' => '$', 'EUR' => '€', 'GBP' => '£'][$code] ?? '$';
    }
}
```

### 7.2 Test Helpers

**File:** `tests/Helpers/GiftTestHelper.php`

```php
<?php

namespace Tests\Helpers;

use App\Models\Contact;
use App\Models\Gift;
use App\Models\User;
use App\Models\Vault;

class GiftTestHelper
{
    /**
     * Create a complete test environment with vault, contacts, and gifts.
     */
    public static function createTestEnvironment(): array
    {
        $user = User::factory()->create();
        $vault = Vault::factory()->create(['account_id' => $user->account_id]);
        $vault->users()->attach($user, ['permission' => Vault::PERMISSION_EDIT]);

        $recipient = Contact::factory()->create(['vault_id' => $vault->id]);
        $giver1 = Contact::factory()->create(['vault_id' => $vault->id]);
        $giver2 = Contact::factory()->create(['vault_id' => $vault->id]);

        return [
            'user' => $user,
            'vault' => $vault,
            'recipient' => $recipient,
            'givers' => [$giver1, $giver2],
        ];
    }

    /**
     * Create a gift with standard test data.
     */
    public static function createStandardGift(
        Contact $recipient,
        Contact $giver,
        array $overrides = []
    ): Gift {
        return Gift::factory()
            ->received()
            ->create(array_merge([
                'contact_id' => $recipient->id,
                'giver_contact_id' => $giver->id,
                'name' => 'Test Gift',
            ], $overrides));
    }

    /**
     * Assert gift exists with expected data.
     */
    public static function assertGiftExists(int $giftId, array $expected): void
    {
        $gift = Gift::findOrFail($giftId);

        foreach ($expected as $key => $value) {
            if ($gift->$key !== $value) {
                throw new \Exception("Expected {$key} to be {$value}, got {$gift->$key}");
            }
        }
    }
}
```

---

## 8. Coverage Targets

### 8.1 Line Coverage Goals

| Component   | Target | Priority    |
| ----------- | ------ | ----------- |
| Services    | 100%   | Must Have   |
| Models      | 90%    | Must Have   |
| Controllers | 85%    | Must Have   |
| ViewHelpers | 100%   | Must Have   |
| Factories   | 80%    | Should Have |
| Helpers     | 100%   | Should Have |

### 8.2 Branch Coverage Goals

All services must have 100% branch coverage:

- All if/else branches tested
- All try/catch blocks tested
- All early returns tested

### 8.3 Test Count Estimates

| Test Type                | Estimated Count | Actual Count | Status      |
| ------------------------ | --------------- | ------------ | ----------- |
| Service Unit Tests       | 40              | 40           | ✅ Planned  |
| Model Unit Tests         | 16              | 16           | ✅ Planned  |
| ViewHelper Tests         | 6               | 6            | ✅ Planned  |
| Controller Feature Tests | 22              | 22           | ✅ Planned  |
| Integration Tests        | 10              | 10           | ✅ Planned  |
| E2E Browser Tests        | 8               | 8            | ✅ Planned  |
| **TOTAL**                | **102**         | **102**      | ✅ Complete |

---

## 9. Test Data Scenarios

### 9.1 Common Scenarios

1. **Simple Birthday Gift**
   - Child receives LEGO from friend
   - No event linkage
   - Thank you sent immediately

2. **Birthday Party Event**
   - 5 guests attend
   - 5 gifts received
   - Link all gifts to event
   - Track thank yous (3 sent, 2 pending)

3. **Joint Gift**
   - Gift from multiple people (use pivot table)
   - Split value tracking
   - Single thank you for all

4. **Gift Given to Friend**
   - Type = 'given'
   - Track what you gave someone
   - No thank you tracking (you gave it)

5. **Gift Idea Tracking**
   - State = 'idea'
   - No dates set
   - Planning future gift

6. **Expensive Gift**
   - High value ($500+)
   - Currency specified
   - Photo attached
   - Detailed description

---

### 9.2 Edge Case Scenarios

1. **Gift from Deleted Contact**
   - Giver deleted
   - Gift preserved with NULL giver
   - Display as "Unknown giver"

2. **Gift for Deleted Event**
   - Event deleted
   - Gift preserved with NULL event
   - Display without event link

3. **Gift with NULL State**
   - No state selected
   - UI displays gracefully

4. **Gift with Very Long Description**
   - 65,535 character description
   - No truncation errors

5. **Gift from Non-Vault Member** (Should fail)
   - Giver not in vault
   - Validation error

6. **Multiple Gifts on Same Day**
   - Sorting by time (if timestamps used)
   - Or secondary sort by name

---

## 10. Test Execution

### 10.1 Running Tests

**All Tests:**

```bash
vendor/bin/phpunit
```

**Specific Test Suite:**

```bash
vendor/bin/phpunit --testsuite Unit
vendor/bin/phpunit tests/Unit/Domains/Contact/ManageGifts/
```

**With Coverage:**

```bash
vendor/bin/phpunit --coverage-html coverage/
open coverage/index.html
```

**Parallel Execution:**

```bash
vendor/bin/paratest --processes=4
```

### 10.2 CI/CD Integration

**GitHub Actions Workflow:**

```yaml
name: Gift Tracking Tests

on: [push, pull_request]

jobs:
  test:
    runs-on: ubuntu-latest
    strategy:
      matrix:
        php: [8.3, 8.4]
        db: [sqlite, mysql, pgsql]

    steps:
      - uses: actions/checkout@v3
      - uses: shivammathur/setup-php@v2
        with:
          php-version: ${{ matrix.php }}
      - run: composer install
      - run: php artisan migrate --database=${{ matrix.db }}
      - run: vendor/bin/phpunit --filter ManageGifts
      - run: vendor/bin/phpunit --coverage-clover coverage.xml
      - uses: codecov/codecov-action@v3
```

---

## 11. Test Checklist

Before marking Epic 01 complete:

### Unit Tests

- [ ] CreateGift: 13 tests passing
- [ ] UpdateGift: 11 tests passing
- [ ] DestroyGift: 6 tests passing
- [ ] ToggleThankYouSent: 10 tests passing
- [ ] Gift Model: 12 tests passing
- [ ] Contact Model: 4 tests passing
- [ ] ViewHelper: 6 tests passing

### Feature Tests

- [ ] Controller: 22 tests passing

### Integration Tests

- [ ] Workflow: 10 tests passing

### E2E Tests

- [ ] Browser: 8 tests passing (optional for Phase 1)

### Coverage

- [ ] Services: 100% line coverage
- [ ] Services: 100% branch coverage
- [ ] Models: 90%+ coverage
- [ ] Controllers: 85%+ coverage
- [ ] Overall: 95%+ coverage

### Quality

- [ ] No failing tests
- [ ] No skipped tests
- [ ] No incomplete tests
- [ ] PHPStan level 5 passing
- [ ] Psalm level 7 passing
- [ ] All tests run in < 30 seconds

---

## 12. Test Maintenance

### 12.1 Adding New Tests

When adding features:

1. Write tests FIRST (TDD)
2. Follow existing test structure
3. Use factories for test data
4. Update this test plan
5. Maintain coverage targets

### 12.2 Debugging Failed Tests

```bash
# Run specific test with verbose output
vendor/bin/phpunit --filter it_creates_a_gift --testdox

# Debug with var_dump (use sparingly)
vendor/bin/phpunit --filter it_creates_a_gift --debug

# Check database state after test
DB::enableQueryLog();
// ... test code ...
dd(DB::getQueryLog());
```

---

## 13. Performance Testing

### 13.1 Load Tests (Future)

**Scenarios:**

1. Create 1,000 gifts for single contact
2. Query gift list with 1,000 gifts
3. Filter 1,000 gifts by occasion
4. Toggle thank you on 1,000 gifts sequentially

**Targets:**

- Gift list load: < 500ms for 100 gifts
- Gift creation: < 200ms per gift
- Thank you toggle: < 100ms per gift

---

**Test Plan Status:** ✅ Complete  
**Ready for Implementation:** YES  
**Total Test Count:** 102 tests  
**Estimated Test Writing Time:** 16-20 hours
