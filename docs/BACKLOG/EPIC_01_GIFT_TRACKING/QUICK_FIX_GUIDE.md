# Quick Fix Guide - Apply Before Implementation

**Date:** 2026-02-08  
**Based On:** deep_validation_report_02.md  
**Time Required:** 4-6 hours

---

## CRITICAL FIX (MUST DO - 2-3 hours)

### Fix #1: ViewHelper Pagination Parameters

**Files to Update:**

1. `LOW_LEVEL_DESIGN.md` line 944
2. `LOW_LEVEL_DESIGN.md` line 731-739 (Controller index method)

**Change 1 - ViewHelper Signature:**

```php
// CURRENT (line 944):
public static function data(Contact $contact, User $user): array

// CHANGE TO:
public static function data(Contact $contact, User $user, ?string $cursor = null, int $perPage = 15): array
```

**Change 2 - ViewHelper Implementation:**

Add after line 956 (after loading gifts):

```php
$gifts = $contact->gifts()
    ->with([
        'givenBy',
        'givenTo',
        'lifeEvent',
        'giftOccasion',
        'giftState',
        'currency',
    ])
    ->orderByDesc('created_at')
    ->cursorPaginate($perPage, ['*'], 'cursor', $cursor);  // ADD THIS LINE

return [
    'gifts' => $gifts->items()->map(fn (Gift $gift) => self::dtoGift($gift, $contact, $user)),
    'pagination' => [  // ADD THIS BLOCK
        'next_cursor' => $gifts->nextCursor()?->encode(),
        'previous_cursor' => $gifts->previousCursor()?->encode(),
        'has_more' => $gifts->hasMorePages(),
        'per_page' => $perPage,
    ],
    'occasions' => self::getOccasions($contact, $user),
    // ... rest
];
```

**Change 3 - Controller index() Method:**

```php
// CURRENT (line 737):
return response()->json([
    'data' => ModuleGiftViewHelper::data($contact, Auth::user()),
], 200);

// CHANGE TO:
return response()->json([
    'data' => ModuleGiftViewHelper::data(
        $contact,
        Auth::user(),
        $request->query('cursor'),
        (int) $request->query('per_page', 15)
    ),
], 200);
```

---

## MAJOR FIXES (SHOULD DO - 2-3 hours)

### Fix #2: API_CONTRACTS Response Examples

**File:** `API_CONTRACTS.md`

**Sections to Update:** 7.1, 7.2, 7.3, 7.4, 7.5

**Example - Section 7.1 (lines 536-548):**

```markdown
**Response:**

HTTP/1.1 201 Created
Content-Type: application/json

{
"data": {
"id": 1,
"name": "LEGO Star Wars Death Star",
"description": "Ultimate Collector's Series building kit",
"type": "received",
"amount": 49999,
"amount_formatted": "$499.99",
"giver": {
"id": "uuid-here",
"name": "Sarah Johnson",
"avatar": null
},
"recipient": {
"id": "uuid-here",
"name": "Emma Smith",
"avatar": null
},
"life_event": {
"id": 42,
"label": "Emma's 5th Birthday",
"happened_at": "February 7, 2026"
},
"occasion": {
"id": 1,
"label": "Birthday"
},
"received_at": "February 7, 2026",
"thank_you_sent": false,
"thank_you_sent_at": null,
"thank_you_note": null,
"created_at": "February 7, 2026",
"updated_at": "February 7, 2026",
"url": {
"update": "/vaults/.../contacts/.../gifts/1",
"destroy": "/vaults/.../contacts/.../gifts/1",
"thank_you": "/vaults/.../contacts/.../gifts/1/thank-you"
}
}
}
```

**Do this for ALL examples in sections 7.1-7.6.**

---

### Fix #3: HIGH_LEVEL_DESIGN Validation Rules

**File:** `HIGH_LEVEL_DESIGN.md`

**Line 404-405:**

```php
// CURRENT:
'given_by_contact_id' => 'nullable|integer|exists:contacts,id',
'given_to_contact_id' => 'nullable|integer|exists:contacts,id',

// CHANGE TO:
'giver_contact_id' => 'nullable|integer|exists:contacts,id',
'recipient_contact_id' => 'nullable|integer|exists:contacts,id',
```

---

## MINOR FIXES (OPTIONAL - 1-3 hours)

### Fix #4: Remove Unnecessary Refetching

**File:** `LOW_LEVEL_DESIGN.md`

**Lines 773-774, 816-817, 845-846:**

```php
// CURRENT:
$vault = Vault::findOrFail($vaultId);      // Unnecessary
$contact = Contact::findOrFail($contactId); // Unnecessary

// CHANGE TO:
// Use gift's contact relationship (already loaded)
```

---

### Fix #5: TEST_PLAN Old Field Name

**File:** `TEST_PLAN.md`

**Line 162:**

```php
// CURRENT:
// Given: Received gift without given_by_contact_id

// CHANGE TO:
// Given: Received gift without giver_contact_id
```

---

### Fix #6: LOW_LEVEL_DESIGN Pagination Return

**File:** `LOW_LEVEL_DESIGN.md`

**Line 958-970 (data method return):**

Add pagination metadata:

```php
return [
    'gifts' => $gifts->items()->map(fn (Gift $gift) => self::dtoGift($gift, $contact, $user)),
    'pagination' => [  // ADD THIS
        'next_cursor' => $gifts->nextCursor()?->encode(),
        'previous_cursor' => $gifts->previousCursor()?->encode(),
        'has_more' => $gifts->hasMorePages(),
        'per_page' => $perPage,
    ],
    'occasions' => self::getOccasions($contact, $user),
    // ... rest
];
```

---

### Fix #7: LOW_LEVEL_DESIGN Model Relationships

**File:** `LOW_LEVEL_DESIGN.md`

**Section 2.2 (lines 656-696):**

Copy full implementations from CRITICAL_DESIGN_FIXES.md:437-484.

---

### Fix #8: Migration Index Names

**File:** `CRITICAL_DESIGN_FIXES.md`

**Lines 382-390:**

Add explicit index names:

```php
$table->index('giver_contact_id', 'idx_gifts_giver');
$table->index('recipient_contact_id', 'idx_gifts_recipient');
$table->index('life_event_id', 'idx_gifts_event');
$table->index(['contact_id', 'type'], 'idx_gifts_contact_type');
$table->index(['contact_id', 'gift_occasion_id'], 'idx_gifts_contact_occasion');
$table->index(['type', 'thank_you_sent'], 'idx_gifts_thank_you_pending');
```

---

### Fix #9: Implementation Roadmap Component References

**File:** `IMPLEMENTATION_ROADMAP.md`

**Section 4.1 (after line 489):**

Add:

```markdown
**Reference Existing Monica Components:**

- GiftCard.vue → Similar to `ManageLoans/Partials/LoanCard.vue`
- GiftForm.vue → Similar to `ManageNotes/Partials/NoteForm.vue`
- GiftList.vue → Similar to `ManageLoans/Partials/LoanList.vue`
- ThankYouToggle.vue → Similar to `ManageLoans/Partials/ToggleSettled.vue`
```

---

## CHECKLIST

**Before Implementation Starts:**

- [ ] Critical #1: ViewHelper pagination (MUST DO)
- [ ] Major #2: API_CONTRACTS examples (SHOULD DO)
- [ ] Major #3: HIGH_LEVEL_DESIGN validation rules (SHOULD DO)
- [ ] Minor #4: Remove unnecessary refetching (OPTIONAL)
- [ ] Minor #5: TEST_PLAN field name (OPTIONAL)
- [ ] Minor #6: Pagination return (OPTIONAL)
- [ ] Minor #7: Model relationships (OPTIONAL)
- [ ] Minor #8: Index names (OPTIONAL)
- [ ] Minor #9: Component references (OPTIONAL)

**Total Estimated Time:** 4-6 hours (required) + 1-3 hours (optional) = 5-9 hours

---

**After these fixes, the design will be 100% ready for implementation.** ✅
