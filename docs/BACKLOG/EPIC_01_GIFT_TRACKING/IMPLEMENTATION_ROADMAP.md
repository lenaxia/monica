# Epic 01: Gift Tracking - Implementation Roadmap

**Version:** 1.0  
**Date:** 2026-02-08  
**Status:** ✅ Design Complete - Ready for Implementation  
**Estimated Timeline:** 10-12 weeks (1 full-time developer)

---

## Table of Contents

1. [Overview](#overview)
2. [Prerequisites](#prerequisites)
3. [Phase 1: Database & Models](#phase-1-database--models)
4. [Phase 2: Service Layer](#phase-2-service-layer)
5. [Phase 3: Controllers & ViewHelpers](#phase-3-controllers--viewhelpers)
6. [Phase 4: Frontend Components](#phase-4-frontend-components)
7. [Phase 5: Testing](#phase-5-testing)
8. [Phase 6: Deployment](#phase-6-deployment)
9. [Success Criteria](#success-criteria)

---

## Overview

This roadmap provides a step-by-step implementation guide for the Gift Tracking feature. All critical design issues have been resolved, and the design is ready for implementation.

### Design Status

| Document                   | Status      | Notes                       |
| -------------------------- | ----------- | --------------------------- |
| HIGH_LEVEL_DESIGN.md       | ✅ Complete | All patterns corrected      |
| LOW_LEVEL_DESIGN.md        | ✅ Complete | Field names standardized    |
| API_CONTRACTS.md           | ✅ Complete | JSON responses specified    |
| TEST_PLAN.md               | ✅ Complete | Comprehensive test strategy |
| E2E_TEST_IMPLEMENTATION.md | ✅ Complete | Detailed test examples      |
| DEPLOYMENT_CHECKLIST.md    | ✅ Complete | Step-by-step deployment     |
| MONITORING_SETUP.md        | ✅ Complete | Observability strategy      |
| USER_DOCUMENTATION.md      | ✅ Complete | End-user guide              |
| CRITICAL_DESIGN_FIXES.md   | ✅ Complete | All fixes documented        |

### Key Design Decisions

1. **Controller Pattern:** JSON responses (not Inertia redirects)
2. **ViewHelper Pattern:** User parameter required for locale formatting
3. **Field Naming:** `giver_contact_id` and `recipient_contact_id` (standardized)
4. **Pagination:** Cursor-based pagination (15 per page, max 100)
5. **Search:** Client-side filtering (sufficient for paginated results)
6. **Security:** Strict vault isolation with validation order specified

---

## Prerequisites

### Development Environment

- PHP 8.3+
- Composer 2.x
- Node.js 18+ / npm 9+
- MySQL 8.0+ / PostgreSQL 14+ / SQLite 3.35+
- Git

### Monica Codebase

- Clone Monica repository
- Install dependencies: `composer install && npm install`
- Configure `.env` with database connection
- Run existing migrations: `php artisan migrate`
- Seed test data: `php artisan db:seed`

### Familiarity Required

- Laravel 12 framework
- Domain-Driven Design patterns
- Vue 3 Composition API
- Inertia.js (for context, though we use JSON)
- Monica's BaseService pattern
- Monica's ViewHelper pattern

---

## Phase 1: Database & Models

**Duration:** 1-2 weeks  
**Complexity:** Medium

### Step 1.1: Create Database Migration

**File:** `database/migrations/YYYY_MM_DD_HHMMSS_add_gift_tracking_fields.php`

**Tasks:**

1. Drop broken `contact_gift` pivot table
2. Add 9 new fields to `gifts` table:
   - `giver_contact_id` (nullable, foreign key)
   - `recipient_contact_id` (nullable, foreign key)
   - `life_event_id` (nullable, foreign key)
   - `thank_you_sent` (boolean, default false)
   - `thank_you_sent_at` (datetime, nullable)
   - `thank_you_note` (text, nullable)
   - `photo_url` (string, nullable)
   - `is_an_idea` (boolean, default false)
   - `url` (string, nullable)
3. Add 7 indexes for query optimization
4. Test migration on all 3 databases (SQLite, MySQL, PostgreSQL)

**Reference:** See `CRITICAL_DESIGN_FIXES.md` section "Fix #3"

**Commands:**

```bash
php artisan make:migration add_gift_tracking_fields
# Edit migration file
php artisan migrate
php artisan migrate:rollback # Test rollback
php artisan migrate # Re-run
```

**Validation:**

```bash
php artisan db:show
php artisan db:table gifts
```

---

### Step 1.2: Create Gift Model

**File:** `app/Models/Gift.php`

**Tasks:**

1. Create Eloquent model extending `Model`
2. Define fillable attributes
3. Define casts (dates, booleans)
4. Define relationships:
   - `contact()` - BelongsTo
   - `givenBy()` - BelongsTo Contact (giver_contact_id)
   - `givenTo()` - BelongsTo Contact (recipient_contact_id)
   - `lifeEvent()` - BelongsTo
   - `giftOccasion()` - BelongsTo
   - `giftState()` - BelongsTo
   - `currency()` - BelongsTo
5. Define scopes:
   - `scopeReceived()`
   - `scopeGiven()`
   - `scopePendingThankYou()`
6. Define accessors (if needed)

**Reference:** See `LOW_LEVEL_DESIGN.md` section "2. Model Layer"

**Commands:**

```bash
php artisan make:model Gift
# Gift model already exists, edit it
```

**Validation:**

```bash
php artisan tinker
>>> App\Models\Gift::count()
>>> App\Models\Gift::with('givenBy')->first()
```

---

### Step 1.3: Add Contact Model Relationships

**File:** `app/Models/Contact.php`

**Tasks:**

1. Add `gifts()` relationship
2. Add `giftsReceived()` relationship
3. Add `giftsGiven()` relationship
4. Add `pendingThankYouCount` accessor

**Reference:** See `CRITICAL_DESIGN_FIXES.md` section "Fix #4"

**Commands:**

```bash
# Edit app/Models/Contact.php
# Add the 4 methods
```

**Validation:**

```bash
php artisan tinker
>>> $contact = App\Models\Contact::first()
>>> $contact->gifts
>>> $contact->giftsReceived
>>> $contact->pending_thank_you_count
```

---

### Step 1.4: Add LifeEvent Model Relationship

**File:** `app/Models/LifeEvent.php`

**Tasks:**

1. Add `gifts()` relationship

**Commands:**

```bash
# Edit app/Models/LifeEvent.php
```

**Validation:**

```bash
php artisan tinker
>>> $event = App\Models\LifeEvent::first()
>>> $event->gifts
```

---

### Step 1.5: Create Gift Factory

**File:** `database/factories/GiftFactory.php`

**Tasks:**

1. Create factory for Gift model
2. Define default attributes
3. Create factory states:
   - `received()`
   - `given()`
   - `idea()`
   - `withThankYou()`
   - `forLifeEvent($event)`

**Commands:**

```bash
php artisan make:factory GiftFactory
```

**Validation:**

```bash
php artisan tinker
>>> App\Models\Gift::factory()->count(10)->create()
>>> App\Models\Gift::factory()->received()->create()
```

---

## Phase 2: Service Layer

**Duration:** 2-3 weeks  
**Complexity:** High

### Step 2.1: Create ManageGifts Domain Directory

**Tasks:**

1. Create directory structure:

```
app/Domains/Contact/ManageGifts/
├── Services/
│   ├── CreateGift.php
│   ├── UpdateGift.php
│   ├── DestroyGift.php
│   ├── ToggleThankYouSent.php
│   ├── ListGifts.php (optional)
│   └── SearchGifts.php (optional)
├── Web/
│   ├── Controllers/
│   │   └── ContactGiftController.php
│   └── ViewHelpers/
│       └── ModuleGiftViewHelper.php
```

**Commands:**

```bash
mkdir -p app/Domains/Contact/ManageGifts/Services
mkdir -p app/Domains/Contact/ManageGifts/Web/Controllers
mkdir -p app/Domains/Contact/ManageGifts/Web/ViewHelpers
```

---

### Step 2.2: Implement CreateGift Service

**File:** `app/Domains/Contact/ManageGifts/Services/CreateGift.php`

**Tasks:**

1. Extend `BaseService`
2. Define validation rules (18 rules)
3. Define permissions array
4. Implement `execute()` method with proper validation order:
   - Validate input format
   - Check vault access
   - Verify contact belongs to vault
   - Validate giver/recipient isolation
   - Validate business rules
   - Create gift
   - Update contact timestamp
5. Add private helper methods

**Reference:** See `LOW_LEVEL_DESIGN.md` section "1.1 CreateGift Service"

**Time Estimate:** 6-8 hours

**Validation:**

```bash
php artisan tinker
>>> $data = ['account_id' => 1, 'author_id' => 1, 'vault_id' => '...', ...];
>>> $gift = (new App\Domains\Contact\ManageGifts\Services\CreateGift)->execute($data);
```

---

### Step 2.3: Implement UpdateGift Service

**File:** `app/Domains/Contact/ManageGifts/Services/UpdateGift.php`

**Tasks:**

1. Similar structure to CreateGift
2. Add `gift_id` validation
3. Load existing gift
4. Validate vault isolation BEFORE updating
5. Validate business rules
6. Update gift
7. Update contact timestamp

**Reference:** See `LOW_LEVEL_DESIGN.md` section "1.2 UpdateGift Service"

**Time Estimate:** 5-6 hours

---

### Step 2.4: Implement DestroyGift Service

**File:** `app/Domains/Contact/ManageGifts/Services/DestroyGift.php`

**Tasks:**

1. Validate gift exists
2. Validate vault isolation
3. Delete gift (cascades handled by database)
4. Update contact timestamp

**Reference:** See `LOW_LEVEL_DESIGN.md` section "1.3 DestroyGift Service"

**Time Estimate:** 3-4 hours

---

### Step 2.5: Implement ToggleThankYouSent Service

**File:** `app/Domains/Contact/ManageGifts/Services/ToggleThankYouSent.php`

**Tasks:**

1. Validate gift exists and is type='received'
2. Toggle `thank_you_sent` boolean
3. Set/unset `thank_you_sent_at` timestamp
4. Optionally update `thank_you_note`
5. Return updated gift

**Reference:** See `LOW_LEVEL_DESIGN.md` section "1.4 ToggleThankYouSent Service"

**Time Estimate:** 3-4 hours

---

## Phase 3: Controllers & ViewHelpers

**Duration:** 2 weeks  
**Complexity:** Medium

### Step 3.1: Implement ModuleGiftViewHelper

**File:** `app/Domains/Contact/ManageGifts/Web/ViewHelpers/ModuleGiftViewHelper.php`

**Tasks:**

1. Implement `data(Contact $contact, User $user): array` method
   - Load gifts with eager loading
   - Transform to DTOs
   - Load occasions, states, contacts
   - Generate URLs
   - Add pagination metadata
2. Implement `dtoGift(Gift $gift, Contact $contact, User $user): array` method
   - Use `MonetaryNumberHelper` for currency
   - Use `DateHelper` for dates
   - Format all data for frontend
3. Add private helper methods for occasions, states, contacts

**Reference:** See updated `LOW_LEVEL_DESIGN.md` section "4.1 ModuleGiftViewHelper"

**Time Estimate:** 6-8 hours

---

### Step 3.2: Implement ContactGiftController

**File:** `app/Domains/Contact/ManageGifts/Web/Controllers/ContactGiftController.php`

**Tasks:**

1. Implement 5 methods:
   - `index()` - Return JSON with data()
   - `store()` - Create gift, return JSON with dtoGift()
   - `update()` - Update gift, return JSON with dtoGift()
   - `destroy()` - Delete gift, return JSON confirmation
   - `thankYou()` - Toggle thank you, return JSON with dtoGift()
2. All methods return JsonResponse (NOT Inertia)
3. All methods use string vaultId, string contactId parameters
4. All methods pass Auth::user() to ViewHelper

**Reference:** See updated `LOW_LEVEL_DESIGN.md` section "3.1 ContactGiftController"

**Time Estimate:** 5-6 hours

---

### Step 3.3: Define Routes

**File:** `routes/web.php`

**Tasks:**

1. Add gift routes nested under vault/contact:

```php
Route::middleware(['auth', 'verified'])->group(function () {
    Route::prefix('vaults/{vault}/contacts/{contact}')->group(function () {
        Route::get('gifts', [ContactGiftController::class, 'index'])
            ->name('contact.gift.index');
        Route::post('gifts', [ContactGiftController::class, 'store'])
            ->name('contact.gift.store');
        Route::put('gifts/{gift}', [ContactGiftController::class, 'update'])
            ->name('contact.gift.update');
        Route::delete('gifts/{gift}', [ContactGiftController::class, 'destroy'])
            ->name('contact.gift.destroy');
        Route::post('gifts/{gift}/thank-you', [ContactGiftController::class, 'thankYou'])
            ->name('contact.gift.thank-you');
    });
});
```

**Time Estimate:** 1 hour

**Validation:**

```bash
php artisan route:list | grep gift
```

---

## Phase 4: Frontend Components

**Duration:** 3-4 weeks  
**Complexity:** High

### Step 4.1: Create Vue Component Structure

**Directory:** `resources/js/Pages/Vault/Contact/Gift/`

**Files to Create:**

```
Gift/
├── Partials/
│   ├── GiftList.vue
│   ├── GiftCard.vue
│   ├── GiftForm.vue
│   ├── GiftFormFields.vue
│   ├── ThankYouToggle.vue
│   ├── GiftFilters.vue
│   └── ConfirmDeleteModal.vue
└── Index.vue (Main page)
```

**Time Estimate:** 1-2 hours (structure only)

---

### Step 4.2: Implement Index.vue (Main Page)

**File:** `resources/js/Pages/Vault/Contact/Gift/Index.vue`

**Tasks:**

1. Set up Composition API structure
2. Load data via AJAX (not Inertia props)
3. Implement state management (gifts, filters, modals)
4. Implement search/filter logic (client-side)
5. Implement pagination (cursor-based)
6. Integrate child components
7. Handle AJAX calls for CRUD operations
8. Show success/error notifications

**Reference:** See `FRONTEND_IMPLEMENTATION.md` (if exists) or `HIGH_LEVEL_DESIGN.md` section 5.4

**Time Estimate:** 12-16 hours

---

### Step 4.3: Implement GiftList.vue

**Tasks:**

1. Display list of gift cards
2. Handle empty state
3. Handle loading state
4. Support pagination (infinite scroll or load more button)

**Time Estimate:** 4-6 hours

---

### Step 4.4: Implement GiftCard.vue

**Tasks:**

1. Display gift summary
2. Show giver/recipient
3. Show occasion, state, price
4. Show thank you status
5. Action buttons (edit, delete)
6. Click to expand/view details

**Time Estimate:** 6-8 hours

---

### Step 4.5: Implement GiftForm.vue

**Tasks:**

1. Create/edit form with all fields
2. Dynamic field requirements based on type (received/given)
3. Contact selectors for giver/recipient
4. Date pickers
5. Currency input with formatting
6. Photo upload (if implemented)
7. Form validation (client-side + server errors)
8. Submit via AJAX
9. Handle success/error responses

**Time Estimate:** 12-16 hours

---

### Step 4.6: Implement Remaining Components

- **ThankYouToggle.vue** (2-3 hours)
- **GiftFilters.vue** (4-5 hours)
- **ConfirmDeleteModal.vue** (2-3 hours)

**Total Estimate:** 8-11 hours

---

### Step 4.7: Add Navigation Link

**File:** Contact page navigation

**Tasks:**

1. Add "Gifts" tab to contact page
2. Link to `/vaults/{vault}/contacts/{contact}/gifts`
3. Show pending thank you count badge

**Time Estimate:** 1-2 hours

---

## Phase 5: Testing

**Duration:** 2-3 weeks  
**Complexity:** High

### Step 5.1: Unit Tests for Services

**Directory:** `tests/Unit/Domains/Contact/ManageGifts/Services/`

**Files:**

- `CreateGiftTest.php` (13 tests)
- `UpdateGiftTest.php` (11 tests)
- `DestroyGiftTest.php` (6 tests)
- `ToggleThankYouSentTest.php` (10 tests)

**Reference:** See `TEST_PLAN.md` section "Unit Tests"

**Time Estimate:** 16-20 hours

---

### Step 5.2: Feature Tests for Controllers

**Directory:** `tests/Feature/Domains/Contact/ManageGifts/Web/Controllers/`

**File:** `ContactGiftControllerTest.php` (22 tests)

**Tests Include:**

- Authentication required
- Permission checks
- Successful operations
- Validation errors
- Vault isolation
- Thank you note restrictions

**Reference:** See `TEST_PLAN.md` section "Feature Tests"

**Time Estimate:** 12-16 hours

---

### Step 5.3: E2E Tests with Laravel Dusk

**Directory:** `tests/E2E/Gift/`

**Files:**

- `CreateReceivedGiftTest.php`
- `UpdateGiftTest.php`
- `DeleteGiftTest.php`
- `ThankYouNoteTest.php`
- `SearchGiftsTest.php`
- `GiftPermissionsTest.php`

**Reference:** See `E2E_TEST_IMPLEMENTATION.md`

**Time Estimate:** 16-20 hours

---

### Step 5.4: Test Coverage Report

**Commands:**

```bash
php artisan test --coverage --min=80
php artisan test --coverage-filter=app/Domains/Contact/ManageGifts
```

**Target:** 90%+ coverage for Gift domain

**Time Estimate:** 2-4 hours (fixing coverage gaps)

---

## Phase 6: Deployment

**Duration:** 1 week  
**Complexity:** Medium

### Step 6.1: Staging Deployment

**Reference:** See `DEPLOYMENT_CHECKLIST.md`

**Tasks:**

1. Run all pre-deployment checks
2. Backup staging database
3. Deploy code to staging
4. Run migrations
5. Clear caches
6. Run smoke tests
7. Manual UAT testing
8. Performance testing

**Time Estimate:** 8-12 hours

---

### Step 6.2: Production Deployment

**Tasks:**

1. Schedule deployment window
2. Notify stakeholders
3. Backup production database
4. Enable maintenance mode
5. Deploy code
6. Run migrations
7. Clear caches
8. Disable maintenance mode
9. Run post-deployment verification
10. Monitor for 24 hours

**Reference:** See `DEPLOYMENT_CHECKLIST.md` section "Production Deployment"

**Time Estimate:** 3-4 hours (actual deployment)

---

### Step 6.3: Monitoring Setup

**Tasks:**

1. Set up Prometheus metrics collection
2. Create Grafana dashboard
3. Configure Sentry error tracking
4. Set up alert rules
5. Configure health checks

**Reference:** See `MONITORING_SETUP.md`

**Time Estimate:** 4-6 hours

---

## Success Criteria

### Functional Requirements

- [ ] Users can create received gifts from life events
- [ ] Users can create given gifts from contact pages
- [ ] Users can edit gift details
- [ ] Users can delete gifts with confirmation
- [ ] Users can mark thank you notes as sent (received gifts only)
- [ ] Users can search gifts by name/description
- [ ] Users can filter gifts by occasion, type, state
- [ ] Gift ideas can be created and converted to actual gifts
- [ ] Pagination works correctly for contacts with many gifts
- [ ] All CRUD operations respect vault permissions

### Technical Requirements

- [ ] All database migrations run successfully on SQLite, MySQL, PostgreSQL
- [ ] All unit tests pass (90%+ service coverage)
- [ ] All feature tests pass (100% controller endpoint coverage)
- [ ] All E2E tests pass
- [ ] No console errors in frontend
- [ ] API responses match contracts
- [ ] Vault isolation security validated
- [ ] Performance targets met (< 500ms page load, < 200ms operations)

### Quality Requirements

- [ ] Code follows Monica's coding standards
- [ ] All services extend BaseService correctly
- [ ] ViewHelpers follow Monica's pattern
- [ ] Controllers return JSON (not Inertia redirects)
- [ ] User parameter passed to all ViewHelper methods
- [ ] DateHelper and MonetaryNumberHelper used for formatting
- [ ] No N+1 query problems
- [ ] Proper indexes on database

### Documentation Requirements

- [ ] All code has PHPDoc comments
- [ ] User documentation published
- [ ] API documentation updated
- [ ] Changelog entry created
- [ ] Release notes prepared

---

## Timeline Summary

| Phase                              | Duration  | Start   | End     |
| ---------------------------------- | --------- | ------- | ------- |
| Phase 1: Database & Models         | 1-2 weeks | Week 1  | Week 2  |
| Phase 2: Service Layer             | 2-3 weeks | Week 2  | Week 5  |
| Phase 3: Controllers & ViewHelpers | 2 weeks   | Week 5  | Week 7  |
| Phase 4: Frontend Components       | 3-4 weeks | Week 7  | Week 11 |
| Phase 5: Testing                   | 2-3 weeks | Week 8  | Week 11 |
| Phase 6: Deployment                | 1 week    | Week 11 | Week 12 |

**Note:** Phases 4 and 5 overlap (testing begins as frontend components are completed)

**Total Duration:** 10-12 weeks

---

## Risk Mitigation

### Risk 1: Frontend Complexity Underestimated

**Likelihood:** Medium  
**Impact:** High  
**Mitigation:**

- Build MVP first (basic CRUD, no advanced filters)
- Add features incrementally
- Allocate buffer time (Week 12-13 if needed)

### Risk 2: Vault Isolation Security Issues

**Likelihood:** Low  
**Impact:** Critical  
**Mitigation:**

- Follow validation order strictly (see CRITICAL_DESIGN_FIXES)
- Write comprehensive security tests
- Conduct security review before production

### Risk 3: Performance Issues with Large Gift Lists

**Likelihood:** Medium  
**Impact:** Medium  
**Mitigation:**

- Implement pagination from day 1
- Use eager loading to prevent N+1
- Monitor query performance
- Add indexes as specified

### Risk 4: Migration Issues on Different Databases

**Likelihood:** Low  
**Impact:** High  
**Mitigation:**

- Test migrations on all 3 databases (SQLite, MySQL, PostgreSQL)
- Use database-agnostic migration syntax
- Test rollback procedures

---

## Next Steps

### Immediate (Before Starting)

1. ✅ Review all design documents
2. ✅ Ensure all critical fixes are understood
3. [ ] Set up development environment
4. [ ] Create feature branch: `git checkout -b feature/gift-tracking`
5. [ ] Create GitHub issue/project for tracking

### Week 1

1. [ ] Start Phase 1: Database migrations
2. [ ] Create Gift model
3. [ ] Add relationships to Contact/LifeEvent models
4. [ ] Create Gift factory
5. [ ] Test all database operations

### Ongoing

- Commit frequently with descriptive messages
- Write tests as you build features
- Update documentation as needed
- Keep design documents in sync with implementation

---

## Resources

### Design Documents

- `HIGH_LEVEL_DESIGN.md` - Architecture and patterns
- `LOW_LEVEL_DESIGN.md` - Detailed code specifications
- `API_CONTRACTS.md` - API endpoint specifications
- `TEST_PLAN.md` - Testing strategy
- `CRITICAL_DESIGN_FIXES.md` - Important fixes and patterns

### External Resources

- Monica GitHub: https://github.com/monicahq/monica
- Laravel Documentation: https://laravel.com/docs/11.x
- Vue 3 Documentation: https://vuejs.org/guide/
- Laravel Dusk: https://laravel.com/docs/11.x/dusk

---

## Conclusion

This implementation roadmap provides a clear, step-by-step path to building the Gift Tracking feature. All critical design issues have been resolved, patterns have been corrected, and the design is ready for implementation.

**The design is solid. Let's build it! 🚀**

---

**Document Version:** 1.0  
**Last Updated:** 2026-02-08  
**Status:** ✅ Ready for Implementation
