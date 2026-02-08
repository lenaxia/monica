# E2E Test Implementation - Gift Tracking Feature

## Overview

This document provides detailed end-to-end (E2E) test implementation guidance for the Gift Tracking feature. E2E tests validate complete user workflows from browser interaction through backend processing and database persistence.

## Test Framework Selection

### Recommended: Laravel Dusk (Primary)

Monica already uses Laravel Dusk for E2E testing. This maintains consistency with existing test infrastructure.

**Advantages:**

- Native Laravel integration
- Existing setup in Monica codebase
- Access to Laravel helpers and database assertions
- ChromeDriver included

**Location:** `tests/E2E/`

### Alternative: Cypress (Secondary)

For JavaScript-heavy frontend testing if needed.

---

## Test Environment Setup

### 1. Database Configuration

```php
// tests/E2E/GiftTestCase.php
<?php

namespace Tests\E2E;

use Laravel\Dusk\TestCase as BaseTestCase;
use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Illuminate\Foundation\Testing\DatabaseMigrations;

abstract class GiftTestCase extends BaseTestCase
{
    use DatabaseMigrations;

    /**
     * Prepare for Dusk test execution.
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Clear gift-related caches
        \Cache::tags(['gifts', 'life_events'])->flush();
    }

    /**
     * Create the RemoteWebDriver instance.
     */
    protected function driver(): RemoteWebDriver
    {
        $options = (new ChromeOptions)->addArguments([
            '--disable-gpu',
            '--headless',
            '--window-size=1920,1080',
            '--no-sandbox',
        ]);

        return RemoteWebDriver::create(
            'http://localhost:9515',
            DesiredCapabilities::chrome()->setCapability(
                ChromeOptions::CAPABILITY, $options
            )
        );
    }
}
```

### 2. Test Fixtures

```php
// tests/E2E/Fixtures/GiftFixtures.php
<?php

namespace Tests\E2E\Fixtures;

use App\Models\Account;
use App\Models\User;
use App\Models\Vault;
use App\Models\Contact;
use App\Models\LifeEvent;
use App\Models\Gift;
use App\Models\GiftOccasion;
use App\Models\GiftState;
use Illuminate\Support\Str;

trait GiftFixtures
{
    protected Account $account;
    protected User $user;
    protected Vault $vault;
    protected Contact $contact;
    protected Contact $giverContact;
    protected LifeEvent $lifeEvent;
    protected GiftOccasion $occasion;
    protected GiftState $state;

    /**
     * Set up complete test environment with all fixtures.
     */
    protected function setupGiftEnvironment(): void
    {
        // Create account
        $this->account = Account::factory()->create([
            'name' => 'E2E Test Account',
        ]);

        // Create user with MANAGE permission
        $this->user = User::factory()->create([
            'account_id' => $this->account->id,
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        // Create vault
        $this->vault = Vault::factory()->create([
            'account_id' => $this->account->id,
            'name' => 'Test Vault',
        ]);

        // Grant user MANAGE permission on vault
        $this->vault->users()->attach($this->user->id, [
            'permission' => Vault::PERMISSION_MANAGE,
            'contact_id' => null,
        ]);

        // Create contacts
        $this->contact = Contact::factory()->create([
            'vault_id' => $this->vault->id,
            'first_name' => 'John',
            'last_name' => 'Doe',
        ]);

        $this->giverContact = Contact::factory()->create([
            'vault_id' => $this->vault->id,
            'first_name' => 'Jane',
            'last_name' => 'Smith',
        ]);

        // Create life event (birthday party)
        $this->lifeEvent = LifeEvent::factory()->create([
            'contact_id' => $this->contact->id,
            'label' => 'Birthday Party 2025',
            'happened_at' => now()->subDays(7),
        ]);

        // Add participant to life event
        $this->lifeEvent->participants()->attach($this->giverContact->id);

        // Create gift occasion
        $this->occasion = GiftOccasion::factory()->create([
            'account_id' => $this->account->id,
            'label' => 'Birthday',
            'position' => 1,
        ]);

        // Create gift state
        $this->state = GiftState::factory()->create([
            'account_id' => $this->account->id,
            'label' => 'Purchased',
            'position' => 1,
        ]);
    }

    /**
     * Create a gift with default values.
     */
    protected function createTestGift(array $overrides = []): Gift
    {
        return Gift::factory()->create(array_merge([
            'vault_id' => $this->vault->id,
            'contact_id' => $this->contact->id,
            'giver_contact_id' => $this->giverContact->id,
            'recipient_contact_id' => $this->contact->id,
            'life_event_id' => $this->lifeEvent->id,
            'gift_occasion_id' => $this->occasion->id,
            'gift_state_id' => $this->state->id,
            'name' => 'LEGO Star Wars Set',
            'description' => 'Millennium Falcon Ultimate Collector Series',
            'amount' => 84999, // $849.99
            'currency' => 'USD',
            'type' => 'received',
            'is_an_idea' => false,
            'thank_you_sent' => false,
        ], $overrides));
    }
}
```

---

## Complete E2E Test Suite

### Test 1: Gift Creation Flow (Received Gift)

```php
// tests/E2E/Gift/CreateReceivedGiftTest.php
<?php

namespace Tests\E2E\Gift;

use Tests\E2E\GiftTestCase;
use Tests\E2E\Fixtures\GiftFixtures;
use Laravel\Dusk\Browser;

class CreateReceivedGiftTest extends GiftTestCase
{
    use GiftFixtures;

    /**
     * Test: User creates a received gift from life event.
     *
     * @test
     */
    public function user_can_create_received_gift_from_life_event(): void
    {
        $this->setupGiftEnvironment();

        $this->browse(function (Browser $browser) {
            $browser
                // Login
                ->visit('/login')
                ->type('email', 'test@example.com')
                ->type('password', 'password')
                ->press('Login')
                ->waitForLocation('/vaults')
                ->assertSee('Test Vault')

                // Navigate to contact
                ->visit("/vaults/{$this->vault->id}/contacts/{$this->contact->id}")
                ->waitForText('John Doe')

                // Navigate to life event
                ->clickLink('Life Events')
                ->waitForText('Birthday Party 2025')
                ->clickLink('Birthday Party 2025')

                // Open gift creation modal
                ->waitForText('Participants')
                ->assertSee('Jane Smith')
                ->click('@add-gift-button')
                ->waitFor('@gift-form-modal')

                // Fill gift form
                ->type('@gift-name-input', 'LEGO Star Wars Set')
                ->type('@gift-description-textarea', 'Millennium Falcon Ultimate Collector Series')
                ->select('@gift-type-select', 'received')
                ->select('@gift-occasion-select', $this->occasion->id)
                ->select('@giver-contact-select', $this->giverContact->id)
                ->type('@gift-amount-input', '849.99')
                ->select('@gift-currency-select', 'USD')
                ->select('@gift-state-select', $this->state->id)

                // Submit form
                ->press('@save-gift-button')
                ->waitUntilMissing('@gift-form-modal')

                // Verify gift appears in list
                ->waitForText('LEGO Star Wars Set')
                ->assertSee('Jane Smith')
                ->assertSee('$849.99')
                ->assertSee('Birthday')

                // Verify database record
                ->with(function () {
                    $this->assertDatabaseHas('gifts', [
                        'vault_id' => $this->vault->id,
                        'contact_id' => $this->contact->id,
                        'giver_contact_id' => $this->giverContact->id,
                        'recipient_contact_id' => $this->contact->id,
                        'life_event_id' => $this->lifeEvent->id,
                        'name' => 'LEGO Star Wars Set',
                        'amount' => 84999,
                        'currency' => 'USD',
                        'type' => 'received',
                        'thank_you_sent' => false,
                    ]);
                });
        });
    }

    /**
     * Test: Validation errors are displayed correctly.
     *
     * @test
     */
    public function gift_form_displays_validation_errors(): void
    {
        $this->setupGiftEnvironment();

        $this->browse(function (Browser $browser) {
            $browser
                ->loginAs($this->user)
                ->visit("/vaults/{$this->vault->id}/contacts/{$this->contact->id}/life-events/{$this->lifeEvent->id}")
                ->click('@add-gift-button')
                ->waitFor('@gift-form-modal')

                // Try to submit without required fields
                ->press('@save-gift-button')

                // Verify validation errors appear
                ->waitForText('The name field is required')
                ->assertSee('The giver contact field is required')
                ->assertSee('The recipient contact field is required')

                // Verify modal stays open
                ->assertVisible('@gift-form-modal');
        });
    }
}
```

### Test 2: Gift Update Flow

```php
// tests/E2E/Gift/UpdateGiftTest.php
<?php

namespace Tests\E2E\Gift;

use Tests\E2E\GiftTestCase;
use Tests\E2E\Fixtures\GiftFixtures;
use Laravel\Dusk\Browser;

class UpdateGiftTest extends GiftTestCase
{
    use GiftFixtures;

    /**
     * Test: User updates gift details.
     *
     * @test
     */
    public function user_can_update_gift_details(): void
    {
        $this->setupGiftEnvironment();
        $gift = $this->createTestGift();

        $this->browse(function (Browser $browser) use ($gift) {
            $browser
                ->loginAs($this->user)
                ->visit("/vaults/{$this->vault->id}/contacts/{$this->contact->id}/gifts")

                // Click edit button
                ->click("@edit-gift-{$gift->id}")
                ->waitFor('@gift-form-modal')

                // Verify pre-filled values
                ->assertInputValue('@gift-name-input', 'LEGO Star Wars Set')
                ->assertInputValue('@gift-amount-input', '849.99')

                // Update fields
                ->clear('@gift-name-input')
                ->type('@gift-name-input', 'LEGO Star Wars Set - Updated')
                ->clear('@gift-amount-input')
                ->type('@gift-amount-input', '799.99')
                ->type('@gift-url-input', 'https://lego.com/star-wars')

                // Save changes
                ->press('@save-gift-button')
                ->waitUntilMissing('@gift-form-modal')

                // Verify updated values
                ->waitForText('LEGO Star Wars Set - Updated')
                ->assertSee('$799.99')

                // Verify database
                ->with(function () use ($gift) {
                    $this->assertDatabaseHas('gifts', [
                        'id' => $gift->id,
                        'name' => 'LEGO Star Wars Set - Updated',
                        'amount' => 79999,
                        'url' => 'https://lego.com/star-wars',
                    ]);
                });
        });
    }
}
```

### Test 3: Thank You Note Flow

```php
// tests/E2E/Gift/ThankYouNoteTest.php
<?php

namespace Tests\E2E\Gift;

use Tests\E2E\GiftTestCase;
use Tests\E2E\Fixtures\GiftFixtures;
use Laravel\Dusk\Browser;

class ThankYouNoteTest extends GiftTestCase
{
    use GiftFixtures;

    /**
     * Test: User marks thank you note as sent.
     *
     * @test
     */
    public function user_can_mark_thank_you_note_as_sent(): void
    {
        $this->setupGiftEnvironment();
        $gift = $this->createTestGift([
            'type' => 'received',
            'thank_you_sent' => false,
        ]);

        $this->browse(function (Browser $browser) use ($gift) {
            $browser
                ->loginAs($this->user)
                ->visit("/vaults/{$this->vault->id}/contacts/{$this->contact->id}/gifts")

                // Verify initial state
                ->assertSee('Send Thank You')
                ->assertDontSee('Thank You Sent')

                // Mark as sent
                ->click("@thank-you-toggle-{$gift->id}")
                ->waitForText('Thank You Sent')
                ->assertSee('Thank You Sent')

                // Verify database
                ->with(function () use ($gift) {
                    $this->assertDatabaseHas('gifts', [
                        'id' => $gift->id,
                        'thank_you_sent' => true,
                    ]);
                })

                // Unmark
                ->click("@thank-you-toggle-{$gift->id}")
                ->waitForText('Send Thank You')
                ->assertSee('Send Thank You')

                // Verify database
                ->with(function () use ($gift) {
                    $this->assertDatabaseHas('gifts', [
                        'id' => $gift->id,
                        'thank_you_sent' => false,
                    ]);
                });
        });
    }

    /**
     * Test: Thank you note not available for given gifts.
     *
     * @test
     */
    public function thank_you_note_not_available_for_given_gifts(): void
    {
        $this->setupGiftEnvironment();
        $gift = $this->createTestGift([
            'type' => 'given',
            'giver_contact_id' => $this->contact->id,
            'recipient_contact_id' => $this->giverContact->id,
        ]);

        $this->browse(function (Browser $browser) use ($gift) {
            $browser
                ->loginAs($this->user)
                ->visit("/vaults/{$this->vault->id}/contacts/{$this->contact->id}/gifts")

                // Verify thank you option not present
                ->assertDontSee('Send Thank You')
                ->assertDontSee('Thank You Sent')
                ->assertMissing("@thank-you-toggle-{$gift->id}");
        });
    }
}
```

### Test 4: Gift Deletion Flow

```php
// tests/E2E/Gift/DeleteGiftTest.php
<?php

namespace Tests\E2E\Gift;

use Tests\E2E\GiftTestCase;
use Tests\E2E\Fixtures\GiftFixtures;
use Laravel\Dusk\Browser;

class DeleteGiftTest extends GiftTestCase
{
    use GiftFixtures;

    /**
     * Test: User deletes a gift with confirmation.
     *
     * @test
     */
    public function user_can_delete_gift_with_confirmation(): void
    {
        $this->setupGiftEnvironment();
        $gift = $this->createTestGift();

        $this->browse(function (Browser $browser) use ($gift) {
            $browser
                ->loginAs($this->user)
                ->visit("/vaults/{$this->vault->id}/contacts/{$this->contact->id}/gifts")

                // Verify gift exists
                ->waitForText('LEGO Star Wars Set')

                // Click delete button
                ->click("@delete-gift-{$gift->id}")

                // Confirm deletion in modal
                ->waitFor('@confirm-delete-modal')
                ->assertSee('Are you sure you want to delete this gift?')
                ->assertSee('LEGO Star Wars Set')
                ->press('@confirm-delete-button')
                ->waitUntilMissing('@confirm-delete-modal')

                // Verify gift removed from list
                ->waitUntilMissing("@gift-card-{$gift->id}")
                ->assertDontSee('LEGO Star Wars Set')

                // Verify database
                ->with(function () use ($gift) {
                    $this->assertDatabaseMissing('gifts', [
                        'id' => $gift->id,
                    ]);
                });
        });
    }

    /**
     * Test: User cancels gift deletion.
     *
     * @test
     */
    public function user_can_cancel_gift_deletion(): void
    {
        $this->setupGiftEnvironment();
        $gift = $this->createTestGift();

        $this->browse(function (Browser $browser) use ($gift) {
            $browser
                ->loginAs($this->user)
                ->visit("/vaults/{$this->vault->id}/contacts/{$this->contact->id}/gifts")

                // Click delete button
                ->click("@delete-gift-{$gift->id}")
                ->waitFor('@confirm-delete-modal')

                // Cancel deletion
                ->press('@cancel-delete-button')
                ->waitUntilMissing('@confirm-delete-modal')

                // Verify gift still exists
                ->assertVisible("@gift-card-{$gift->id}")
                ->assertSee('LEGO Star Wars Set')

                // Verify database
                ->with(function () use ($gift) {
                    $this->assertDatabaseHas('gifts', [
                        'id' => $gift->id,
                    ]);
                });
        });
    }
}
```

### Test 5: Gift Search Flow

```php
// tests/E2E/Gift/SearchGiftsTest.php
<?php

namespace Tests\E2E\Gift;

use Tests\E2E\GiftTestCase;
use Tests\E2E\Fixtures\GiftFixtures;
use Laravel\Dusk\Browser;

class SearchGiftsTest extends GiftTestCase
{
    use GiftFixtures;

    /**
     * Test: User searches gifts by name.
     *
     * @test
     */
    public function user_can_search_gifts_by_name(): void
    {
        $this->setupGiftEnvironment();

        $gift1 = $this->createTestGift(['name' => 'LEGO Star Wars Set']);
        $gift2 = $this->createTestGift(['name' => 'PlayStation 5']);
        $gift3 = $this->createTestGift(['name' => 'LEGO Harry Potter Set']);

        $this->browse(function (Browser $browser) {
            $browser
                ->loginAs($this->user)
                ->visit("/vaults/{$this->vault->id}/contacts/{$this->contact->id}/gifts")

                // Verify all gifts displayed initially
                ->waitForText('LEGO Star Wars Set')
                ->assertSee('PlayStation 5')
                ->assertSee('LEGO Harry Potter Set')

                // Search for "LEGO"
                ->type('@search-input', 'LEGO')
                ->pause(500) // Debounce delay

                // Verify filtered results
                ->waitUntilMissing('@gift-card-' . $gift2->id)
                ->assertSee('LEGO Star Wars Set')
                ->assertSee('LEGO Harry Potter Set')
                ->assertDontSee('PlayStation 5')

                // Clear search
                ->clear('@search-input')
                ->pause(500)

                // Verify all gifts displayed again
                ->waitForText('PlayStation 5')
                ->assertSee('LEGO Star Wars Set')
                ->assertSee('LEGO Harry Potter Set');
        });
    }

    /**
     * Test: User filters gifts by occasion.
     *
     * @test
     */
    public function user_can_filter_gifts_by_occasion(): void
    {
        $this->setupGiftEnvironment();

        $christmasOccasion = GiftOccasion::factory()->create([
            'account_id' => $this->account->id,
            'label' => 'Christmas',
        ]);

        $gift1 = $this->createTestGift([
            'name' => 'Birthday Gift',
            'gift_occasion_id' => $this->occasion->id,
        ]);

        $gift2 = $this->createTestGift([
            'name' => 'Christmas Gift',
            'gift_occasion_id' => $christmasOccasion->id,
        ]);

        $this->browse(function (Browser $browser) use ($gift1, $gift2, $christmasOccasion) {
            $browser
                ->loginAs($this->user)
                ->visit("/vaults/{$this->vault->id}/contacts/{$this->contact->id}/gifts")

                // Filter by Birthday
                ->select('@occasion-filter', $this->occasion->id)
                ->pause(500)

                // Verify filtered results
                ->assertVisible("@gift-card-{$gift1->id}")
                ->assertMissing("@gift-card-{$gift2->id}")
                ->assertSee('Birthday Gift')
                ->assertDontSee('Christmas Gift')

                // Filter by Christmas
                ->select('@occasion-filter', $christmasOccasion->id)
                ->pause(500)

                // Verify filtered results
                ->assertMissing("@gift-card-{$gift1->id}")
                ->assertVisible("@gift-card-{$gift2->id}")
                ->assertDontSee('Birthday Gift')
                ->assertSee('Christmas Gift');
        });
    }
}
```

### Test 6: Permission-Based Access

```php
// tests/E2E/Gift/GiftPermissionsTest.php
<?php

namespace Tests\E2E\Gift;

use Tests\E2E\GiftTestCase;
use Tests\E2E\Fixtures\GiftFixtures;
use Laravel\Dusk\Browser;
use App\Models\User;
use App\Models\Vault;

class GiftPermissionsTest extends GiftTestCase
{
    use GiftFixtures;

    /**
     * Test: User with VIEW permission can view but not edit gifts.
     *
     * @test
     */
    public function user_with_view_permission_cannot_edit_gifts(): void
    {
        $this->setupGiftEnvironment();
        $gift = $this->createTestGift();

        // Create user with VIEW permission
        $viewUser = User::factory()->create([
            'account_id' => $this->account->id,
            'email' => 'viewer@example.com',
            'password' => bcrypt('password'),
        ]);

        $this->vault->users()->attach($viewUser->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => null,
        ]);

        $this->browse(function (Browser $browser) use ($viewUser, $gift) {
            $browser
                ->loginAs($viewUser)
                ->visit("/vaults/{$this->vault->id}/contacts/{$this->contact->id}/gifts")

                // Verify gift is visible
                ->waitForText('LEGO Star Wars Set')
                ->assertSee('$849.99')

                // Verify edit/delete buttons are not visible
                ->assertMissing("@edit-gift-{$gift->id}")
                ->assertMissing("@delete-gift-{$gift->id}")
                ->assertMissing('@add-gift-button');
        });
    }

    /**
     * Test: User without vault access cannot view gifts.
     *
     * @test
     */
    public function user_without_vault_access_cannot_view_gifts(): void
    {
        $this->setupGiftEnvironment();
        $gift = $this->createTestGift();

        // Create user without vault access
        $unauthorizedUser = User::factory()->create([
            'account_id' => $this->account->id,
            'email' => 'unauthorized@example.com',
            'password' => bcrypt('password'),
        ]);

        $this->browse(function (Browser $browser) use ($unauthorizedUser, $gift) {
            $browser
                ->loginAs($unauthorizedUser)
                ->visit("/vaults/{$this->vault->id}/contacts/{$this->contact->id}/gifts")

                // Verify 403 Forbidden or redirect
                ->assertPathIs('/vaults')
                ->assertSee('You do not have permission to access this vault');
        });
    }
}
```

---

## Cypress Alternative Implementation

### Setup

```javascript
// cypress/support/e2e.js
import './commands';

beforeEach(() => {
  cy.task('db:seed', { fixture: 'gifts' });
});

afterEach(() => {
  cy.task('db:clean');
});
```

### Custom Commands

```javascript
// cypress/support/commands.js
Cypress.Commands.add('loginAsUser', (email = 'test@example.com') => {
  cy.visit('/login');
  cy.get('input[name="email"]').type(email);
  cy.get('input[name="password"]').type('password');
  cy.get('button[type="submit"]').click();
  cy.url().should('include', '/vaults');
});

Cypress.Commands.add('createGift', (giftData) => {
  cy.request({
    method: 'POST',
    url: '/api/gifts',
    body: giftData,
    headers: {
      'X-CSRF-TOKEN': Cypress.env('csrfToken'),
    },
  }).then((response) => {
    expect(response.status).to.eq(201);
    return response.body;
  });
});

Cypress.Commands.add('navigateToContactGifts', (vaultId, contactId) => {
  cy.visit(`/vaults/${vaultId}/contacts/${contactId}/gifts`);
  cy.get('[data-test="gifts-list"]').should('be.visible');
});
```

### Sample Cypress Test

```javascript
// cypress/e2e/gifts/create-gift.cy.js
describe('Gift Creation Flow', () => {
  beforeEach(() => {
    cy.loginAsUser();
  });

  it('creates a received gift from life event', () => {
    const vaultId = 1;
    const contactId = 1;
    const lifeEventId = 1;

    // Navigate to life event
    cy.visit(`/vaults/${vaultId}/contacts/${contactId}/life-events/${lifeEventId}`);

    // Open gift form
    cy.get('[data-test="add-gift-button"]').click();
    cy.get('[data-test="gift-form-modal"]').should('be.visible');

    // Fill form
    cy.get('[data-test="gift-name-input"]').type('LEGO Star Wars Set');
    cy.get('[data-test="gift-description-textarea"]').type('Millennium Falcon');
    cy.get('[data-test="gift-type-select"]').select('received');
    cy.get('[data-test="giver-contact-select"]').select('2'); // Jane Smith
    cy.get('[data-test="gift-amount-input"]').type('849.99');
    cy.get('[data-test="gift-currency-select"]').select('USD');

    // Submit
    cy.get('[data-test="save-gift-button"]').click();

    // Verify
    cy.get('[data-test="gift-form-modal"]').should('not.exist');
    cy.get('[data-test="gifts-list"]').should('contain', 'LEGO Star Wars Set');
    cy.get('[data-test="gifts-list"]').should('contain', '$849.99');
  });

  it('displays validation errors for invalid data', () => {
    const vaultId = 1;
    const contactId = 1;

    cy.navigateToContactGifts(vaultId, contactId);

    // Open form and submit without filling
    cy.get('[data-test="add-gift-button"]').click();
    cy.get('[data-test="save-gift-button"]').click();

    // Verify errors
    cy.get('[data-test="error-name"]').should('contain', 'name field is required');
    cy.get('[data-test="error-giver"]').should('contain', 'giver contact field is required');
    cy.get('[data-test="gift-form-modal"]').should('be.visible');
  });
});
```

---

## Test Execution

### Running Dusk Tests

```bash
# Run all E2E tests
php artisan dusk

# Run specific test suite
php artisan dusk tests/E2E/Gift

# Run specific test file
php artisan dusk tests/E2E/Gift/CreateReceivedGiftTest.php

# Run in headless mode (CI)
php artisan dusk --without-tty

# Generate screenshots on failure
php artisan dusk --screenshots
```

### Running Cypress Tests

```bash
# Open Cypress UI
npx cypress open

# Run headless
npx cypress run

# Run specific test
npx cypress run --spec "cypress/e2e/gifts/create-gift.cy.js"

# Run with specific browser
npx cypress run --browser chrome
```

---

## CI/CD Integration

### GitHub Actions Workflow

```yaml
# .github/workflows/e2e-tests.yml
name: E2E Tests

on:
  pull_request:
    paths:
      - 'app/Domains/Contact/Gift/**'
      - 'resources/js/Pages/Gifts/**'
      - 'tests/E2E/Gift/**'

jobs:
  dusk-tests:
    runs-on: ubuntu-latest

    services:
      mysql:
        image: mysql:8.0
        env:
          MYSQL_ROOT_PASSWORD: password
          MYSQL_DATABASE: monica_test
        ports:
          - 3306:3306
        options: --health-cmd="mysqladmin ping" --health-interval=10s

    steps:
      - uses: actions/checkout@v3

      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: 8.3
          extensions: mbstring, pdo_mysql, gd

      - name: Install dependencies
        run: composer install --no-interaction

      - name: Setup environment
        run: |
          cp .env.dusk .env
          php artisan key:generate
          php artisan migrate --force

      - name: Install ChromeDriver
        run: php artisan dusk:chrome-driver

      - name: Start Chrome Driver
        run: ./vendor/laravel/dusk/bin/chromedriver-linux &

      - name: Run Dusk Tests
        run: php artisan dusk

      - name: Upload screenshots
        if: failure()
        uses: actions/upload-artifact@v3
        with:
          name: dusk-screenshots
          path: tests/Browser/screenshots
```

---

## Test Data Management

### Database Seeders for E2E Tests

```php
// database/seeders/E2ETestSeeder.php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Account;
use App\Models\User;
use App\Models\Vault;
use App\Models\Contact;
use App\Models\GiftOccasion;
use App\Models\GiftState;

class E2ETestSeeder extends Seeder
{
    public function run(): void
    {
        // Create test account
        $account = Account::create([
            'name' => 'E2E Test Account',
        ]);

        // Create test users
        $admin = User::create([
            'account_id' => $account->id,
            'email' => 'admin@e2e.test',
            'password' => bcrypt('password'),
            'first_name' => 'Admin',
            'last_name' => 'User',
        ]);

        $viewer = User::create([
            'account_id' => $account->id,
            'email' => 'viewer@e2e.test',
            'password' => bcrypt('password'),
            'first_name' => 'Viewer',
            'last_name' => 'User',
        ]);

        // Create vault
        $vault = Vault::create([
            'account_id' => $account->id,
            'name' => 'Test Vault',
        ]);

        // Grant permissions
        $vault->users()->attach($admin->id, ['permission' => Vault::PERMISSION_MANAGE]);
        $vault->users()->attach($viewer->id, ['permission' => Vault::PERMISSION_VIEW]);

        // Create contacts
        Contact::factory()->count(10)->create(['vault_id' => $vault->id]);

        // Create gift occasions
        $occasions = ['Birthday', 'Christmas', 'Anniversary', 'Wedding'];
        foreach ($occasions as $index => $occasion) {
            GiftOccasion::create([
                'account_id' => $account->id,
                'label' => $occasion,
                'position' => $index + 1,
            ]);
        }

        // Create gift states
        $states = ['Idea', 'Purchased', 'Given', 'Received'];
        foreach ($states as $index => $state) {
            GiftState::create([
                'account_id' => $account->id,
                'label' => $state,
                'position' => $index + 1,
            ]);
        }
    }
}
```

---

## Performance Testing in E2E

### Load Time Assertions

```php
public function test_gift_list_page_loads_within_performance_budget(): void
{
    $this->setupGiftEnvironment();

    // Create 50 gifts
    Gift::factory()->count(50)->create([
        'vault_id' => $this->vault->id,
        'contact_id' => $this->contact->id,
    ]);

    $this->browse(function (Browser $browser) {
        $startTime = microtime(true);

        $browser
            ->loginAs($this->user)
            ->visit("/vaults/{$this->vault->id}/contacts/{$this->contact->id}/gifts")
            ->waitFor('@gifts-list');

        $loadTime = (microtime(true) - $startTime) * 1000; // Convert to ms

        // Assert page loads within 500ms
        $this->assertLessThan(500, $loadTime,
            "Page load time ({$loadTime}ms) exceeds 500ms budget");
    });
}
```

---

## Accessibility Testing

### aXe Integration

```php
public function test_gift_form_is_accessible(): void
{
    $this->setupGiftEnvironment();

    $this->browse(function (Browser $browser) {
        $browser
            ->loginAs($this->user)
            ->visit("/vaults/{$this->vault->id}/contacts/{$this->contact->id}/gifts")
            ->click('@add-gift-button')
            ->waitFor('@gift-form-modal')

            // Run aXe accessibility checks
            ->assertAccessible();
    });
}
```

---

## Summary

### Test Coverage

- **6 complete test suites** covering all major user flows
- **Permission-based access testing**
- **Validation error handling**
- **Search and filter functionality**
- **Performance assertions**
- **Accessibility checks**

### Execution Time Estimate

- **Individual test:** 15-30 seconds
- **Full suite:** 3-5 minutes
- **CI/CD pipeline:** 10-15 minutes (including setup)

### Maintenance

- Update selectors (data-test attributes) when UI changes
- Add new tests for each new feature
- Run full suite before each release
- Monitor flaky tests and improve stability
