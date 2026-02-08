# USER STORIES - GIFT TRACKING FEATURE

**Epic:** Gift Tracking for Monica CRM  
**Created:** 2026-02-08  
**Status:** Ready for Implementation

---

## Story 1: Database Schema & Gift Model

**Priority:** P0 (Blocking)  
**Estimate:** 8 hours  
**Sprint:** 1

### User Story

As a **system administrator**  
I want **the database schema for gifts to be created**  
So that **the application can store gift data persistently**

### Acceptance Criteria

- [ ] Migration creates `gifts` table with all required fields
- [ ] All foreign key constraints are in place
- [ ] All indexes are created for performance
- [ ] Migration can be rolled back cleanly
- [ ] Gift model exists with proper relationships
- [ ] Model fillable array includes all fields
- [ ] Model casts are properly defined
- [ ] Model relationships work (givenBy, givenTo, contact, lifeEvent, etc.)
- [ ] Model scopes work (received, given, pendingThankYou)
- [ ] Unit tests pass for model relationships

### Technical Tasks

1. Create migration file for gifts table
2. Define all columns with proper types
3. Add foreign key constraints with CASCADE/SET NULL
4. Add database indexes (7 total)
5. Create Gift model with fillable array
6. Define model casts for boolean/date fields
7. Create BelongsTo relationships (7 total)
8. Add query scopes (received, given, pendingThankYou)
9. Extend Contact model with gifts relationships
10. Extend LifeEvent model with gifts relationship
11. Write unit tests for model

### Definition of Done

- Migration runs successfully on fresh database
- Migration can be rolled back without errors
- All model relationships return correct data
- All unit tests pass (minimum 12 tests)
- Code follows Monica conventions

---

## Story 2: Gift Occasions & States Setup

**Priority:** P0 (Blocking)  
**Estimate:** 4 hours  
**Sprint:** 1

### User Story

As a **system administrator**  
I want **default gift occasions and states seeded in the database**  
So that **users can categorize their gifts from day one**

### Acceptance Criteria

- [ ] GiftOccasion model exists
- [ ] GiftState model exists
- [ ] Seeder creates default occasions (Birthday, Christmas, Wedding, etc.)
- [ ] Seeder creates default states (Idea, Purchased, Received, Given)
- [ ] Occasions/states are account-specific
- [ ] Each account gets defaults on creation
- [ ] Tests verify seeder works correctly

### Technical Tasks

1. Create gift_occasions table migration
2. Create gift_states table migration
3. Create GiftOccasion model
4. Create GiftState model
5. Create seeder for default occasions
6. Create seeder for default states
7. Update account creation to seed occasions/states
8. Write tests for seeders

### Definition of Done

- Both migrations run successfully
- Seeder creates all default data
- New accounts automatically get occasions/states
- All tests pass

---

## Story 3: CreateGift Service

**Priority:** P0 (Blocking)  
**Estimate:** 10 hours  
**Sprint:** 2

### User Story

As a **Monica user**  
I want **to create gift records**  
So that **I can track gifts I've received or given**

### Acceptance Criteria

- [ ] CreateGift service exists and extends BaseService
- [ ] Validation rules enforce required fields
- [ ] Permission checks prevent unauthorized access
- [ ] Giver/recipient validation enforces business rules:
  - Received gifts require giver_contact_id
  - Given gifts require recipient_contact_id
  - Giver/recipient must be in same vault
  - Giver ≠ recipient
- [ ] Gift is created with all provided fields
- [ ] Contact timestamp is updated
- [ ] Service returns created Gift model
- [ ] All edge cases are tested (13 unit tests)

### Technical Tasks

1. Create CreateGift service class
2. Implement rules() method with validation
3. Implement permissions() method
4. Implement validateGiverRecipientLogic() method
5. Implement create() method
6. Implement updateContactTimestamp() method
7. Write 13 unit tests covering all scenarios
8. Test vault isolation
9. Test permission failures
10. Test business rule violations

### Definition of Done

- Service follows BaseService pattern
- All 13 unit tests pass
- Service handles all error cases gracefully
- Code is documented with PHPDoc

---

## Story 4: UpdateGift & DestroyGift Services

**Priority:** P0 (Blocking)  
**Estimate:** 8 hours  
**Sprint:** 2

### User Story

As a **Monica user**  
I want **to edit and delete gift records**  
So that **I can keep my gift data accurate and remove mistakes**

### Acceptance Criteria

**UpdateGift:**

- [ ] Service validates gift belongs to vault
- [ ] Service updates all modifiable fields
- [ ] Type field is immutable (cannot change received ↔ given)
- [ ] Contact timestamp is updated
- [ ] All 11 unit tests pass

**DestroyGift:**

- [ ] Service validates gift belongs to vault
- [ ] Service deletes gift record
- [ ] Cascade deletes work correctly
- [ ] All 6 unit tests pass

### Technical Tasks

1. Create UpdateGift service
2. Implement validation for UpdateGift
3. Implement validateGiftBelongsToVault()
4. Implement update() method
5. Write 11 unit tests for UpdateGift
6. Create DestroyGift service
7. Implement destroy logic
8. Write 6 unit tests for DestroyGift
9. Test cascade behavior with related data

### Definition of Done

- Both services follow BaseService pattern
- All 17 unit tests pass
- Services handle all error cases
- Code is documented

---

## Story 5: ToggleThankYouSent Service

**Priority:** P1 (High)  
**Estimate:** 6 hours  
**Sprint:** 2

### User Story

As a **Monica user**  
I want **to mark received gifts as "thank you sent"**  
So that **I can track which gifts I've thanked people for**

### Acceptance Criteria

- [ ] Service toggles thank_you_sent boolean
- [ ] Sets thank_you_sent_at to today when marking as sent
- [ ] Clears thank_you_sent_at when unmarking
- [ ] Saves optional thank_you_note
- [ ] Only works for received gifts (validation)
- [ ] Returns updated gift
- [ ] All 10 unit tests pass

### Technical Tasks

1. Create ToggleThankYouSent service
2. Implement validation (received gifts only)
3. Implement toggle logic
4. Handle thank_you_note update
5. Write 10 unit tests
6. Test edge cases (given gifts, permissions)

### Definition of Done

- Service follows BaseService pattern
- All 10 unit tests pass
- Business rules enforced
- Code is documented

---

## Story 6: Gift Controller & Routes

**Priority:** P0 (Blocking)  
**Estimate:** 10 hours  
**Sprint:** 3

### User Story

As a **Monica user**  
I want **API endpoints for gift operations**  
So that **the frontend can interact with gift data**

### Acceptance Criteria

- [ ] Controller exists with 5 methods (index, store, update, destroy, thankYou)
- [ ] All methods return JSON responses (not Inertia)
- [ ] Routes are defined with auth middleware
- [ ] index() method supports cursor pagination
- [ ] All methods call appropriate services
- [ ] All methods pass Auth::user() to ViewHelper
- [ ] All 22 controller tests pass

### Technical Tasks

1. Create ContactGiftController
2. Implement index() method with pagination
3. Implement store() method
4. Implement update() method
5. Implement destroy() method
6. Implement thankYou() method
7. Define routes in web.php
8. Write 22 feature tests for controller
9. Test authentication/authorization
10. Test validation errors
11. Test JSON response formats

### Definition of Done

- All 5 controller methods work correctly
- All routes registered and accessible
- All 22 feature tests pass
- JSON responses match API_CONTRACTS.md

---

## Story 7: Gift ViewHelper

**Priority:** P0 (Blocking)  
**Estimate:** 8 hours  
**Sprint:** 3

### User Story

As a **developer**  
I want **a ViewHelper to transform Gift data for the frontend**  
So that **the API returns properly formatted, consistent data**

### Acceptance Criteria

- [ ] ModuleGiftViewHelper exists
- [ ] data() method returns complete gift list with pagination
- [ ] dtoGift() method transforms Gift model to DTO
- [ ] Uses DateHelper with User for locale formatting
- [ ] Uses MonetaryNumberHelper for currency
- [ ] Includes helper data (occasions, states, contacts)
- [ ] All 6 ViewHelper tests pass

### Technical Tasks

1. Create ModuleGiftViewHelper class
2. Implement data() static method with pagination
3. Implement dtoGift() static method
4. Implement getOccasions() helper method
5. Implement getStates() helper method
6. Implement getVaultContacts() helper method
7. Write 6 unit tests for ViewHelper
8. Test date/currency formatting
9. Test pagination metadata

### Definition of Done

- ViewHelper follows Monica pattern
- Accepts User parameter for locale
- All 6 unit tests pass
- Response matches API_CONTRACTS.md DTOs

---

## Story 8: Frontend - Gift List Component

**Priority:** P1 (High)  
**Estimate:** 12 hours  
**Sprint:** 4

### User Story

As a **Monica user**  
I want **to view a list of all gifts for a contact**  
So that **I can see gift history at a glance**

### Acceptance Criteria

- [ ] Gift index page renders at `/vaults/{vault}/contacts/{contact}/gifts`
- [ ] Displays gifts in cards/list format
- [ ] Shows gift name, description, type, amount
- [ ] Shows giver/recipient with avatar
- [ ] Shows occasion and date
- [ ] Displays "thank you sent" badge for received gifts
- [ ] Cursor pagination works (load more button)
- [ ] Empty state shows when no gifts
- [ ] Loading state during fetch
- [ ] Error handling for API failures

### Technical Tasks

1. Create Gift/Index.vue component
2. Create Gift/Partials/GiftCard.vue
3. Implement API fetch with cursor pagination
4. Implement gift list rendering
5. Add "load more" button
6. Style with Ant Design components
7. Add empty state illustration
8. Add loading spinners
9. Write Cypress E2E test

### Definition of Done

- Page renders correctly in browser
- All gifts display with correct data
- Pagination works smoothly
- E2E test passes
- Matches design mockups

---

## Story 9: Frontend - Create Gift Form

**Priority:** P1 (High)  
**Estimate:** 12 hours  
**Sprint:** 4

### User Story

As a **Monica user**  
I want **to add new gifts via a form**  
So that **I can record gifts I receive or give**

### Acceptance Criteria

- [ ] "Add Gift" button opens modal/form
- [ ] Form has all required fields (type, name)
- [ ] Form has all optional fields (description, price, dates, etc.)
- [ ] Type selector (Received/Given) shows appropriate fields
- [ ] Giver/recipient dropdowns populated with vault contacts
- [ ] Occasion dropdown populated from API
- [ ] State dropdown populated from API
- [ ] Currency and price input work correctly
- [ ] Date pickers for received_at/given_at/bought_at
- [ ] Form validation shows errors inline
- [ ] Submit creates gift via API
- [ ] Success message displays
- [ ] Gift list refreshes after create
- [ ] Form resets after successful submit

### Technical Tasks

1. Create Gift/Partials/GiftForm.vue
2. Implement form state with reactive data
3. Add all form fields with Ant Design components
4. Implement type-based conditional fields
5. Implement contact/occasion/state dropdowns
6. Add form validation
7. Implement form submit handler
8. Add success/error notifications
9. Write Cypress E2E test for create flow
10. Test validation error display

### Definition of Done

- Form works for both received and given gifts
- All validations work correctly
- Success/error states handled
- E2E test passes
- Accessible (keyboard navigation, ARIA)

---

## Story 10: Frontend - Edit Gift Form

**Priority:** P2 (Medium)  
**Estimate:** 8 hours  
**Sprint:** 5

### User Story

As a **Monica user**  
I want **to edit existing gifts**  
So that **I can correct mistakes or add missing information**

### Acceptance Criteria

- [ ] Edit button on gift card opens form
- [ ] Form pre-fills with existing gift data
- [ ] Type field is disabled (immutable)
- [ ] All other fields are editable
- [ ] Submit updates gift via API
- [ ] Gift card refreshes with new data
- [ ] Cancel button closes form without saving
- [ ] E2E test passes

### Technical Tasks

1. Reuse GiftForm.vue in edit mode
2. Add "edit" prop to GiftForm
3. Implement data pre-filling
4. Disable type field in edit mode
5. Implement update API call
6. Update gift in list after save
7. Write Cypress E2E test for edit flow

### Definition of Done

- Edit form works correctly
- Cannot change gift type
- Updates reflect in UI immediately
- E2E test passes

---

## Story 11: Frontend - Delete Gift

**Priority:** P2 (Medium)  
**Estimate:** 4 hours  
**Sprint:** 5

### User Story

As a **Monica user**  
I want **to delete gifts**  
So that **I can remove incorrect or unwanted records**

### Acceptance Criteria

- [ ] Delete button shows on gift card
- [ ] Confirmation modal appears before delete
- [ ] Delete calls API endpoint
- [ ] Gift removed from list on success
- [ ] Error message if delete fails
- [ ] E2E test passes

### Technical Tasks

1. Add delete button to GiftCard.vue
2. Implement confirmation modal
3. Implement delete API call
4. Remove gift from list on success
5. Show error notification on failure
6. Write Cypress E2E test

### Definition of Done

- Delete requires confirmation
- API call succeeds
- UI updates correctly
- E2E test passes

---

## Story 12: Frontend - Thank You Toggle

**Priority:** P1 (High)  
**Estimate:** 6 hours  
**Sprint:** 5

### User Story

As a **Monica user**  
I want **to mark received gifts as "thank you sent"**  
So that **I remember which people I've thanked**

### Acceptance Criteria

- [ ] Checkbox/toggle shows on received gift cards
- [ ] Clicking toggle calls API endpoint
- [ ] Thank you status updates immediately
- [ ] Optional thank you note field appears
- [ ] Note can be added/edited
- [ ] Badge shows "Thank You Sent" with date
- [ ] Toggle only shows for received gifts
- [ ] E2E test passes

### Technical Tasks

1. Add thank you toggle to GiftCard.vue
2. Implement toggle handler
3. Add thank you note textarea (optional)
4. Call thank you API endpoint
5. Update UI after toggle
6. Show/hide badge based on status
7. Write Cypress E2E test

### Definition of Done

- Toggle works smoothly
- Note can be added
- UI updates instantly
- Only works for received gifts
- E2E test passes

---

## Story 13: Frontend - Link Gift to Life Event

**Priority:** P2 (Medium)  
**Estimate:** 6 hours  
**Sprint:** 6

### User Story

As a **Monica user**  
I want **to link gifts to life events**  
So that **I remember the context of each gift**

### Acceptance Criteria

- [ ] Gift form has life event dropdown
- [ ] Dropdown populated with contact's life events
- [ ] Selected event displays on gift card
- [ ] Link can be added/removed via edit
- [ ] Clicking event name navigates to life event page
- [ ] E2E test passes

### Technical Tasks

1. Add life event dropdown to GiftForm.vue
2. Fetch contact's life events from API
3. Display selected event on GiftCard.vue
4. Make event name clickable (navigate to event)
5. Write Cypress E2E test

### Definition of Done

- Life event dropdown works
- Event displays on card
- Navigation works
- E2E test passes

---

## Story 14: Frontend - Gift Filtering & Search

**Priority:** P3 (Low)  
**Estimate:** 8 hours  
**Sprint:** 6

### User Story

As a **Monica user**  
I want **to filter and search gifts**  
So that **I can quickly find specific gifts**

### Acceptance Criteria

- [ ] Filter by type (Received/Given/All)
- [ ] Filter by occasion
- [ ] Filter by thank you status (pending/sent)
- [ ] Search by gift name
- [ ] Filters work together (AND logic)
- [ ] Clear filters button
- [ ] Filtered count displayed
- [ ] Client-side filtering (no API calls)

### Technical Tasks

1. Add filter controls to Index.vue
2. Implement type filter dropdown
3. Implement occasion filter dropdown
4. Implement thank you status filter
5. Add search input
6. Implement client-side filtering logic
7. Add clear filters button
8. Show filtered count
9. Write Cypress E2E test

### Definition of Done

- All filters work correctly
- Filters combine with AND logic
- Search is case-insensitive
- Performance is good (100+ gifts)
- E2E test passes

---

## Story 15: Integration Tests & E2E Tests

**Priority:** P1 (High)  
**Estimate:** 10 hours  
**Sprint:** 6

### User Story

As a **developer**  
I want **comprehensive integration and E2E tests**  
So that **the feature works reliably end-to-end**

### Acceptance Criteria

- [ ] All 10 integration tests pass
- [ ] All 8 E2E tests pass
- [ ] Complete gift workflow tested (create → edit → thank you → delete)
- [ ] Vault isolation tested
- [ ] Permission scenarios tested
- [ ] N+1 query prevention verified
- [ ] Cascade deletes tested

### Technical Tasks

1. Write 10 integration tests (TEST_PLAN.md:681-776)
2. Write 8 Dusk/Cypress E2E tests (TEST_PLAN.md:788-870)
3. Test complete workflows
4. Test error scenarios
5. Test permission edge cases
6. Run performance tests (N+1 queries)
7. Test cascade deletes

### Definition of Done

- All 10 integration tests pass
- All 8 E2E tests pass
- Test coverage > 85%
- No N+1 query issues
- All edge cases covered

---

## Story 16: Deployment & Documentation

**Priority:** P1 (High)  
**Estimate:** 6 hours  
**Sprint:** 7

### User Story

As a **system administrator**  
I want **deployment procedures and user documentation**  
So that **the feature can be safely deployed to production**

### Acceptance Criteria

- [ ] Deployment checklist completed
- [ ] Migration tested on staging
- [ ] Rollback procedure tested
- [ ] User documentation written
- [ ] Feature flag configured (if applicable)
- [ ] Monitoring alerts configured
- [ ] Performance baseline established

### Technical Tasks

1. Review DEPLOYMENT_CHECKLIST.md
2. Run migrations on staging
3. Test rollback procedure
4. Update USER_DOCUMENTATION.md
5. Configure feature flag (optional)
6. Set up monitoring (MONITORING_SETUP.md)
7. Establish performance baseline
8. Train support team (if needed)

### Definition of Done

- Staging deployment successful
- Rollback procedure verified
- Documentation complete
- Monitoring active
- Support team trained

---

## Story Priority & Sprint Planning

### Sprint 1 (Stories 1-2): Database Foundation

- Story 1: Database Schema & Gift Model (8h)
- Story 2: Gift Occasions & States (4h)
- **Total: 12 hours**

### Sprint 2 (Stories 3-5): Service Layer

- Story 3: CreateGift Service (10h)
- Story 4: UpdateGift & DestroyGift Services (8h)
- Story 5: ToggleThankYouSent Service (6h)
- **Total: 24 hours**

### Sprint 3 (Stories 6-7): Controller & ViewHelper

- Story 6: Gift Controller & Routes (10h)
- Story 7: Gift ViewHelper (8h)
- **Total: 18 hours**

### Sprint 4 (Stories 8-9): Frontend Core

- Story 8: Gift List Component (12h)
- Story 9: Create Gift Form (12h)
- **Total: 24 hours**

### Sprint 5 (Stories 10-12): Frontend CRUD

- Story 10: Edit Gift Form (8h)
- Story 11: Delete Gift (4h)
- Story 12: Thank You Toggle (6h)
- **Total: 18 hours**

### Sprint 6 (Stories 13-15): Polish & Testing

- Story 13: Link to Life Event (6h)
- Story 14: Filtering & Search (8h)
- Story 15: Integration & E2E Tests (10h)
- **Total: 24 hours**

### Sprint 7 (Story 16): Deployment

- Story 16: Deployment & Documentation (6h)
- **Total: 6 hours**

**Grand Total: 126 hours (~6-7 weeks at 20 hours/week)**

---

## Dependencies

```
Story 1 ─┬─> Story 2 ──> Story 3 ─┬─> Story 6 ──> Story 8 ──> Story 13 ──> Story 15
         │                        │              │
         │                        └─> Story 4 ───┤
         │                        │              │
         │                        └─> Story 5 ───┴─> Story 7 ──> Story 9 ──> Story 14
                                                                │
                                                                ├─> Story 10
                                                                │
                                                                ├─> Story 11
                                                                │
                                                                └─> Story 12 ──> Story 16
```

---

## Success Metrics

**Development:**

- All 126 hours completed
- All 102+ tests passing
- Code coverage > 85%
- Zero critical bugs in production

**User Adoption:**

- 50% of active users create at least 1 gift within 30 days
- Average 5 gifts per user after 60 days
- < 2% error rate on gift operations

**Performance:**

- Gift list loads in < 500ms (100 gifts)
- Create/update operations < 200ms
- Zero N+1 query issues

---

## Notes

- All stories follow Monica's existing patterns (BaseService, ViewHelper, JSON responses)
- Security is enforced at service layer (vault isolation, permissions)
- Frontend uses Vue 3 + Ant Design
- API follows RESTful conventions
- Tests are comprehensive (unit, feature, integration, E2E)
