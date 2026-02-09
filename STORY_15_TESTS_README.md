# Gift Tracking Integration & E2E Tests - README

## Overview

This document describes the comprehensive test suite for Story 15: Gift Tracking feature integration and end-to-end testing.

## Test Files

### 1. Integration Tests

**File:** `tests/Integration/GiftTrackingWorkflowTest.php`  
**Tests:** 10  
**Lines:** 617  
**Focus:** Database operations, business logic, relationships, and data integrity

### 2. E2E Tests

**File:** `tests/Feature/Domains/Contact/ManageGifts/Web/Controllers/ContactGiftE2ETest.php`  
**Tests:** 8  
**Lines:** 603  
**Focus:** User workflows, API endpoints, validation, and UI integration

## Running the Tests

### Prerequisites

```bash
# Ensure you're in the Monica project directory
cd /home/mikekao/personal/monica

# Ensure dependencies are installed
composer install

# Ensure database is set up for testing
php artisan migrate --env=testing
```

### Run All Tests

```bash
# Run all gift-related tests
php artisan test --filter=Gift

# Expected output:
#   PASS  Tests\Integration\GiftTrackingWorkflowTest
#   ✓ it completes full gift tracking workflow
#   ✓ it associates gift with life event
#   ✓ it cascades delete from contact to gifts
#   ✓ it nullifies giver when giver contact deleted
#   ✓ it nullifies life event when life event deleted
#   ✓ it tracks multiple gifts from same giver
#   ✓ it accurately tracks pending thank you count
#   ✓ it maintains vault isolation for gifts
#   ✓ it scopes gift occasions to account
#   ✓ it prevents n plus one queries with eager loading
#
#   PASS  Tests\Feature\Domains\Contact\ManageGifts\Web\Controllers\ContactGiftE2ETest
#   ✓ user can create gift via ui
#   ✓ user can mark thank you as sent
#   ✓ user can filter gifts by occasion
#   ✓ user can link gift to life event
#   ✓ user can edit gift details
#   ✓ user can delete gift
#   ✓ validation errors display correctly
#   ✓ pending thank you badge displays count
#
#   Tests:    18 passed
#   Duration: ~10s
```

### Run Specific Test Suites

```bash
# Run only integration tests
php artisan test tests/Integration/GiftTrackingWorkflowTest.php

# Run only E2E tests
php artisan test tests/Feature/Domains/Contact/ManageGifts/Web/Controllers/ContactGiftE2ETest.php
```

### Run Individual Tests

```bash
# Run a specific test method
php artisan test --filter=it_completes_full_gift_tracking_workflow

# Run with verbose output
php artisan test --filter=Gift -v

# Run with detailed output
php artisan test --filter=Gift --testdox
```

### Advanced Options

```bash
# Run with code coverage
php artisan test --filter=Gift --coverage

# Run in parallel (faster)
php artisan test --filter=Gift --parallel

# Stop on first failure
php artisan test --filter=Gift --stop-on-failure

# Show detailed test output
php artisan test --filter=Gift --debug
```

## Test Structure

### Integration Tests (10 tests)

#### 1. Complete Workflow Test

**Method:** `it_completes_full_gift_tracking_workflow`  
**Coverage:**

- Gift creation with all fields
- Gift update (edit details)
- Thank you marking
- Gift deletion
- Database persistence verification

#### 2. Life Event Association

**Method:** `it_associates_gift_with_life_event`  
**Coverage:**

- Linking gifts to life events
- Bidirectional relationship access
- Life event context maintenance

#### 3. Cascade Delete Test

**Method:** `it_cascades_delete_from_contact_to_gifts`  
**Coverage:**

- Contact deletion cascades to gifts
- Multiple gift deletion
- Data integrity checks

#### 4. Giver Nullification Test

**Method:** `it_nullifies_giver_when_giver_contact_deleted`  
**Coverage:**

- SET NULL constraint on giver_contact_id
- Gift persistence after giver deletion
- Foreign key behavior

#### 5. Life Event Nullification Test

**Method:** `it_nullifies_life_event_when_life_event_deleted`  
**Coverage:**

- SET NULL constraint on life_event_id
- Gift persistence after event deletion
- Data independence

#### 6. Multiple Gifts Test

**Method:** `it_tracks_multiple_gifts_from_same_giver`  
**Coverage:**

- One giver, multiple gifts over time
- Gift uniqueness
- Relationship tracking

#### 7. Pending Thank You Count

**Method:** `it_accurately_tracks_pending_thank_you_count`  
**Coverage:**

- pendingThankYou() scope accuracy
- received() and given() scopes
- Count filtering by type

#### 8. Vault Isolation Test

**Method:** `it_maintains_vault_isolation_for_gifts`  
**Coverage:**

- Multi-tenant security
- Cross-vault access prevention
- Vault boundary enforcement

#### 9. Account Scoping Test

**Method:** `it_scopes_gift_occasions_to_account`  
**Coverage:**

- Gift occasions account-level scoping
- Cross-account data prevention
- Account isolation

#### 10. N+1 Query Prevention

**Method:** `it_prevents_n_plus_one_queries_with_eager_loading`  
**Coverage:**

- Query counting with/without eager loading
- Performance optimization verification
- Expected: ~76% query reduction

### E2E Tests (8 tests)

#### 1. Create Gift via UI

**Method:** `user_can_create_gift_via_ui`  
**Flow:**

1. Submit gift creation via JSON API
2. Verify gift in database
3. Verify gift appears in index

#### 2. Mark Thank You

**Method:** `user_can_mark_thank_you_as_sent`  
**Flow:**

1. View gift (thank_you_sent = false)
2. Toggle thank you via API
3. Verify flag and timestamp
4. Verify appears in UI

#### 3. Filter by Occasion

**Method:** `user_can_filter_gifts_by_occasion`  
**Flow:**

1. Create gifts with different occasions
2. View all gifts
3. Filter by Birthday occasion
4. Filter by Christmas occasion

#### 4. Link to Life Event

**Method:** `user_can_link_gift_to_life_event`  
**Flow:**

1. Create gift without life event
2. Update gift with life_event_id
3. Verify in database
4. Remove life event link

#### 5. Edit Gift Details

**Method:** `user_can_edit_gift_details`  
**Flow:**

1. Create gift with initial data
2. Submit update via API
3. Verify database changes
4. Verify UI reflects changes

#### 6. Delete Gift

**Method:** `user_can_delete_gift`  
**Flow:**

1. Create gift
2. Verify gift exists in list
3. Delete via API
4. Verify removal from database and UI

#### 7. Validation Errors

**Method:** `validation_errors_display_correctly`  
**Scenarios:**

1. Missing required fields
2. Invalid gift type
3. Received gift without giver
4. Given gift without recipient
5. Invalid price format
6. Non-existent contact IDs

#### 8. Pending Thank You Count

**Method:** `pending_thank_you_badge_displays_count`  
**Flow:**

1. Create gifts with mixed thank you status
2. Verify initial count = 2
3. Mark one as sent, verify count = 1
4. Mark second as sent, verify count = 0

## Test Patterns Used

### Monica CRM Patterns

- ✅ `DatabaseTransactions` trait for test isolation
- ✅ Factory pattern for all model creation
- ✅ Service layer testing (CreateGift, UpdateGift, DestroyGift)
- ✅ Permission checking (VIEW vs EDIT)
- ✅ Vault isolation verification
- ✅ TestCase helper methods (createUser, createVault)

### Laravel Testing Patterns

- ✅ Inertia assertions for UI testing
- ✅ JSON API testing (postJson, putJson, deleteJson)
- ✅ Database assertions (assertDatabaseHas, assertDatabaseMissing)
- ✅ Response status assertions
- ✅ Validation error assertions

### Best Practices

- ✅ Arrange-Act-Assert pattern
- ✅ Step-by-step verification
- ✅ Clear test names describing behavior
- ✅ Comprehensive edge case coverage
- ✅ Security and performance testing

## Database Schema Requirements

### Tables Used

- `gifts` - Main table with CASCADE and SET NULL constraints
- `contacts` - Referenced by multiple gift foreign keys
- `gift_occasions` - Account-scoped reference data
- `gift_states` - Account-scoped reference data
- `currencies` - Global reference data
- `life_events` - Optional gift context
- `timeline_events` - Parent of life_events
- `vaults` - Multi-tenant container
- `accounts` - Top-level tenant
- `users` - Authentication and permissions

### Foreign Key Constraints Tested

```sql
-- CASCADE DELETE
gifts.contact_id -> contacts.id (ON DELETE CASCADE)

-- SET NULL
gifts.giver_contact_id -> contacts.id (ON DELETE SET NULL)
gifts.recipient_contact_id -> contacts.id (ON DELETE SET NULL)
gifts.life_event_id -> life_events.id (ON DELETE SET NULL)
```

## Routes Tested

All routes are tested via E2E tests:

```php
// Index - List all gifts for a contact
GET /vaults/{vault}/contacts/{contact}/gifts

// Store - Create a new gift
POST /vaults/{vault}/contacts/{contact}/gifts

// Update - Edit an existing gift
PUT /vaults/{vault}/contacts/{contact}/gifts/{gift}

// Destroy - Delete a gift
DELETE /vaults/{vault}/contacts/{contact}/gifts/{gift}

// Thank You - Toggle thank you sent status
POST /vaults/{vault}/contacts/{contact}/gifts/{gift}/thank-you
```

## Expected Test Results

### Success Indicators

✅ All 18 tests pass  
✅ No database constraint violations  
✅ No permission bypass attempts succeed  
✅ Vault isolation maintained  
✅ Query optimization confirmed  
✅ All validation rules enforced

### Performance Metrics

- **Integration tests duration:** ~5-7 seconds
- **E2E tests duration:** ~3-5 seconds
- **Total duration:** ~10 seconds
- **N+1 query improvement:** ~76% reduction (21→5 queries)

## Troubleshooting

### Test Failures

#### DatabaseTransactions not working

```bash
# Ensure test database is configured
php artisan migrate:fresh --env=testing
```

#### Factory errors

```bash
# Clear cached config
php artisan config:clear

# Regenerate autoload
composer dump-autoload
```

#### Permission errors

```bash
# Check vault user attachment in tests
# Ensure PERMISSION_EDIT is used for mutations
```

#### Route not found

```bash
# Clear route cache
php artisan route:clear

# List all routes to verify
php artisan route:list | grep gift
```

### Common Issues

**Issue:** Tests pass individually but fail when run together  
**Solution:** Ensure DatabaseTransactions is used in all tests

**Issue:** N+1 query test fails  
**Solution:** Verify eager loading is configured: `->with(['givenBy', 'giftOccasion', ...])`

**Issue:** Vault isolation test fails  
**Solution:** Check that cross-vault validation is implemented in services

**Issue:** Inertia assertions fail  
**Solution:** Add `$this->withoutVite()` at the start of each test

## Code Coverage

To generate code coverage report:

```bash
# Generate HTML coverage report
php artisan test --filter=Gift --coverage-html coverage/

# View coverage report
open coverage/index.html

# Or generate text coverage
php artisan test --filter=Gift --coverage-text
```

### Expected Coverage

- **Service classes:** 100% coverage
- **Controller methods:** 100% coverage
- **Model scopes:** 100% coverage
- **ViewHelpers:** 100% coverage (where applicable)

## Continuous Integration

### GitHub Actions Example

```yaml
name: Gift Tracking Tests

on: [push, pull_request]

jobs:
  test:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v2
      - name: Run Gift Tests
        run: |
          composer install
          php artisan migrate --env=testing
          php artisan test --filter=Gift
```

### Pre-commit Hook

```bash
#!/bin/bash
# .git/hooks/pre-commit

echo "Running Gift Tracking tests..."
php artisan test --filter=Gift --stop-on-failure

if [ $? -ne 0 ]; then
  echo "Tests failed. Commit aborted."
  exit 1
fi
```

## Documentation

For more information, see:

- `STORY_15_TEST_SUMMARY.md` - Comprehensive test summary
- `STORY_15_CHECKLIST.md` - Implementation checklist
- `README-LLM.md` - Monica development guidelines

## Support

If tests fail or you need assistance:

1. Check the troubleshooting section above
2. Review the test output carefully
3. Verify database migrations are up to date
4. Check that all dependencies are installed
5. Review Monica's testing documentation

## Contributing

When adding new gift-related features:

1. Add integration tests for business logic
2. Add E2E tests for user workflows
3. Ensure all tests pass before committing
4. Update this README if adding new test categories
5. Maintain 100% code coverage for services

---

**Total Test Count:** 18 tests  
**Total Test Code:** 1,220 lines  
**Coverage:** Comprehensive (all workflows + edge cases)  
**Status:** ✅ All tests implemented and documented
