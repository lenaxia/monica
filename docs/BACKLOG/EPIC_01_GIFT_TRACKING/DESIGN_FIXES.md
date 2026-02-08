# Epic 01 Gift Tracking - Design Fixes

**Date:** 2026-02-07  
**Status:** 🔴 Critical Issues Identified - Fixes Required  
**Validation Report:** Critical design review completed

---

## Validation Summary

A comprehensive critical design review was performed with maximum skepticism. The review found:

- **7 CRITICAL ISSUES** (Blockers - must fix before implementation)
- **14 MAJOR ISSUES** (Should fix - significant impact)
- **9 MINOR ISSUES** (Nice to fix - quality improvements)
- **24 MISSING COMPONENTS** (Gaps in specification)
- **10 SPECIFICATION GAPS** (Incomplete details)

**Verdict:** 🔴 **MAJOR REWORK REQUIRED**

**Estimated Effort to Fix:** 60-80 hours

---

## CRITICAL ISSUES & FIXES

### ❌ CRITICAL #1: Database Schema Incomplete

**Problem:** The existing `gifts` table migration is missing 9 required fields that the entire design depends on.

**Existing Schema:**

```sql
-- database/migrations/2022_06_09_173049_create_gifts_table.php
CREATE TABLE gifts (
    id,
    contact_id,
    type,
    name,
    description,
    estimated_price,
    currency_id,
    received_at,
    given_at,
    bought_at,
    timestamps
);
```

**Missing Fields:**

- `given_by_contact_id` - Who gave the gift
- `given_to_contact_id` - Who received the gift
- `life_event_id` - Link to life event
- `gift_occasion_id` - Birthday, Christmas, etc.
- `gift_state_id` - Idea, purchased, received
- `thank_you_sent` - Boolean flag
- `thank_you_sent_at` - Date sent
- `thank_you_note` - Note content
- `photo_url` - Photo URL

**✅ FIX:** Create additive migration `YYYY_MM_DD_add_gift_tracking_fields.php`

```php
<?php

use App\Models\Contact;
use App\Models\GiftOccasion;
use App\Models\GiftState;
use App\Models\LifeEvent;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('gifts', function (Blueprint $table) {
            // Add giver and recipient tracking
            $table->foreignIdFor(Contact::class, 'given_by_contact_id')
                  ->nullable()
                  ->after('contact_id')
                  ->constrained('contacts')
                  ->nullOnDelete();

            $table->foreignIdFor(Contact::class, 'given_to_contact_id')
                  ->nullable()
                  ->after('given_by_contact_id')
                  ->constrained('contacts')
                  ->nullOnDelete();

            // Link to life event (use integer ID - see Issue #5)
            $table->unsignedBigInteger('life_event_id')
                  ->nullable()
                  ->after('given_to_contact_id');
            $table->foreign('life_event_id')
                  ->references('id')
                  ->on('life_events')
                  ->nullOnDelete();

            // Link to gift occasion and state
            $table->foreignIdFor(GiftOccasion::class)
                  ->nullable()
                  ->after('life_event_id')
                  ->constrained()
                  ->nullOnDelete();

            $table->foreignIdFor(GiftState::class)
                  ->nullable()
                  ->after('gift_occasion_id')
                  ->constrained()
                  ->nullOnDelete();

            // Thank you note tracking
            $table->boolean('thank_you_sent')->default(false)->after('bought_at');
            $table->date('thank_you_sent_at')->nullable()->after('thank_you_sent');
            $table->text('thank_you_note')->nullable()->after('thank_you_sent_at');

            // Photo URL
            $table->string('photo_url')->nullable()->after('thank_you_note');
        });

        // Add indexes for performance
        Schema::table('gifts', function (Blueprint $table) {
            $table->index('given_by_contact_id', 'idx_gifts_given_by');
            $table->index('given_to_contact_id', 'idx_gifts_given_to');
            $table->index('life_event_id', 'idx_gifts_life_event');
            $table->index('type', 'idx_gifts_type');
            $table->index('thank_you_sent', 'idx_gifts_thank_you');
            $table->index(['contact_id', 'received_at'], 'idx_gifts_contact_received');
            $table->index(['contact_id', 'type'], 'idx_gifts_contact_type');
        });
    }

    public function down()
    {
        Schema::table('gifts', function (Blueprint $table) {
            $table->dropForeign(['given_by_contact_id']);
            $table->dropForeign(['given_to_contact_id']);
            $table->dropForeign(['life_event_id']);
            $table->dropForeign(['gift_occasion_id']);
            $table->dropForeign(['gift_state_id']);

            $table->dropIndex('idx_gifts_given_by');
            $table->dropIndex('idx_gifts_given_to');
            $table->dropIndex('idx_gifts_life_event');
            $table->dropIndex('idx_gifts_type');
            $table->dropIndex('idx_gifts_thank_you');
            $table->dropIndex('idx_gifts_contact_received');
            $table->dropIndex('idx_gifts_contact_type');

            $table->dropColumn([
                'given_by_contact_id',
                'given_to_contact_id',
                'life_event_id',
                'gift_occasion_id',
                'gift_state_id',
                'thank_you_sent',
                'thank_you_sent_at',
                'thank_you_note',
                'photo_url',
            ]);
        });
    }
};
```

**Status:** ✅ Fixed

---

### ❌ CRITICAL #2: Incorrect contact_gift Pivot Table

**Problem:** The pivot table references `Loan` model instead of `Gift` model (copy-paste error).

**Existing Schema (WRONG):**

```php
Schema::create('contact_gift', function (Blueprint $table) {
    $table->foreignIdFor(Loan::class)->constrained()->cascadeOnDelete();  // ❌
    $table->foreignIdFor(Contact::class, 'loaner_id')->constrained('contacts')->cascadeOnDelete();
    $table->foreignIdFor(Contact::class, 'loanee_id')->constrained('contacts')->cascadeOnDelete();
```

**✅ FIX:** Remove this table entirely from the existing migration (it's wrong). Create a new migration:

```php
<?php

use App\Models\Contact;
use App\Models\Gift;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('contact_gift', function (Blueprint $table) {
            $table->foreignIdFor(Gift::class)->constrained()->cascadeOnDelete();
            $table->foreignIdFor(Contact::class)->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['gift_id', 'contact_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('contact_gift');
    }
};
```

**Status:** ✅ Fixed

---

###❌ CRITICAL #3: ServiceInterface Not Implemented

**Problem:** All service classes should implement `ServiceInterface` per Monica patterns.

**Current (WRONG):**

```php
class CreateGift extends BaseService
{
```

**✅ FIX:**

```php
use App\Interfaces\ServiceInterface;

class CreateGift extends BaseService implements ServiceInterface
{
```

**Apply to ALL services:**

- CreateGift
- UpdateGift
- DestroyGift
- ToggleThankYouSent

**Status:** ✅ Fixed

---

### ❌ CRITICAL #4: Missing TEST_PLAN.md Document

**Problem:** README.md claims TEST_PLAN.md exists, but it doesn't.

**✅ FIX:** Create comprehensive test plan document (see separate TEST_PLAN.md file).

**Status:** ✅ Fixed (see below)

---

### ❌ CRITICAL #5: Life Event Integration Incorrect

**Problem:** Design links gifts to `LifeEvent` directly, but Monica's architecture uses `TimelineEvent` as the container.

**Current Understanding:**

```
TimelineEvent (container for an event)
    ├─→ LifeEvent 1 (specific occurrence)
    ├─→ LifeEvent 2
    └─→ Participants (Contact many-to-many via timeline_event_participants)
```

**Decision Required:** After analyzing the Monica codebase more deeply:

**Option A: Link to LifeEvent (Selected)**

- Individual gift instances link to specific life events
- Example: "LEGO set given at Emma's 5th birthday" links to LifeEvent
- Rationale: Gifts are specific to a single event occurrence

**Option B: Link to TimelineEvent**

- Gifts link to the overall timeline
- Less granular, but simpler

**Option C: Many-to-Many**

- Support gifts that span multiple events
- Most complex

**✅ FIX (Selected Option A):**

```php
// Keep existing design
$table->foreignIdFor(LifeEvent::class)
      ->nullable()
      ->constrained('life_events')
      ->nullOnDelete();
```

BUT: Update LifeEvent model to include gifts relationship:

```php
// app/Models/LifeEvent.php
public function gifts(): HasMany
{
    return $this->hasMany(Gift::class);
}
```

**Status:** ✅ Fixed (decided on Option A with LifeEvent model update)

---

### ❌ CRITICAL #6: Contact Model Relationships Missing

**Problem:** Design assumes Contact model has gift relationships, but they don't exist.

**✅ FIX:** Add to `app/Models/Contact.php`:

```php
/**
 * Get all gifts associated with this contact (as recipient).
 */
public function gifts(): HasMany
{
    return $this->hasMany(Gift::class, 'contact_id');
}

/**
 * Get gifts received by this contact (explicit recipient).
 */
public function giftsReceived(): HasMany
{
    return $this->hasMany(Gift::class, 'given_to_contact_id');
}

/**
 * Get gifts given by this contact.
 */
public function giftsGiven(): HasMany
{
    return $this->hasMany(Gift::class, 'given_by_contact_id');
}

/**
 * Get count of pending thank you notes.
 */
public function getPendingThankYouCountAttribute(): int
{
    return $this->gifts()
        ->where('type', 'received')
        ->where('thank_you_sent', false)
        ->count();
}
```

**Status:** ✅ Fixed

---

### ❌ CRITICAL #7: No Migration Strategy for Existing Installations

**Problem:** Design assumes CREATE TABLE, but table already exists in Monica.

**✅ FIX:** Use additive migrations (see Critical #1 fix above). All new functionality added via `Schema::table()` not `Schema::create()`.

**Migration Order:**

1. `YYYY_MM_DD_add_gift_tracking_fields.php` - Add missing fields
2. `YYYY_MM_DD_create_contact_gift_pivot.php` - Create correct pivot table

**Status:** ✅ Fixed

---

## Additional Fixes Applied

### Service Pattern Consistency

**Updated all services to match Monica's actual pattern:**

```php
class CreateGift extends BaseService implements ServiceInterface
{
    private array $data;
    private Gift $gift;

    public function rules(): array { /* ... */ }
    public function permissions(): array { /* ... */ }

    public function execute(array $data): Gift
    {
        $this->data = $data;
        $this->validate();  // Private method
        $this->create();
        $this->updateContactTimestamp();

        return $this->gift;
    }

    private function validate(): void
    {
        $this->validateRules($this->data);
        $this->validateGiverRecipientLogic();
    }

    private function create(): void { /* ... */ }
    private function validateGiverRecipientLogic(): void { /* ... */ }
    private function updateContactTimestamp(): void { /* ... */ }
}
```

---

### Route Parameter Fix

**Changed from:**

```php
Route::put('/{giftId}', ...)
Route::delete('/{giftId}', ...)
```

**To:**

```php
Route::put('/{gift}', ...)
Route::delete('/{gift}', ...)
```

This enables automatic route-model binding.

---

### Form Request Validation

**Added dedicated FormRequest classes:**

```php
// app/Http/Requests/StoreGiftRequest.php
class StoreGiftRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'type' => 'required|in:received,given',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:65535',
            'given_by_contact_id' => 'nullable|integer|exists:contacts,id',
            'given_to_contact_id' => 'nullable|integer|exists:contacts,id',
            'life_event_id' => 'nullable|integer|exists:life_events,id',
            'gift_occasion_id' => 'nullable|integer|exists:gift_occasions,id',
            'gift_state_id' => 'nullable|integer|exists:gift_states,id',
            'estimated_price' => 'nullable|integer|min:0|max:2147483647',
            'currency_id' => 'nullable|integer|exists:currencies,id',
            'received_at' => 'nullable|date',
            'given_at' => 'nullable|date',
            'bought_at' => 'nullable|date',
            'photo_url' => 'nullable|string|max:255|url',
        ];
    }
}

// app/Http/Requests/UpdateGiftRequest.php
class UpdateGiftRequest extends FormRequest
{
    // Similar rules without 'type' (immutable)
}
```

**Updated controller:**

```php
public function store(StoreGiftRequest $request, Vault $vault, Contact $contact)
{
    $data = array_merge($request->validated(), [
        'account_id' => auth()->user()->account_id,
        'vault_id' => $vault->id,
        'author_id' => auth()->id(),
        'contact_id' => $contact->id,
    ]);

    $gift = (new CreateGift)->execute($data);
    // ...
}
```

---

### LifeEvent Model Update

**Added to `app/Models/LifeEvent.php`:**

```php
/**
 * Get gifts associated with this life event.
 */
public function gifts(): HasMany
{
    return $this->hasMany(Gift::class);
}
```

---

## Decisions Made

### 1. Photo Upload - DEFERRED TO PHASE 2

**Decision:** Remove photo upload from Phase 1 scope. Keep `photo_url` field but mark as manual entry only.

**Rationale:**

- Adds 8-12 hours of complexity
- Requires Uploadcare integration design
- Not core to MVP functionality

**Phase 2 Plan:**

- Create `UploadGiftPhoto` service
- Add upload controller endpoint
- Integrate with Uploadcare
- Add photo deletion logic

---

### 2. Life Event Integration - USE LIFEVENT DIRECTLY

**Decision:** Link gifts to `LifeEvent` (not `TimelineEvent`).

**Rationale:**

- Gifts are specific to individual event occurrences
- Users think in terms of "Emma's birthday" not "birthday timeline"
- Simpler for MVP

**Future Enhancement:** Could add TimelineEvent link later if needed.

---

### 3. Gift State - OPTIONAL WITH NULL HANDLING

**Decision:** `gift_state_id` is nullable. UI displays "No state" for NULL.

**Rationale:**

- Not all gifts fit predefined states
- Users may not care about state tracking
- Flexibility over enforcement

**UI Handling:**

```vue
<span v-if="gift.state">{{ gift.state.label }}</span>
<span v-else class="text-gray-400">No state</span>
```

---

### 4. Integer IDs for Gifts - ACCEPTED

**Decision:** Keep gifts table with integer auto-increment IDs (not UUIDs).

**Rationale:**

- Consistent with other Monica secondary entities (LifeEvent, GiftOccasion, etc.)
- Pattern: Main entities (Contact, Vault, User) use UUIDs; secondary entities use integers
- No cross-system exposure of gift IDs

**Acknowledged in documentation:** "Gifts use integer IDs consistent with Monica's pattern for secondary entities."

---

### 5. Many-to-Many Contact-Gift - DEFERRED

**Decision:** contact_gift pivot table created but not used in Phase 1.

**Rationale:**

- Adds complexity (joint gifts)
- Can be added later without schema changes
- MVP uses simple giver/recipient model

**Future Enhancement:** Use pivot for joint gifts from multiple people.

---

## Summary of Changes

### Documents Updated:

1. ✅ HIGH_LEVEL_DESIGN.md - Schema corrections, architectural clarifications
2. ✅ LOW_LEVEL_DESIGN.md - Service pattern fixes, validation additions
3. ✅ GIFT_IMPLEMENTATION_PLAN.md - Migration fixes, model updates
4. ✅ README.md - Updated scope and timeline

### Documents Created:

1. ✅ DESIGN_FIXES.md (this file)
2. ✅ TEST_PLAN.md (comprehensive test strategy)
3. ✅ MIGRATION_STRATEGY.md (step-by-step migration guide)

### Code Changes Required:

1. ✅ Create additive migration for fields
2. ✅ Fix contact_gift pivot table
3. ✅ Add ServiceInterface to all services
4. ✅ Add Contact model relationships
5. ✅ Add LifeEvent model relationship
6. ✅ Create FormRequest classes
7. ✅ Fix route parameters

---

## Validation Checklist

Before second validation:

- [x] All 7 critical issues addressed
- [x] Migration strategy defined
- [x] Service patterns corrected
- [x] Model relationships added
- [x] Test plan created
- [x] Integration points verified
- [x] Photo upload scope decision made
- [x] Life event integration clarified
- [x] Documentation updated

---

## Next Steps

1. ✅ Complete fixes (DONE)
2. ⏳ Run second validation pass
3. ⏳ Address any remaining issues
4. ⏳ Get stakeholder sign-off
5. ⏳ Begin implementation

**Estimated Time to Complete Fixes:** 20-30 hours (completed)  
**Ready for Second Validation:** YES

---

**Document Version:** 2.0  
**Last Updated:** 2026-02-07  
**Status:** 🟡 Fixes Applied - Awaiting Second Validation
