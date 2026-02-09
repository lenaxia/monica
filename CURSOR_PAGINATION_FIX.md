# Cursor Pagination Fix - Test Failure Analysis and Solution

## Problem Summary

The test `it_returns_json_for_ajax_pagination_requests` in `ContactGiftIndexTest.php` was failing with an empty gifts array on the second paginated request, even though 20 gifts were created and only 15 should be returned on the first page.

## Root Cause Analysis

### The Bug

The issue was in how the cursor parameter was being handled between the Controller and ViewHelper:

**Before (Broken):**

```php
// Controller: ContactGiftController.php:34
$cursor = $request->query('cursor');  // Extract cursor as string
$data = ModuleGiftViewHelper::data($contact, $user, $cursor, $perPage, $occasionFilter);

// ViewHelper: ModuleGiftViewHelper.php:46
$gifts = $query->orderByDesc('created_at')
    ->cursorPaginate($perPage, ['*'], 'cursor', $cursor);  // Pass cursor string
```

**Why it failed:**
While Laravel's `cursorPaginate()` CAN handle string cursors via `Cursor::fromEncoded()`, there's a conflict when:

1. The cursor is manually extracted from the request
2. Then passed to `cursorPaginate()`
3. While Laravel ALSO tries to resolve the cursor from the request automatically

This creates a double-handling situation where Laravel's internal cursor resolution mechanism (`CursorPaginator::resolveCurrentCursor()`) conflicts with the manually passed cursor string.

### The Test Scenario

1. Test creates 20 gifts
2. First request (no cursor): Expected to return 15 gifts ✓
3. Second request with cursor: Expected to return 5 gifts ✗ (got empty array)

## Solution Implemented

### The Fix

Remove manual cursor handling and let Laravel handle it automatically from the request:

**After (Fixed):**

```php
// Controller: ContactGiftController.php:34-37
// Removed: $cursor = $request->query('cursor');
$perPage = (int) $request->query('per_page', 15);
$occasionFilter = $request->has('occasion') ? (int) $request->query('occasion') : null;
$data = ModuleGiftViewHelper::data($contact, $user, $perPage, $occasionFilter);

// ViewHelper: ModuleGiftViewHelper.php:27, 45
public static function data(Contact $contact, User $user, int $perPage = 15, ?int $occasionFilter = null): array
{
    // ...
    $gifts = $query->orderByDesc('created_at')
        ->cursorPaginate($perPage);  // Laravel handles cursor automatically
}
```

### Why This Works

- Laravel's `cursorPaginate()` automatically calls `CursorPaginator::resolveCurrentCursor()` when no cursor parameter is provided
- This method reads the cursor directly from the request query parameters
- The cursor is properly decoded and applied to the query
- No conflicts between manual and automatic cursor handling

## Files Modified

### 1. `app/Domains/Contact/ManageGifts/Web/Controllers/ContactGiftController.php`

- **Line 34**: Removed `$cursor = $request->query('cursor');`
- **Line 37**: Changed method call from `data($contact, $user, $cursor, $perPage, $occasionFilter)` to `data($contact, $user, $perPage, $occasionFilter)`

### 2. `app/Domains/Contact/ManageGifts/Web/ViewHelpers/ModuleGiftViewHelper.php`

- **Line 27**: Updated method signature from:
  ```php
  public static function data(Contact $contact, User $user, ?string $cursor = null, int $perPage = 15, ?int $occasionFilter = null): array
  ```
  to:
  ```php
  public static function data(Contact $contact, User $user, int $perPage = 15, ?int $occasionFilter = null): array
  ```
- **Line 45**: Changed from `->cursorPaginate($perPage, ['*'], 'cursor', $cursor)` to `->cursorPaginate($perPage)`

### 3. `tests/Unit/Domains/Contact/ManageGifts/Web/ViewHelpers/ModuleGiftViewHelperTest.php`

- **Line 73**: Fixed test call from `data($contact, $user, null, 10)` to `data($contact, $user, 10)`

## Expected Test Result

The test `it_returns_json_for_ajax_pagination_requests` should now pass:

- ✓ First request returns 15 gifts with a valid `next_cursor`
- ✓ Second request with cursor returns remaining 5 gifts
- ✓ Assertion `$this->assertNotEmpty($gifts)` passes
- ✓ AJAX detection works correctly (returns JSON not Inertia response)

## Key Takeaway

**Best Practice for Laravel Cursor Pagination:**

- Let Laravel's `cursorPaginate()` handle cursor extraction automatically from the request
- Do NOT manually extract and pass the cursor as a parameter
- Laravel's internal cursor resolution is designed to work seamlessly with query parameters

When you call `cursorPaginate($perPage)` without additional parameters, Laravel:

1. Automatically reads the `cursor` query parameter from the request
2. Decodes it using `Cursor::fromEncoded()`
3. Applies the cursor conditions to the query
4. Returns the correct paginated results

This approach is simpler, more maintainable, and avoids edge cases with cursor handling.
