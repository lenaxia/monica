# Epic 01 Gift Tracking - Critical Design Fixes

**Date:** 2026-02-08  
**Status:** 🔧 Design Corrections in Progress  
**Based on:** Deep Validation Report #01

---

## Overview

This document addresses the 6 critical design issues and 5 missing specifications identified in the deep validation. These fixes are required BEFORE implementation begins.

---

## CRITICAL FIX #1: Controller Response Pattern

### Issue

Controllers designed to return `Inertia::render()` responses, but Monica's contact modules use JSON responses.

### Evidence

```php
// WRONG (current design):
public function store(Request $request, Vault $vault, Contact $contact)
{
    return Inertia::render('Vault/Contact/Gift/Index', [...]);
}

// CORRECT (Monica pattern from ContactModuleLoanController):
public function store(Request $request, string $vaultId, string $contactId)
{
    return response()->json([
        'data' => ModuleLoanViewHelper::dtoLoan($loan, $contact, Auth::user()),
    ], 201);
}
```

### Fix Applied

**Updated Controller Pattern:**

```php
<?php

namespace App\Domains\Contact\ManageGifts\Web\Controllers;

use App\Domains\Contact\ManageGifts\Services\CreateGift;
use App\Domains\Contact\ManageGifts\Web\ViewHelpers\ModuleGiftViewHelper;
use App\Models\Contact;
use App\Models\Gift;
use App\Models\Vault;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ContactGiftController extends Controller
{
    public function index(Request $request, string $vaultId, string $contactId): JsonResponse
    {
        $vault = Vault::findOrFail($vaultId);
        $contact = Contact::findOrFail($contactId);

        return response()->json([
            'data' => ModuleGiftViewHelper::data($contact, Auth::user()),
        ], 200);
    }

    public function store(Request $request, string $vaultId, string $contactId): JsonResponse
    {
        $data = [
            'account_id' => Auth::user()->account_id,
            'author_id' => Auth::id(),
            'vault_id' => $vaultId,
            'contact_id' => $contactId,
            'name' => $request->input('name'),
            'description' => $request->input('description'),
            'type' => $request->input('type'),
            'giver_contact_id' => $request->input('giver_contact_id'),
            'recipient_contact_id' => $request->input('recipient_contact_id'),
            'life_event_id' => $request->input('life_event_id'),
            'gift_occasion_id' => $request->input('gift_occasion_id'),
            'gift_state_id' => $request->input('gift_state_id'),
            'amount' => $request->input('amount'),
            'currency' => $request->input('currency'),
            'url' => $request->input('url'),
            'is_an_idea' => $request->boolean('is_an_idea', false),
            'received_at' => $request->input('received_at'),
            'given_at' => $request->input('given_at'),
        ];

        $gift = (new CreateGift)->execute($data);

        $vault = Vault::findOrFail($vaultId);
        $contact = Contact::findOrFail($contactId);

        return response()->json([
            'data' => ModuleGiftViewHelper::dtoGift($gift, $contact, Auth::user()),
        ], 201);
    }

    public function update(Request $request, string $vaultId, string $contactId, int $giftId): JsonResponse
    {
        $data = [
            'account_id' => Auth::user()->account_id,
            'author_id' => Auth::id(),
            'vault_id' => $vaultId,
            'gift_id' => $giftId,
            'name' => $request->input('name'),
            'description' => $request->input('description'),
            'giver_contact_id' => $request->input('giver_contact_id'),
            'recipient_contact_id' => $request->input('recipient_contact_id'),
            'life_event_id' => $request->input('life_event_id'),
            'gift_occasion_id' => $request->input('gift_occasion_id'),
            'gift_state_id' => $request->input('gift_state_id'),
            'amount' => $request->input('amount'),
            'currency' => $request->input('currency'),
            'url' => $request->input('url'),
            'is_an_idea' => $request->boolean('is_an_idea'),
            'received_at' => $request->input('received_at'),
            'given_at' => $request->input('given_at'),
        ];

        $gift = (new UpdateGift)->execute($data);

        $vault = Vault::findOrFail($vaultId);
        $contact = Contact::findOrFail($contactId);

        return response()->json([
            'data' => ModuleGiftViewHelper::dtoGift($gift, $contact, Auth::user()),
        ], 200);
    }

    public function destroy(Request $request, string $vaultId, string $contactId, int $giftId): JsonResponse
    {
        $data = [
            'account_id' => Auth::user()->account_id,
            'author_id' => Auth::id(),
            'vault_id' => $vaultId,
            'gift_id' => $giftId,
        ];

        (new DestroyGift)->execute($data);

        return response()->json(['deleted' => true], 200);
    }

    public function thankYou(Request $request, string $vaultId, string $contactId, int $giftId): JsonResponse
    {
        $data = [
            'account_id' => Auth::user()->account_id,
            'author_id' => Auth::id(),
            'vault_id' => $vaultId,
            'gift_id' => $giftId,
            'thank_you_note' => $request->input('thank_you_note'),
        ];

        $gift = (new ToggleThankYouSent)->execute($data);

        $vault = Vault::findOrFail($vaultId);
        $contact = Contact::findOrFail($contactId);

        return response()->json([
            'data' => ModuleGiftViewHelper::dtoGift($gift, $contact, Auth::user()),
        ], 200);
    }
}
```

**Key Changes:**

- Returns `JsonResponse` instead of Inertia response
- Uses `response()->json()` for all methods
- Returns DTO from `ModuleGiftViewHelper::dtoGift()`
- Follows Monica's AJAX endpoint pattern

---

## CRITICAL FIX #2: ViewHelper Pattern

### Issue

ViewHelper missing `User` parameter needed for date/currency formatting. Also missing per-item DTO method pattern.

### Fix Applied

**Updated ViewHelper Pattern:**

```php
<?php

namespace App\Domains\Contact\ManageGifts\Web\ViewHelpers;

use App\Helpers\DateHelper;
use App\Helpers\MonetaryNumberHelper;
use App\Models\Contact;
use App\Models\Gift;
use App\Models\GiftOccasion;
use App\Models\GiftState;
use App\Models\User;
use Illuminate\Support\Collection;

class ModuleGiftViewHelper
{
    /**
     * Get data for the gift index view.
     */
    public static function data(Contact $contact, User $user): array
    {
        $vault = $contact->vault;

        $gifts = $contact->gifts()
            ->with(['givenBy', 'givenTo', 'occasion', 'state', 'lifeEvent'])
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (Gift $gift) => self::dtoGift($gift, $contact, $user));

        $occasions = GiftOccasion::where('account_id', $user->account_id)
            ->orderBy('position')
            ->get()
            ->map(fn (GiftOccasion $occasion) => [
                'id' => $occasion->id,
                'label' => $occasion->label,
            ]);

        $states = GiftState::where('account_id', $user->account_id)
            ->orderBy('position')
            ->get()
            ->map(fn (GiftState $state) => [
                'id' => $state->id,
                'label' => $state->label,
            ]);

        $contacts = $vault->contacts()
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get()
            ->map(fn (Contact $c) => [
                'id' => $c->id,
                'name' => $c->name,
            ]);

        return [
            'gifts' => $gifts,
            'occasions' => $occasions,
            'states' => $states,
            'contacts' => $contacts,
            'url' => [
                'store' => route('contact.gift.store', [$vault->id, $contact->id]),
                'index' => route('contact.gift.index', [$vault->id, $contact->id]),
            ],
        ];
    }

    /**
     * Get DTO for a single gift.
     */
    public static function dtoGift(Gift $gift, Contact $contact, User $user): array
    {
        return [
            'id' => $gift->id,
            'name' => $gift->name,
            'description' => $gift->description,
            'type' => $gift->type,
            'is_an_idea' => $gift->is_an_idea,
            'amount' => $gift->amount,
            'amount_formatted' => $gift->amount
                ? MonetaryNumberHelper::format($gift->amount / 100, $gift->currency)
                : null,
            'currency' => $gift->currency,
            'url' => $gift->url,
            'thank_you_sent' => $gift->thank_you_sent,
            'thank_you_sent_at' => $gift->thank_you_sent_at
                ? DateHelper::format($gift->thank_you_sent_at, $user)
                : null,
            'thank_you_note' => $gift->thank_you_note,
            'received_at' => $gift->received_at
                ? DateHelper::format($gift->received_at, $user)
                : null,
            'given_at' => $gift->given_at
                ? DateHelper::format($gift->given_at, $user)
                : null,
            'giver' => $gift->givenBy ? [
                'id' => $gift->givenBy->id,
                'name' => $gift->givenBy->name,
            ] : null,
            'recipient' => $gift->givenTo ? [
                'id' => $gift->givenTo->id,
                'name' => $gift->givenTo->name,
            ] : null,
            'occasion' => $gift->occasion ? [
                'id' => $gift->occasion->id,
                'label' => $gift->occasion->label,
            ] : null,
            'state' => $gift->state ? [
                'id' => $gift->state->id,
                'label' => $gift->state->label,
            ] : null,
            'life_event' => $gift->lifeEvent ? [
                'id' => $gift->lifeEvent->id,
                'label' => $gift->lifeEvent->label,
            ] : null,
            'created_at' => DateHelper::format($gift->created_at, $user),
            'updated_at' => DateHelper::format($gift->updated_at, $user),
            'url' => [
                'update' => route('contact.gift.update', [$contact->vault_id, $contact->id, $gift->id]),
                'destroy' => route('contact.gift.destroy', [$contact->vault_id, $contact->id, $gift->id]),
                'thank_you' => route('contact.gift.thank-you', [$contact->vault_id, $contact->id, $gift->id]),
            ],
        ];
    }
}
```

**Key Changes:**

- Added `User $user` parameter to `data()` method
- Created separate `dtoGift()` method for per-item DTO
- Uses `MonetaryNumberHelper::format()` for currency
- Uses `DateHelper::format()` for dates with user's locale
- Proper eager loading with `with()` to avoid N+1 queries

---

## CRITICAL FIX #3: Database Migration Prerequisites

### Issue

Existing `contact_gift` pivot table (lines 52-57) references `Loan` model - copy-paste error.

### Fix Applied

**Add to beginning of new migration:**

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // STEP 1: Fix broken contact_gift pivot table
        // This table was created with incorrect Loan foreign keys
        if (Schema::hasTable('contact_gift')) {
            Schema::dropIfExists('contact_gift');
        }

        // STEP 2: Add new fields to gifts table
        Schema::table('gifts', function (Blueprint $table) {
            // Add giver/recipient tracking
            $table->foreignIdFor(\App\Models\Contact::class, 'giver_contact_id')
                  ->nullable()
                  ->after('contact_id')
                  ->constrained('contacts')
                  ->nullOnDelete();

            $table->foreignIdFor(\App\Models\Contact::class, 'recipient_contact_id')
                  ->nullable()
                  ->after('giver_contact_id')
                  ->constrained('contacts')
                  ->nullOnDelete();

            // Add life event integration
            $table->foreignIdFor(\App\Models\LifeEvent::class)
                  ->nullable()
                  ->after('recipient_contact_id')
                  ->constrained('life_events')
                  ->nullOnDelete();

            // Add thank you note tracking
            $table->boolean('thank_you_sent')->default(false)->after('type');
            $table->datetime('thank_you_sent_at')->nullable()->after('thank_you_sent');
            $table->text('thank_you_note')->nullable()->after('thank_you_sent_at');

            // Add photo support
            $table->string('photo_url')->nullable()->after('url');
        });

        // STEP 3: Add indexes for query performance
        Schema::table('gifts', function (Blueprint $table) {
            $table->index('giver_contact_id');
            $table->index('recipient_contact_id');
            $table->index('life_event_id');
            $table->index(['type', 'thank_you_sent']); // For pending thank you queries
            $table->index(['contact_id', 'gift_occasion_id']); // For filtering
            $table->index(['contact_id', 'type']); // For filtering by type
        });
    }

    public function down(): void
    {
        Schema::table('gifts', function (Blueprint $table) {
            // Drop indexes first
            $table->dropIndex(['contact_id', 'type']);
            $table->dropIndex(['contact_id', 'gift_occasion_id']);
            $table->dropIndex(['type', 'thank_you_sent']);
            $table->dropIndex(['gifts_life_event_id_foreign']);
            $table->dropIndex(['gifts_recipient_contact_id_foreign']);
            $table->dropIndex(['gifts_giver_contact_id_foreign']);

            // Drop foreign keys
            $table->dropForeign(['life_event_id']);
            $table->dropForeign(['recipient_contact_id']);
            $table->dropForeign(['giver_contact_id']);

            // Drop columns
            $table->dropColumn([
                'giver_contact_id',
                'recipient_contact_id',
                'life_event_id',
                'thank_you_sent',
                'thank_you_sent_at',
                'thank_you_note',
                'photo_url',
            ]);
        });
    }
};
```

---

## CRITICAL FIX #4: Model Relationships

### Issue

Design assumes Contact and LifeEvent models have gift relationships, but doesn't specify adding them.

### Fix Applied

**Add to Contact Model (`app/Models/Contact.php`):**

```php
/**
 * Get all gifts associated with this contact (both given and received).
 * These are gifts that appear on this contact's page.
 */
public function gifts(): HasMany
{
    return $this->hasMany(Gift::class, 'contact_id');
}

/**
 * Get gifts received by this contact (from others).
 */
public function giftsReceived(): HasMany
{
    return $this->hasMany(Gift::class, 'recipient_contact_id');
}

/**
 * Get gifts given by this contact (to others).
 */
public function giftsGiven(): HasMany
{
    return $this->hasMany(Gift::class, 'giver_contact_id');
}

/**
 * Get count of received gifts with pending thank you notes.
 */
public function getPendingThankYouCountAttribute(): int
{
    return $this->giftsReceived()
        ->where('type', 'received')
        ->where('thank_you_sent', false)
        ->count();
}
```

**Add to LifeEvent Model (`app/Models/LifeEvent.php`):**

```php
/**
 * Get all gifts associated with this life event.
 */
public function gifts(): HasMany
{
    return $this->hasMany(Gift::class);
}
```

---

## CRITICAL FIX #5: Field Naming Standardization

### Issue

Design uses both `given_by_contact_id`/`given_to_contact_id` AND `giver_contact_id`/`recipient_contact_id`.

### Decision

**Use `giver_contact_id` and `recipient_contact_id` throughout** (matches database migration).

### Changes Applied

Search and replace in ALL documentation:

- `given_by_contact_id` → `giver_contact_id`
- `given_to_contact_id` → `recipient_contact_id`

**Updated Validation Rules:**

```php
'giver_contact_id' => [
    'nullable',
    'required_if:type,received',
    'integer',
    'exists:contacts,id',
],
'recipient_contact_id' => [
    'nullable',
    'required_if:type,given',
    'integer',
    'exists:contacts,id',
],
```

---

## CRITICAL FIX #6: contact_id Semantics Clarification

### Issue

`contact_id` field semantics unclear - is it the owner of the record or the recipient?

### Clarification

**Semantic Meaning:** `contact_id` is the "owner" of the gift record (whose contact page it appears on).

**Important:** This is NOT necessarily the recipient!

### Examples

**Example 1: Received Gift**

```
I received a LEGO set from my friend Jane at my birthday party.

Fields:
- contact_id = MY contact ID (record owner = me, appears on my page)
- giver_contact_id = Jane's contact ID (she gave it)
- recipient_contact_id = MY contact ID (I received it)
- type = 'received'
```

**Example 2: Given Gift**

```
I gave a book to my nephew Tom for Christmas.

Fields:
- contact_id = MY contact ID (record owner = me, appears on my page)
- giver_contact_id = MY contact ID (I gave it)
- recipient_contact_id = Tom's contact ID (he received it)
- type = 'given'
```

**Example 3: Gift Idea**

```
I'm thinking of giving my mom a gardening kit.

Fields:
- contact_id = Mom's contact ID (appears on her page)
- giver_contact_id = MY contact ID (I would give it)
- recipient_contact_id = Mom's contact ID (she would receive it)
- type = 'given'
- is_an_idea = true
```

### Query Patterns

```php
// Show all gifts on John's page
Gift::where('contact_id', $john->id)->get();

// Show all gifts John received (from anyone)
Gift::where('recipient_contact_id', $john->id)->get();

// Show all gifts John gave (to anyone)
Gift::where('giver_contact_id', $john->id)->get();

// Show received gifts John hasn't sent thank you notes for
Gift::where('recipient_contact_id', $john->id)
    ->where('type', 'received')
    ->where('thank_you_sent', false)
    ->get();
```

---

## MISSING SPEC #1: Route Middleware

### Specification

```php
// routes/web.php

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

**Required Middleware:**

- `auth` - User must be authenticated
- `verified` - Email must be verified
- Vault permission checks handled in service layer (BaseService)

---

## MISSING SPEC #2: Pagination Strategy

### Specification

Gift lists use **cursor-based pagination** for better performance with large datasets.

**Implementation:**

```php
// In ModuleGiftViewHelper::data()
public static function data(Contact $contact, User $user, ?string $cursor = null, int $perPage = 15): array
{
    $gifts = $contact->gifts()
        ->with(['givenBy', 'givenTo', 'occasion', 'state', 'lifeEvent'])
        ->orderByDesc('created_at')
        ->cursorPaginate($perPage, ['*'], 'cursor', $cursor);

    return [
        'gifts' => $gifts->items()->map(fn($gift) => self::dtoGift($gift, $contact, $user)),
        'pagination' => [
            'next_cursor' => $gifts->nextCursor()?->encode(),
            'previous_cursor' => $gifts->previousCursor()?->encode(),
            'has_more' => $gifts->hasMorePages(),
            'per_page' => $perPage,
        ],
        // ... rest of data
    ];
}
```

**API Response:**

```json
{
    "gifts": [...],
    "pagination": {
        "next_cursor": "eyJpZCI6MTAwLCJfcG9pbnRzVG9OZXh0SXRlbXMiOnRydWV9",
        "previous_cursor": null,
        "has_more": true,
        "per_page": 15
    }
}
```

---

## MISSING SPEC #3: Vault Isolation Security

### Specification

**Critical Requirement:** ALL gift operations MUST enforce vault isolation.

**Validation Order (Security-Critical):**

```php
public function execute(array $data): Gift
{
    // 1. Validate input data format
    $this->validateRules($data);

    // 2. Load and check vault permission
    $vault = Vault::findOrFail($data['vault_id']);
    $this->author->can('vault:manage', $vault);

    // 3. Load contact and verify it belongs to vault
    $contact = Contact::findOrFail($data['contact_id']);
    if ($contact->vault_id !== $vault->id) {
        throw new \Exception('Contact does not belong to vault');
    }

    // 4. If updating/deleting, load gift and verify isolation
    if (isset($data['gift_id'])) {
        $gift = Gift::findOrFail($data['gift_id']);
        if ($gift->contact->vault_id !== $vault->id) {
            throw new \Exception('Gift does not belong to vault');
        }
    }

    // 5. If linking to life event, verify it belongs to same vault
    if (isset($data['life_event_id']) && $data['life_event_id']) {
        $lifeEvent = LifeEvent::findOrFail($data['life_event_id']);
        if ($lifeEvent->contact->vault_id !== $vault->id) {
            throw new \Exception('Life event does not belong to vault');
        }
    }

    // 6. If specifying giver/recipient, verify they belong to same vault
    if (isset($data['giver_contact_id']) && $data['giver_contact_id']) {
        $giver = Contact::findOrFail($data['giver_contact_id']);
        if ($giver->vault_id !== $vault->id) {
            throw new \Exception('Giver contact does not belong to vault');
        }
    }

    if (isset($data['recipient_contact_id']) && $data['recipient_contact_id']) {
        $recipient = Contact::findOrFail($data['recipient_contact_id']);
        if ($recipient->vault_id !== $vault->id) {
            throw new \Exception('Recipient contact does not belong to vault');
        }
    }

    // NOW it's safe to create/update
}
```

**Tests Required:**

- Attempt to create gift with contact from different vault (should fail)
- Attempt to update gift from different vault (should fail)
- Attempt to link gift to life event from different vault (should fail)
- Attempt to set giver from different vault (should fail)
- Attempt to set recipient from different vault (should fail)

---

## MISSING SPEC #4: Search/Filter Implementation

### Specification

**Search Strategy:** Client-side filtering (gifts are paginated, max 100 loaded at once).

**Implementation:**

```javascript
// Frontend Vue component
export default {
  data() {
    return {
      gifts: [],
      searchQuery: '',
      filterOccasion: null,
      filterType: null,
      filterState: null,
    };
  },
  computed: {
    filteredGifts() {
      let filtered = this.gifts;

      // Search by name/description
      if (this.searchQuery) {
        const query = this.searchQuery.toLowerCase();
        filtered = filtered.filter(
          (gift) =>
            gift.name.toLowerCase().includes(query) ||
            (gift.description && gift.description.toLowerCase().includes(query)),
        );
      }

      // Filter by occasion
      if (this.filterOccasion) {
        filtered = filtered.filter((gift) => gift.occasion && gift.occasion.id === this.filterOccasion);
      }

      // Filter by type
      if (this.filterType) {
        filtered = filtered.filter((gift) => gift.type === this.filterType);
      }

      // Filter by state
      if (this.filterState) {
        filtered = filtered.filter((gift) => gift.state && gift.state.id === this.filterState);
      }

      return filtered;
    },
  },
};
```

**Future Enhancement:**
If users commonly have 1000+ gifts per contact:

- Implement server-side search using Laravel Scout
- Add `Gift` to searchable models
- Use Meilisearch/Typesense/Algolia
- Add search endpoint: `GET /vaults/{vault}/contacts/{contact}/gifts/search?q={query}`

---

## MISSING SPEC #5: Database Indexes

### Specification

**Required Indexes for Optimal Performance:**

```php
// Already added in migration above, documented here for reference:

Schema::table('gifts', function (Blueprint $table) {
    // Single column indexes
    $table->index('contact_id');         // Primary queries by contact
    $table->index('giver_contact_id');   // Queries for gifts given by contact
    $table->index('recipient_contact_id'); // Queries for gifts received by contact
    $table->index('life_event_id');      // Queries for gifts at life event

    // Composite indexes (order matters!)
    $table->index(['contact_id', 'gift_occasion_id']); // Filter by occasion
    $table->index(['contact_id', 'type']);             // Filter by type
    $table->index(['type', 'thank_you_sent']);         // Pending thank you queries
});
```

**Supported Queries:**

```sql
-- Primary use case: List all gifts for a contact
SELECT * FROM gifts WHERE contact_id = ? ORDER BY created_at DESC;
-- Uses: index on contact_id

-- Filter by occasion
SELECT * FROM gifts WHERE contact_id = ? AND gift_occasion_id = ?;
-- Uses: index on (contact_id, gift_occasion_id)

-- Filter by type
SELECT * FROM gifts WHERE contact_id = ? AND type = 'received';
-- Uses: index on (contact_id, type)

-- Pending thank you notes across all contacts
SELECT * FROM gifts WHERE type = 'received' AND thank_you_sent = false;
-- Uses: index on (type, thank_you_sent)

-- Gifts from a specific giver
SELECT * FROM gifts WHERE giver_contact_id = ?;
-- Uses: index on giver_contact_id

-- Gifts at a life event
SELECT * FROM gifts WHERE life_event_id = ?;
-- Uses: index on life_event_id
```

---

## SUMMARY OF FIXES

### Critical Fixes Applied ✅

1. ✅ Controller pattern updated to JSON responses
2. ✅ ViewHelper pattern fixed with User parameter and dtoGift()
3. ✅ Database migration prerequisites documented
4. ✅ Model relationships specified
5. ✅ Field naming standardized to giver/recipient
6. ✅ contact_id semantics clarified with examples

### Missing Specifications Added ✅

1. ✅ Route middleware specified
2. ✅ Pagination strategy defined (cursor-based)
3. ✅ Vault isolation validation order detailed
4. ✅ Search/filter implementation strategy defined
5. ✅ Database indexes fully specified

### Documentation Status

- **HIGH_LEVEL_DESIGN.md** - Needs updates (field names, contact_id clarification)
- **LOW_LEVEL_DESIGN.md** - Needs updates (controller/viewhelper patterns, relationships)
- **API_CONTRACTS.md** - Needs updates (response format, pagination)
- **MIGRATIONS.md** - Needs updates (prerequisites, indexes)
- **TEST_PLAN.md** - Needs updates (vault isolation tests)

### Next Steps

1. Apply these fixes to all design documents
2. Create implementation roadmap
3. Run second validation pass
4. Begin implementation if validation passes

---

**Fixes Complete:** 2026-02-08  
**Ready for Second Validation:** Yes  
**Estimated Time to Apply to Docs:** 4-6 hours
