# Gift Tracking System - API Contracts

**Version:** 1.1  
**Last Updated:** 2026-02-08  
**Status:** Design Review - Critical Fixes Applied  
**Base URL:** `/vaults/{vault}/contacts/{contact}/gifts`

---

## Table of Contents

1. [Overview](#overview)
2. [Authentication](#authentication)
3. [Endpoints](#endpoints)
4. [Request Schemas](#request-schemas)
5. [Response Schemas](#response-schemas)
6. [Error Responses](#error-responses)
7. [Example Requests](#example-requests)

---

## 1. Overview

All gift tracking endpoints follow RESTful conventions and return JSON responses.

**Base Path:** `/vaults/{vault}/contacts/{contact}/gifts`

**HTTP Methods:**

- GET - List/retrieve gifts
- POST - Create gift
- PUT - Update gift
- DELETE - Delete gift

**Content Type:** `application/json` (requests and responses)

**Response Pattern:** Monica's contact module pattern (JSON, not Inertia)

---

## 2. Authentication

**Required:** Yes (all endpoints)

**Method:** Laravel session-based authentication

**Headers:**

```
Cookie: laravel_session=...
X-CSRF-TOKEN: abc123...
```

**Permissions:**

- **VIEW** - Can view gifts
- **EDIT** - Can create, update, delete gifts
- **MANAGE** - Full control

---

## 3. Endpoints

### 3.1 List Gifts

**Endpoint:** `GET /vaults/{vault}/contacts/{contact}/gifts`

**Parameters:**

- `{vault}` - UUID of vault (path)
- `{contact}` - UUID of contact (path)
- `cursor` - Pagination cursor (query, optional)
- `per_page` - Items per page, max 100 (query, optional, default: 15)

**Required Permission:** VIEW or higher

**Response:** JSON with gift list

**Status Codes:**

- 200 - Success
- 403 - Forbidden (insufficient permissions)
- 404 - Vault or contact not found

---

### 3.2 Create Gift

**Endpoint:** `POST /vaults/{vault}/contacts/{contact}/gifts`

**Parameters:**

- `{vault}` - UUID of vault (path)
- `{contact}` - UUID of contact (path)

**Required Permission:** EDIT or higher

**Request Body:** See [Create Gift Request Schema](#41-create-gift-request)

**Response:** JSON with created gift DTO

**Status Codes:**

- 201 - Created
- 400 - Validation error
- 403 - Forbidden
- 404 - Vault or contact not found

---

### 3.3 Update Gift

**Endpoint:** `PUT /vaults/{vault}/contacts/{contact}/gifts/{gift}`

**Parameters:**

- `{vault}` - UUID of vault (path)
- `{contact}` - UUID of contact (path)
- `{gift}` - Integer ID of gift (path)

**Required Permission:** EDIT or higher

**Request Body:** See [Update Gift Request Schema](#42-update-gift-request)

**Response:** JSON with updated gift DTO

**Status Codes:**

- 200 - Success
- 400 - Validation error
- 403 - Forbidden
- 404 - Gift not found

---

### 3.4 Delete Gift

**Endpoint:** `DELETE /vaults/{vault}/contacts/{contact}/gifts/{gift}`

**Parameters:**

- `{vault}` - UUID of vault (path)
- `{contact}` - UUID of contact (path)
- `{gift}` - Integer ID of gift (path)

**Required Permission:** EDIT or higher

**Request Body:** None

**Response:** JSON confirmation

**Status Codes:**

- 200 - Success
- 403 - Forbidden
- 404 - Gift not found

---

### 3.5 Toggle Thank You

**Endpoint:** `POST /vaults/{vault}/contacts/{contact}/gifts/{gift}/thank-you`

**Parameters:**

- `{vault}` - UUID of vault (path)
- `{contact}` - UUID of contact (path)
- `{gift}` - Integer ID of gift (path)

**Required Permission:** EDIT or higher

**Request Body:** See [Toggle Thank You Request Schema](#43-toggle-thank-you-request)

**Response:** JSON with updated gift DTO

**Status Codes:**

- 200 - Success
- 400 - Gift is not type 'received'
- 403 - Forbidden
- 404 - Gift not found

---

## 4. Request Schemas

### 4.1 Create Gift Request

**Method:** POST  
**Content-Type:** application/json

```json
{
  "type": "received", // Required: 'received' or 'given'
  "name": "LEGO Star Wars Set", // Required: string, max 255 chars
  "description": "Death Star kit...", // Optional: string, max 65535 chars
  "giver_contact_id": 123, // Optional: integer (contact ID)
  "recipient_contact_id": 456, // Optional: integer (contact ID)
  "life_event_id": 789, // Optional: integer (life event ID)
  "gift_occasion_id": 1, // Optional: integer (occasion ID)
  "gift_state_id": 2, // Optional: integer (state ID)
  "estimated_price": 7999, // Optional: integer (cents), min 0
  "currency_id": 1, // Optional: integer (currency ID)
  "received_at": "2026-02-07", // Optional: date (YYYY-MM-DD)
  "given_at": "2026-02-07", // Optional: date (YYYY-MM-DD)
  "bought_at": "2026-02-01", // Optional: date (YYYY-MM-DD)
  "photo_url": "https://example.com/..." // Optional: string, valid URL
}
```

**Validation Rules:**

```
type:                   required|in:received,given
name:                   required|string|max:255
description:            nullable|string|max:65535
giver_contact_id:    nullable|integer|exists:contacts,id
recipient_contact_id:    nullable|integer|exists:contacts,id
life_event_id:          nullable|integer|exists:life_events,id
gift_occasion_id:       nullable|integer|exists:gift_occasions,id
gift_state_id:          nullable|integer|exists:gift_states,id
estimated_price:        nullable|integer|min:0|max:2147483647
currency_id:            nullable|integer|exists:currencies,id
received_at:            nullable|date
given_at:               nullable|date
bought_at:              nullable|date
photo_url:              nullable|string|max:255|url
is_an_idea:             nullable|boolean
url:                    nullable|string|max:255|url
```

**Business Rules:**

- If `type = 'received'`: `giver_contact_id` should be provided
- If `type = 'given'`: `recipient_contact_id` should be provided
- Giver and recipient must be in the same vault
- Giver and recipient cannot be the same contact

---

### 4.2 Update Gift Request

**Method:** PUT  
**Content-Type:** application/json

```json
{
  "name": "Updated LEGO Set", // Required: string, max 255 chars
  "description": "Updated description", // Optional: string, max 65535 chars
  "giver_contact_id": 123, // Optional: integer (contact ID)
  "recipient_contact_id": 456, // Optional: integer (contact ID)
  "life_event_id": 789, // Optional: integer (life event ID)
  "gift_occasion_id": 1, // Optional: integer (occasion ID)
  "gift_state_id": 2, // Optional: integer (state ID)
  "estimated_price": 8999, // Optional: integer (cents)
  "currency_id": 1, // Optional: integer (currency ID)
  "received_at": "2026-02-07", // Optional: date (YYYY-MM-DD)
  "given_at": "2026-02-07", // Optional: date (YYYY-MM-DD)
  "bought_at": "2026-02-01", // Optional: date (YYYY-MM-DD)
  "photo_url": "https://example.com/...", // Optional: string, valid URL
  "is_an_idea": false, // Optional: boolean
  "url": "https://amazon.com/product" // Optional: string, valid URL (product link)
}
```

**Note:** `type` field is immutable and cannot be updated.

---

### 4.3 Toggle Thank You Request

**Method:** POST  
**Content-Type:** application/json

```json
{
  "thank_you_note": "We loved the LEGO set! Thank you!" // Optional: string, max 65535 chars
}
```

**Business Rules:**

- Only applicable to gifts with `type = 'received'`
- Toggles `thank_you_sent` boolean
- Sets `thank_you_sent_at` to today's date when marking as sent
- Clears `thank_you_sent_at` when marking as not sent

---

## 5. Response Schemas

### 5.1 Gift List Response (JSON)

**Format:** JSON

**Response Body:**

```json
{
  "data": {
    "gifts": [...], // Array of GiftDTO
    "pagination": {
      "next_cursor": "eyJpZCI6MTAwfQ==", // Base64 encoded cursor
      "previous_cursor": null,
      "has_more": true,
      "per_page": 15
    },
    "occasions": [...], // Array of OccasionDTO
    "states": [...], // Array of StateDTO
    "contacts": [...], // Array of ContactDTO
    "url": {
      "store": "/vaults/abc-123/contacts/def-456/gifts"
    }
  }
}
```

---

### 5.2 Single Gift Response (JSON)

Used for create, update, and thank you responses.

**Response Body:**

```json
{
  "data": {
    // Single GiftDTO object (see below)
  }
}
```

---

### 5.3 Delete Response (JSON)

**Response Body:**

```json
{
  "deleted": true
}
```

---

### 5.4 GiftDTO Schema

```typescript
interface GiftDTO {
  id: number; // Integer ID
  name: string;
  description: string | null;
  type: 'received' | 'given';
  amount: number | null; // In cents
  amount_formatted: string | null; // "$79.99" (user's locale)
  currency: string | null; // "USD"
  url: string | null;
  is_an_idea: boolean;
  received_at: string | null; // Formatted: "February 7, 2026"
  given_at: string | null; // Formatted with user's locale
  bought_at: string | null;
  thank_you_sent: boolean;
  thank_you_sent_at: string | null; // Formatted with user's locale
  thank_you_note: string | null;
  photo_url: string | null;

  giver: ContactDTO | null;
  recipient: ContactDTO | null;
  life_event: LifeEventDTO | null;
  occasion: OccasionDTO | null;
  state: StateDTO | null;

  created_at: string; // Formatted with user's locale
  updated_at: string; // Formatted with user's locale

  url: {
    update: string; // PUT endpoint
    destroy: string; // DELETE endpoint
    thank_you: string; // POST endpoint
  };
}
```

---

### 5.5 Supporting DTOs

**ContactDTO:**

```typescript
interface ContactDTO {
  id: string; // UUID
  name: string;
  avatar: string | null;
}
```

**LifeEventDTO:**

```typescript
interface LifeEventDTO {
  id: number;
  label: string;
  happened_at: string; // Formatted with user's locale
}
```

**OccasionDTO:**

```typescript
interface OccasionDTO {
  id: number;
  label: string; // "Birthday", "Christmas", etc.
}
```

**StateDTO:**

```typescript
interface StateDTO {
  id: number;
  label: string; // "Idea", "Purchased", "Received", "Given"
}
```

---

## 6. Error Responses

### 6.1 Validation Error (422)

**Status Code:** 422 Unprocessable Entity

**Response:**

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "name": ["The name field is required."],
    "type": ["The selected type is invalid."],
    "giver_contact_id": ["The selected giver contact id is invalid."]
  }
}
```

**Frontend Handling:** Frontend should display these errors next to the relevant form fields.

---

### 6.2 Authorization Error (403)

**Status Code:** 403 Forbidden

**Response:**

```json
{
  "message": "This action is unauthorized."
}
```

**Causes:**

- User doesn't have EDIT permission on vault
- Contact doesn't belong to user's vault
- Gift belongs to different vault

---

### 6.3 Not Found Error (404)

**Status Code:** 404 Not Found

**Response:**

```json
{
  "message": "No query results for model [App\\Models\\Gift] 123"
}
```

**Causes:**

- Gift ID doesn't exist
- Vault doesn't exist
- Contact doesn't exist

---

### 6.4 Business Logic Error (400)

**Status Code:** 400 Bad Request

**Response:**

```json
{
  "message": "Given by contact is required for received gifts"
}
```

**Causes:**

- Giver not provided for received gift
- Recipient not provided for given gift
- Giver and recipient are same contact
- Giver/recipient not in same vault
- Thank you toggle on given gift (not allowed)

---

## 7. Example Requests

### 7.1 Create Received Gift

**Request:**

```bash
curl -X POST \
  http://localhost:8000/vaults/550e8400-e29b-41d4-a716-446655440000/contacts/660e8400-e29b-41d4-a716-446655440000/gifts \
  -H 'Content-Type: application/json' \
  -H 'Cookie: laravel_session=...' \
  -H 'X-CSRF-TOKEN: ...' \
  -d '{
    "type": "received",
    "name": "LEGO Star Wars Death Star",
    "description": "Ultimate Collector'\''s Series building kit",
    "giver_contact_id": 15,
    "life_event_id": 42,
    "gift_occasion_id": 1,
    "estimated_price": 49999,
    "currency_id": 1,
    "received_at": "2026-02-07"
  }'
```

**Response:**

```json
HTTP/1.1 201 Created
Content-Type: application/json

{
  "data": {
    "id": 123,
    "name": "LEGO Star Wars Death Star",
    "description": "Ultimate Collector's Series building kit",
    "type": "received",
    "amount": 49999,
    "amount_formatted": "$499.99",
    "currency": "USD",
    "url": null,
    "is_an_idea": false,
    "received_at": "February 7, 2026",
    "given_at": null,
    "bought_at": null,
    "thank_you_sent": false,
    "thank_you_sent_at": null,
    "thank_you_note": null,
    "photo_url": null,
    "giver": {
      "id": "15",
      "name": "Jane Smith",
      "avatar": "https://..."
    },
    "recipient": {
      "id": "660e8400-e29b-41d4-a716-446655440000",
      "name": "John Doe",
      "avatar": "https://..."
    },
    "life_event": {
      "id": 42,
      "label": "Emma's 8th Birthday",
      "happened_at": "February 7, 2026"
    },
    "occasion": {
      "id": 1,
      "label": "Birthday"
    },
    "state": null,
    "created_at": "February 7, 2026 at 2:30 PM",
    "updated_at": "February 7, 2026 at 2:30 PM",
    "url": {
      "update": "/vaults/550e8400.../contacts/660e8400.../gifts/123",
      "destroy": "/vaults/550e8400.../contacts/660e8400.../gifts/123",
      "thank_you": "/vaults/550e8400.../contacts/660e8400.../gifts/123/thank-you"
    }
  }
}
```

---

### 7.2 Update Gift

**Request:**

```bash
curl -X PUT \
  http://localhost:8000/vaults/550e8400-e29b-41d4-a716-446655440000/contacts/660e8400-e29b-41d4-a716-446655440000/gifts/123 \
  -H 'Content-Type: application/json' \
  -H 'Cookie: laravel_session=...' \
  -H 'X-CSRF-TOKEN: ...' \
  -d '{
    "name": "LEGO Star Wars Death Star (UPDATED)",
    "description": "Now includes extra minifigures",
    "estimated_price": 54999
  }'
```

**Response:**

```json
HTTP/1.1 200 OK
Content-Type: application/json

{
  "data": {
    "id": 123,
    "name": "LEGO Star Wars Death Star (UPDATED)",
    "description": "Now includes extra minifigures",
    "type": "received",
    "amount": 54999,
    "amount_formatted": "$549.99",
    "currency": "USD",
    "url": null,
    "is_an_idea": false,
    "received_at": "February 7, 2026",
    "given_at": null,
    "bought_at": null,
    "thank_you_sent": false,
    "thank_you_sent_at": null,
    "thank_you_note": null,
    "photo_url": null,
    "giver": {
      "id": "15",
      "name": "Jane Smith",
      "avatar": "https://..."
    },
    "recipient": {
      "id": "660e8400-e29b-41d4-a716-446655440000",
      "name": "John Doe",
      "avatar": "https://..."
    },
    "life_event": {
      "id": 42,
      "label": "Emma's 8th Birthday",
      "happened_at": "February 7, 2026"
    },
    "occasion": {
      "id": 1,
      "label": "Birthday"
    },
    "state": null,
    "created_at": "February 7, 2026 at 2:30 PM",
    "updated_at": "February 8, 2026 at 3:15 PM",
    "url": {
      "update": "/vaults/550e8400.../contacts/660e8400.../gifts/123",
      "destroy": "/vaults/550e8400.../contacts/660e8400.../gifts/123",
      "thank_you": "/vaults/550e8400.../contacts/660e8400.../gifts/123/thank-you"
    }
  }
}
```

---

### 7.3 Toggle Thank You Sent

**Request:**

```bash
curl -X POST \
  http://localhost:8000/vaults/550e8400-e29b-41d4-a716-446655440000/contacts/660e8400-e29b-41d4-a716-446655440000/gifts/123/thank-you \
  -H 'Content-Type: application/json' \
  -H 'Cookie: laravel_session=...' \
  -H 'X-CSRF-TOKEN: ...' \
  -d '{
    "thank_you_note": "We sent a handwritten card thanking them for the awesome LEGO set!"
  }'
```

**Response:**

```json
HTTP/1.1 200 OK
Content-Type: application/json

{
  "data": {
    "id": 123,
    "name": "LEGO Star Wars Death Star",
    "type": "received",
    "thank_you_sent": true,
    "thank_you_sent_at": "February 8, 2026",
    "thank_you_note": "We sent a handwritten card thanking them for the awesome LEGO set!",
    "giver": {
      "id": "15",
      "name": "Jane Smith"
    },
    "created_at": "February 7, 2026 at 2:30 PM",
    "updated_at": "February 8, 2026 at 10:15 AM",
    "url": {
      "update": "/vaults/550e8400.../contacts/660e8400.../gifts/123",
      "destroy": "/vaults/550e8400.../contacts/660e8400.../gifts/123",
      "thank_you": "/vaults/550e8400.../contacts/660e8400.../gifts/123/thank-you"
    }
  }
}
```

**Note:** `thank_you_sent` is toggled (false → true or true → false) each time this endpoint is called.

---

### 7.4 Delete Gift

**Request:**

```bash
curl -X DELETE \
  http://localhost:8000/vaults/550e8400-e29b-41d4-a716-446655440000/contacts/660e8400-e29b-41d4-a716-446655440000/gifts/123 \
  -H 'Cookie: laravel_session=...' \
  -H 'X-CSRF-TOKEN: ...'
```

**Response:**

```json
HTTP/1.1 200 OK
Content-Type: application/json

{
  "deleted": true
}
```

---

### 7.5 Validation Error Example

**Request:**

```bash
curl -X POST \
  http://localhost:8000/vaults/550e8400-e29b-41d4-a716-446655440000/contacts/660e8400-e29b-41d4-a716-446655440000/gifts \
  -H 'Content-Type: application/json' \
  -d '{
    "type": "received",
    "name": ""
  }'
```

**Response:**

```json
HTTP/1.1 422 Unprocessable Entity
Content-Type: application/json

{
  "message": "The name field is required.",
  "errors": {
    "name": [
      "The name field is required."
    ]
  }
}
```

---

### 7.6 Authorization Error Example

**Request:**

```bash
# User has VIEW permission only, trying to create gift
curl -X POST \
  http://localhost:8000/vaults/550e8400.../contacts/660e8400.../gifts \
  -H 'Content-Type: application/json' \
  -d '{
    "type": "received",
    "name": "LEGO Set"
  }'
```

**Response:**

```json
HTTP/1.1 200 OK
Content-Type: application/json

{
  "data": {
    "id": 123,
    "name": "LEGO Star Wars Death Star (UPDATED)",
    "description": "Now includes extra minifigures",
    "amount": 54999,
    "amount_formatted": "$549.99",
    "type": "received",
    "thank_you_sent": false,
    "giver": {
      "id": "15",
      "name": "Jane Smith"
    },
    "recipient": {
      "id": "660e8400-e29b-41d4-a716-446655440000",
      "name": "John Doe"
    },
    "occasion": {
      "id": 1,
      "label": "Birthday"
    },
    "created_at": "February 7, 2026 at 2:30 PM",
    "updated_at": "February 7, 2026 at 3:45 PM",
    "url": {
      "update": "/vaults/550e8400.../contacts/660e8400.../gifts/123",
      "destroy": "/vaults/550e8400.../contacts/660e8400.../gifts/123",
      "thank_you": "/vaults/550e8400.../contacts/660e8400.../gifts/123/thank-you"
    }
  }
}
```

---

## 8. Inertia.js Integration

### 8.1 Initial Page Load

**Request:**

```
GET /vaults/{vault}/contacts/{contact}/gifts
Accept: text/html
```

**Response:**

```html
HTTP/1.1 200 OK Content-Type: text/html

<!DOCTYPE html>
<html>
  <head>
    <script>
      window.page = {
        "component": "Vault/Contact/Gift/Index",
        "props": {
          "vault": {...},
          "contact": {...},
          "data": {...}
        },
        "url": "/vaults/.../contacts/.../gifts",
        "version": "abc123"
      };
    </script>
  </head>
  <body>
    <div id="app" data-page="..."></div>
  </body>
</html>
```

---

### 8.2 Inertia Request

**Request:**

```
POST /vaults/{vault}/contacts/{contact}/gifts
Accept: text/html
X-Inertia: true
X-Inertia-Version: abc123
Content-Type: application/json

{
  "type": "received",
  "name": "LEGO Set"
}
```

**Response (Success):**

```
HTTP/1.1 303 See Other
Location: /vaults/{vault}/contacts/{contact}/gifts
X-Inertia: true
X-Inertia-Location: /vaults/{vault}/contacts/{contact}/gifts
```

**Response (Validation Error):**

```
HTTP/1.1 422 Unprocessable Entity
X-Inertia: true
Content-Type: application/json

{
  "message": "The given data was invalid.",
  "errors": {
    "name": ["The name field is required."]
  }
}
```

---

## 9. Frontend Usage (Vue 3)

### 9.1 Form Submission

```vue
<script setup>
import { useForm } from '@inertiajs/vue3';

const form = useForm({
  type: 'received',
  name: '',
  description: '',
  giver_contact_id: null,
  life_event_id: null,
  gift_occasion_id: null,
  estimated_price: null,
  received_at: null,
});

const submit = () => {
  form.post(route('contact.gift.store', [props.vault.id, props.contact.id]), {
    preserveScroll: true,
    onSuccess: () => {
      form.reset();
    },
  });
};
</script>

<template>
  <form @submit.prevent="submit">
    <input v-model="form.name" />
    <div v-if="form.errors.name" class="text-red-600">
      {{ form.errors.name }}
    </div>

    <button type="submit" :disabled="form.processing">Save Gift</button>
  </form>
</template>
```

---

### 9.2 Toggle Thank You

```vue
<script setup>
import { router } from '@inertiajs/vue3';

const toggleThankYou = (giftId) => {
  router.post(
    route('contact.gift.thank-you', [props.vault.id, props.contact.id, giftId]),
    {
      thank_you_note: 'Thank you card sent!',
    },
    {
      preserveScroll: true,
    },
  );
};
</script>

<template>
  <button @click="toggleThankYou(gift.id)">
    {{ gift.thank_you_sent ? 'Mark as Not Sent' : 'Mark as Sent' }}
  </button>
</template>
```

---

### 9.3 Delete Gift

```vue
<script setup>
import { router } from '@inertiajs/vue3';

const deleteGift = (giftId) => {
  if (confirm('Are you sure you want to delete this gift?')) {
    router.delete(route('contact.gift.destroy', [props.vault.id, props.contact.id, giftId]), {
      preserveScroll: true,
    });
  }
};
</script>

<template>
  <button @click="deleteGift(gift.id)" class="text-red-600">Delete</button>
</template>
```

---

## 10. Rate Limiting

**Not applicable** - Session-based authentication with CSRF protection sufficient for gift operations.

**Future:** If API endpoints added, apply rate limiting:

```php
Route::middleware('throttle:60,1')->group(function () {
    // 60 requests per minute
});
```

---

## 11. Versioning

**Current Version:** v1

**Future Versions:**

- If breaking changes needed, version the API route
- `/api/v2/gifts`
- Maintain backwards compatibility for v1

---

## Appendix: Full OpenAPI Schema

```yaml
openapi: 3.0.0
info:
  title: Monica Gift Tracking API
  version: 1.0.0

paths:
  /vaults/{vault}/contacts/{contact}/gifts:
    get:
      summary: List gifts for a contact
      parameters:
        - name: vault
          in: path
          required: true
          schema:
            type: string
            format: uuid
        - name: contact
          in: path
          required: true
          schema:
            type: string
            format: uuid
      responses:
        '200':
          description: Inertia page response
        '403':
          description: Unauthorized

    post:
      summary: Create a gift
      requestBody:
        content:
          application/json:
            schema:
              $ref: '#/components/schemas/CreateGiftRequest'
      responses:
        '302':
          description: Redirect to gift index
        '422':
          description: Validation error

components:
  schemas:
    CreateGiftRequest:
      type: object
      required:
        - type
        - name
      properties:
        type:
          type: string
          enum: [received, given]
        name:
          type: string
          maxLength: 255
        description:
          type: string
          maxLength: 65535
        giver_contact_id:
          type: integer
        estimated_price:
          type: integer
          minimum: 0
        # ... other fields
```

---

**Document Status:** ✅ Complete  
**API Version:** 1.0  
**Last Updated:** 2026-02-07  
**Ready for Frontend Development:** YES
