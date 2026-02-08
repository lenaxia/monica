# Gift Tracking System - High-Level Design (HLD)

**Version:** 1.1  
**Last Updated:** 2026-02-08  
**Status:** Design Review - Critical Fixes Applied  
**Authors:** AI Assistant  
**Reviewers:** Deep Validation Agent  
**Changes:** Applied critical design pattern fixes from validation report

---

## Table of Contents

1. [System Overview](#system-overview)
2. [Architecture](#architecture)
3. [Domain Model](#domain-model)
4. [Data Model](#data-model)
5. [Component Design](#component-design)
6. [Integration Points](#integration-points)
7. [Security & Permissions](#security--permissions)
8. [Performance Considerations](#performance-considerations)
9. [Scalability](#scalability)
10. [Deployment](#deployment)

---

## 1. System Overview

### 1.1 Purpose

The Gift Tracking System enables Monica users to:

- Document gifts given and received
- Track thank you notes
- Associate gifts with life events
- Maintain gift history across relationships

### 1.2 Goals

1. **Ease of Use** - Simple, intuitive gift entry and management
2. **Integration** - Seamlessly integrate with existing Life Events and Contacts
3. **Flexibility** - Support various gift-giving scenarios (birthdays, holidays, spontaneous)
4. **Completeness** - Track all relevant gift metadata (giver, recipient, occasion, value, photos)
5. **Privacy** - Respect Monica's privacy-first principles and vault permissions

### 1.3 Non-Goals

- Gift registries or wishlists (future epic)
- AI-powered gift recommendations
- E-commerce integration or shopping features
- Budget tracking or financial planning
- Automated reminders (future epic)

### 1.4 Constraints

- Must follow Monica's Domain-Driven Design architecture
- Must use existing authentication and permission systems
- Must work within vault-based multi-tenancy model
- Must support SQLite, MySQL, and PostgreSQL
- Frontend must use Vue 3 + Inertia.js

---

## 2. Architecture

### 2.1 System Architecture

```
┌─────────────────────────────────────────────────────────────────┐
│                         Monica Application                       │
│                                                                   │
│  ┌────────────────────────────────────────────────────────────┐ │
│  │                    Presentation Layer                       │ │
│  │  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐    │ │
│  │  │   Gift List  │  │  Gift Form   │  │ Thank You UI │    │ │
│  │  │  Component   │  │  Component   │  │  Component   │    │ │
│  │  └──────────────┘  └──────────────┘  └──────────────┘    │ │
│  │         │                  │                  │             │ │
│  │         └──────────────────┴──────────────────┘             │ │
│  │                            │                                 │ │
│  │                    Inertia.js (SSR)                         │ │
│  └────────────────────────────┬────────────────────────────────┘ │
│                               │                                   │
│  ┌────────────────────────────┴────────────────────────────────┐ │
│  │                    Application Layer                         │ │
│  │  ┌──────────────────────────────────────────────────────┐  │ │
│  │  │         ContactGiftController (HTTP)                  │  │ │
│  │  │  ┌──────────┐  ┌──────────┐  ┌──────────────────┐   │  │ │
│  │  │  │  index() │  │  store() │  │  thankYou()      │   │  │ │
│  │  │  └──────────┘  └──────────┘  └──────────────────┘   │  │ │
│  │  └──────────────────────────────────────────────────────┘  │ │
│  │                            │                                 │ │
│  │  ┌────────────────────────┴─────────────────────────────┐  │ │
│  │  │              GiftIndexViewHelper                      │  │ │
│  │  │  (Data transformation for Inertia responses)          │  │ │
│  │  └───────────────────────────────────────────────────────┘  │ │
│  └────────────────────────────┬────────────────────────────────┘ │
│                               │                                   │
│  ┌────────────────────────────┴────────────────────────────────┐ │
│  │                    Domain Layer (ManageGifts)               │ │
│  │  ┌──────────────┐  ┌──────────────┐  ┌─────────────────┐  │ │
│  │  │ CreateGift   │  │ UpdateGift   │  │ ToggleThankYou  │  │ │
│  │  │   Service    │  │   Service    │  │    Service      │  │ │
│  │  └──────────────┘  └──────────────┘  └─────────────────┘  │ │
│  │          │                 │                  │             │ │
│  │          └─────────────────┴──────────────────┘             │ │
│  │                            │                                 │ │
│  │                   BaseService (Validation                   │ │
│  │                   & Permission Checking)                    │ │
│  └────────────────────────────┬────────────────────────────────┘ │
│                               │                                   │
│  ┌────────────────────────────┴────────────────────────────────┐ │
│  │                    Data Access Layer                         │ │
│  │  ┌────────┐  ┌────────┐  ┌──────────┐  ┌──────────────┐   │ │
│  │  │  Gift  │  │Contact │  │LifeEvent │  │ GiftOccasion │   │ │
│  │  │  Model │  │  Model │  │  Model   │  │    Model     │   │ │
│  │  └────────┘  └────────┘  └──────────┘  └──────────────┘   │ │
│  │      │           │            │               │             │ │
│  │      └───────────┴────────────┴───────────────┘             │ │
│  │                            │                                 │ │
│  │                    Eloquent ORM                              │ │
│  └────────────────────────────┬────────────────────────────────┘ │
│                               │                                   │
└───────────────────────────────┼───────────────────────────────────┘
                                │
                                ▼
                    ┌────────────────────────┐
                    │    Database Layer      │
                    │  (SQLite/MySQL/PG)     │
                    │                        │
                    │  ┌──────────────────┐ │
                    │  │  gifts           │ │
                    │  │  gift_occasions  │ │
                    │  │  gift_states     │ │
                    │  └──────────────────┘ │
                    └────────────────────────┘
```

### 2.2 Domain Architecture

Following Monica's DDD structure, gifts are part of the **Contact Domain**:

```
app/Domains/Contact/ManageGifts/
├── Services/              # Business logic
│   ├── CreateGift.php
│   ├── UpdateGift.php
│   ├── DestroyGift.php
│   └── ToggleThankYouSent.php
├── Web/
│   ├── Controllers/
│   │   └── ContactGiftController.php
│   └── ViewHelpers/
│       ├── GiftIndexViewHelper.php
│       └── GiftShowViewHelper.php
└── Jobs/                  # Background jobs (future)
    └── SendThankYouReminder.php
```

### 2.3 Technology Stack

**Backend:**

- PHP 8.3+ (strict types, modern features)
- Laravel 12 (framework)
- Eloquent ORM (data access)
- Inertia.js 2.0 (server-side routing)

**Frontend:**

- Vue 3.5 (Composition API)
- Ant Design Vue 4.2 (UI components)
- Tailwind CSS 4.1 (styling)
- Vite 7 (build tool)

**Database:**

- SQLite/MySQL/PostgreSQL (multi-database support)
- Existing gift tables (gifts, gift_occasions, gift_states)

---

## 3. Domain Model

### 3.1 Core Entities

```
┌─────────────────────────────────────────────────────────────┐
│                        Account                               │
│  (Top-level organization)                                    │
└────────────────────────┬────────────────────────────────────┘
                         │ 1:N
                         ▼
┌─────────────────────────────────────────────────────────────┐
│                         Vault                                │
│  (Data container with permissions)                           │
└────────────────────────┬────────────────────────────────────┘
                         │ 1:N
                         ▼
┌─────────────────────────────────────────────────────────────┐
│                        Contact                               │
│  (Person in the vault)                                       │
└──────────┬──────────────────────────────┬───────────────────┘
           │ 1:N                          │ N:N
           │                              │
           ▼                              ▼
┌──────────────────────┐      ┌──────────────────────┐
│       Gift           │      │    LifeEvent         │
│  - name              │      │  - summary           │
│  - description       │      │  - happened_at       │
│  - type              │      │  - participants[]    │
│  - estimated_price   │      └──────────────────────┘
│  - received_at       │               │ 1:N
│  - given_at          │               │
│  - thank_you_sent    │               ▼
│  - thank_you_sent_at │      ┌──────────────────────┐
│  - photo_url         │      │  LifeEventParticipant│
└──────────────────────┘      │  (Contact <-> Event) │
           │                  └──────────────────────┘
           │ N:1
           ▼
┌──────────────────────────────┐
│   GiftOccasion (Optional)    │
│  - birthday                  │
│  - christmas                 │
│  - anniversary               │
└──────────────────────────────┘
           │
           │ N:1
           ▼
┌──────────────────────────────┐
│   GiftState (Optional)       │
│  - idea                      │
│  - purchased                 │
│  - received                  │
│  - given                     │
└──────────────────────────────┘
```

### 3.2 Relationships

**Gift Relationships:**

- `gift.contact` - **BelongsTo** Contact (OWNER of gift record - whose page this appears on)
- `gift.givenBy` - **BelongsTo** Contact (person who gave the gift, via `giver_contact_id`)
- `gift.givenTo` - **BelongsTo** Contact (person who received it, via `recipient_contact_id`)
- `gift.lifeEvent` - **BelongsTo** LifeEvent (optional - which event this gift was for)
- `gift.giftOccasion` - **BelongsTo** GiftOccasion (optional - birthday, christmas, etc.)
- `gift.giftState` - **BelongsTo** GiftState (optional - received, given, idea)
- `gift.currency` - **BelongsTo** Currency (optional - for price tracking)

**Contact Relationships:**

- `contact.gifts` - **HasMany** Gift (all gifts on this contact's list)
- `contact.giftsReceived` - **HasMany** Gift (as `recipient_contact_id`)
- `contact.giftsGiven` - **HasMany** Gift (as `giver_contact_id`)
- `contact.pendingThankYouCount` - **Accessor** (count of received gifts without thank you sent)
- `contact.lifeEvents` - **BelongsToMany** LifeEvent (via participants)

**LifeEvent Relationships:**

- `lifeEvent.gifts` - **HasMany** Gift (all gifts associated with this event)
- `lifeEvent.participants` - **BelongsToMany** Contact (who attended/participated)

### 3.3 Business Rules

1. **Gift Ownership & contact_id Semantics**
   - Every gift MUST belong to exactly one contact via `contact_id`
   - **IMPORTANT:** `contact_id` is the "owner" of the gift record (whose page it appears on)
   - `contact_id` is NOT necessarily the recipient!
   - For received gifts: `contact_id` = me (it appears on my page), `recipient_contact_id` = me
   - For given gifts: `contact_id` = me (appears on my page), `recipient_contact_id` = someone else
   - Gifts are scoped to vaults via their owning contact
   - Gift permissions follow contact permissions

2. **Gift Types**
   - `received` - Gift received by the contact
   - `given` - Gift given by the contact to someone else
   - Cannot be both (single type per gift)

3. **Giver/Recipient Logic**
   - For `received` gifts: `giver_contact_id` is required, `recipient_contact_id` = `contact_id`
   - For `given` gifts: `giver_contact_id` = `contact_id`, `recipient_contact_id` is required
   - Giver and recipient must be different contacts
   - Giver and recipient must be in the same vault

4. **Thank You Notes**
   - Only applicable to `received` gifts
   - `thank_you_sent` boolean flag
   - `thank_you_sent_at` datetime (auto-set when marked as sent)
   - `thank_you_note` optional text field

5. **Life Event Association**
   - Gifts can optionally link to a life event
   - Life event must be in the same vault
   - Multiple gifts can link to the same event
   - Life event participants are suggested as potential givers

6. **Value Tracking**
   - `estimated_price` stored in cents (integer)
   - `currency_id` optional for multi-currency support
   - Price is informational only (not used for calculations)

7. **Photo Attachments**
   - Single photo URL per gift
   - Stored via Uploadcare or local storage
   - Photo is optional

---

## 4. Data Model

### 4.1 Database Schema

#### gifts Table

```sql
CREATE TABLE gifts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    contact_id INTEGER NOT NULL,              -- OWNER of gift record (whose page this appears on)
    giver_contact_id INTEGER NULL,            -- Who gave this gift
    recipient_contact_id INTEGER NULL,        -- Who received this gift
    life_event_id INTEGER NULL,               -- Associated event
    gift_occasion_id INTEGER NULL,            -- Birthday, Christmas, etc.
    gift_state_id INTEGER NULL,               -- Idea, Purchased, Received, Given
    type VARCHAR(255) NOT NULL,               -- 'received' or 'given'
    name VARCHAR(255) NOT NULL,               -- Gift name/description
    description TEXT NULL,                    -- Detailed description
    estimated_price INTEGER NULL,             -- Price in cents
    currency_id INTEGER NULL,                 -- Currency (optional)
    received_at DATETIME NULL,                -- When received
    given_at DATETIME NULL,                   -- When given (for type='given')
    bought_at DATETIME NULL,                  -- When purchased
    thank_you_sent BOOLEAN DEFAULT 0,         -- Thank you note sent flag
    thank_you_sent_at DATETIME NULL,          -- When thank you was sent (datetime not date!)
    thank_you_note TEXT NULL,                 -- Optional note content
    photo_url VARCHAR(255) NULL,              -- Photo URL
    is_an_idea BOOLEAN DEFAULT 0,             -- Is this just a gift idea?
    url VARCHAR(255) NULL,                    -- Product/link URL
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE CASCADE,
    FOREIGN KEY (giver_contact_id) REFERENCES contacts(id) ON DELETE SET NULL,
    FOREIGN KEY (recipient_contact_id) REFERENCES contacts(id) ON DELETE SET NULL,
    FOREIGN KEY (life_event_id) REFERENCES life_events(id) ON DELETE SET NULL,
    FOREIGN KEY (gift_occasion_id) REFERENCES gift_occasions(id) ON DELETE SET NULL,
    FOREIGN KEY (gift_state_id) REFERENCES gift_states(id) ON DELETE SET NULL,
    FOREIGN KEY (currency_id) REFERENCES currencies(id) ON DELETE SET NULL
);

-- Indexes for optimal query performance
CREATE INDEX idx_gifts_contact_id ON gifts(contact_id);
CREATE INDEX idx_gifts_giver_contact_id ON gifts(giver_contact_id);
CREATE INDEX idx_gifts_recipient_contact_id ON gifts(recipient_contact_id);
CREATE INDEX idx_gifts_life_event_id ON gifts(life_event_id);
CREATE INDEX idx_gifts_contact_occasion ON gifts(contact_id, gift_occasion_id);
CREATE INDEX idx_gifts_contact_type ON gifts(contact_id, type);
CREATE INDEX idx_gifts_thank_you_pending ON gifts(type, thank_you_sent);
```

#### gift_occasions Table (Already Exists)

```sql
CREATE TABLE gift_occasions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    account_id UUID NOT NULL,
    label VARCHAR(255) NULL,
    label_translation_key VARCHAR(255) NULL,
    position INTEGER NULL,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,

    FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE CASCADE
);
```

#### gift_states Table (Already Exists)

```sql
CREATE TABLE gift_states (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    account_id UUID NOT NULL,
    label VARCHAR(255) NULL,
    label_translation_key VARCHAR(255) NULL,
    position INTEGER NULL,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,

    FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE CASCADE
);
```

### 4.2 Data Validation Rules

**CreateGift Service Validation:**

```php
[
    'account_id' => 'required|uuid|exists:accounts,id',
    'vault_id' => 'required|uuid|exists:vaults,id',
    'author_id' => 'required|uuid|exists:users,id',
    'contact_id' => 'required|integer|exists:contacts,id',
    'giver_contact_id' => 'nullable|integer|exists:contacts,id',
    'recipient_contact_id' => 'nullable|integer|exists:contacts,id',
    'life_event_id' => 'nullable|integer|exists:life_events,id',
    'gift_occasion_id' => 'nullable|integer|exists:gift_occasions,id',
    'gift_state_id' => 'nullable|integer|exists:gift_states,id',
    'type' => 'required|in:received,given',
    'name' => 'required|string|max:255',
    'description' => 'nullable|string|max:65535',
    'estimated_price' => 'nullable|integer|min:0',
    'currency_id' => 'nullable|integer|exists:currencies,id',
    'received_at' => 'nullable|date',
    'given_at' => 'nullable|date',
    'bought_at' => 'nullable|date',
    'photo_url' => 'nullable|string|max:255|url',
]
```

### 4.3 Data Integrity Constraints

1. **Referential Integrity**
   - All foreign keys use CASCADE DELETE or SET NULL as appropriate
   - Contact deletion cascades to gifts
   - Life event deletion sets life_event_id to NULL

2. **Type Consistency**
   - If `type = 'received'`, `giver_contact_id` should be set
   - If `type = 'given'`, `recipient_contact_id` should be set
   - Enforced at application layer (not database constraint)

3. **Vault Isolation**
   - All related contacts must be in same vault
   - Enforced via service layer permission checks

4. **Date Logic**
   - `received_at` relevant for type='received'
   - `given_at` relevant for type='given'
   - `bought_at` relevant when planning gift giving
   - `thank_you_sent_at` auto-populated when thank_you_sent becomes true

---

## 5. Component Design

### 5.1 Service Layer

All business logic resides in service classes following the BaseService pattern.

**Service Responsibilities:**

1. Validate input data
2. Check permissions
3. Execute business logic
4. Return result or throw exception

**Service Pattern:**

```php
class CreateGift extends BaseService
{
    public function rules(): array { /* ... */ }
    public function permissions(): array { /* ... */ }
    public function execute(array $data): Gift { /* ... */ }
}
```

**Key Services:**

1. **CreateGift** - Create new gift record
2. **UpdateGift** - Update existing gift
3. **DestroyGift** - Delete gift
4. **ToggleThankYouSent** - Mark thank you as sent/unsent
5. **AssociateGiftWithEvent** - Link gift to life event (future)
6. **BulkCreateGifts** - Create multiple gifts (future)

### 5.2 Controller Layer

**IMPORTANT:** Monica's contact module controllers return JSON responses, NOT Inertia responses.

**Controller Responsibilities:**

1. Extract data from HTTP requests
2. Prepare data array for services
3. Call service layer
4. Transform response via ViewHelper DTO methods
5. Return JSON response

**Controller Pattern:**

```php
public function store(Request $request, string $vaultId, string $contactId): JsonResponse
{
    $data = [
        'account_id' => Auth::user()->account_id,
        'author_id' => Auth::id(),
        'vault_id' => $vaultId,
        'contact_id' => $contactId,
        'name' => $request->input('name'),
        // ... other fields
    ];

    $gift = (new CreateGift)->execute($data);

    $contact = Contact::findOrFail($contactId);

    return response()->json([
        'data' => ModuleGiftViewHelper::dtoGift($gift, $contact, Auth::user()),
    ], 201);
}
```

**Endpoints:**

```
GET    /vaults/{vault}/contacts/{contact}/gifts           # List gifts
POST   /vaults/{vault}/contacts/{contact}/gifts           # Create gift
PUT    /vaults/{vault}/contacts/{contact}/gifts/{gift}    # Update gift
DELETE /vaults/{vault}/contacts/{contact}/gifts/{gift}    # Delete gift
POST   /vaults/{vault}/contacts/{contact}/gifts/{gift}/thank-you  # Toggle thank you
```

**Middleware:**

- `auth` - User authentication required
- `verified` - Email verification required
- Vault permission checks in service layer

### 5.3 ViewHelper Layer

Data transformation for frontend consumption via AJAX/JSON responses.

**ViewHelper Responsibilities:**

1. Fetch data with eager loading
2. Transform models to DTOs
3. Format dates, prices using User's locale
4. Include URLs for actions
5. Return array for JSON response

**Pattern:**

```php
class ModuleGiftViewHelper
{
    /**
     * Get all data for gift index.
     * Used for initial page load or full refresh.
     */
    public static function data(Contact $contact, User $user): array
    {
        return [
            'gifts' => $contact->gifts()
                ->with(['givenBy', 'givenTo', 'occasion', 'state', 'lifeEvent'])
                ->get()
                ->map(fn($gift) => self::dtoGift($gift, $contact, $user)),
            'occasions' => [...],
            'states' => [...],
            'contacts' => [...],
            'url' => [...],
        ];
    }

    /**
     * Get DTO for a single gift.
     * Used after create/update operations.
     */
    public static function dtoGift(Gift $gift, Contact $contact, User $user): array
    {
        return [
            'id' => $gift->id,
            'name' => $gift->name,
            'amount_formatted' => MonetaryNumberHelper::format($gift->amount, $gift->currency),
            'received_at' => DateHelper::format($gift->received_at, $user),
            'giver' => $gift->givenBy ? [...] : null,
            // ...
        ];
    }
}
```

**Example Output:**

```json
{
    "gifts": [
        {
            "id": 1,
            "name": "LEGO Star Wars Set",
            "description": "Death Star building kit",
            "type": "received",
            "amount": 7999,
            "amount_formatted": "$79.99",
            "received_at": "February 7, 2026",
            "thank_you_sent": false,
            "giver": {"id": 5, "name": "Sarah Johnson"},
            "life_event": {"id": 12, "label": "Emma's 5th Birthday"},
            "url": {
                "update": "/vaults/123/contacts/456/gifts/1",
                "destroy": "/vaults/123/contacts/456/gifts/1",
                "thank_you": "/vaults/123/contacts/456/gifts/1/thank-you"
            }
        }
    ],
    "occasions": [...],
    "states": [...],
    "url": {
        "store": "/vaults/123/contacts/456/gifts"
    }
}
```

**Pagination:**

Gifts use cursor-based pagination for performance:

```php
public static function data(Contact $contact, User $user, ?string $cursor = null): array
{
    $gifts = $contact->gifts()
        ->with([...])
        ->cursorPaginate(15, ['*'], 'cursor', $cursor);

    return [
        'gifts' => $gifts->items()->map(fn($g) => self::dtoGift($g, $contact, $user)),
        'pagination' => [
            'next_cursor' => $gifts->nextCursor()?->encode(),
            'has_more' => $gifts->hasMorePages(),
        ],
        // ...
    ];
}
```

### 5.4 Frontend Components

Vue 3 components using Composition API.

**Component Hierarchy:**

```
GiftIndex.vue (Page)
├── GiftList.vue (List display)
│   └── GiftCard.vue (Individual gift)
│       ├── ThankYouCheckbox.vue
│       └── GiftActions.vue (Edit/Delete)
└── GiftForm.vue (Create/Edit form)
    ├── ContactSelector.vue (Select giver/recipient)
    ├── LifeEventSelector.vue (Link to event)
    ├── OccasionSelector.vue (Birthday, etc.)
    ├── DatePicker.vue (Received date)
    └── PhotoUpload.vue (Gift photo)
```

---

## 6. Integration Points

### 6.1 Contact System Integration

**Integration Type:** Core dependency

**How:**

- Gifts belong to contacts
- Contact page shows gifts tab
- Contact deletion cascades to gifts

**Data Flow:**

```
Contact Page → Gifts Tab → GiftIndexController
                              ↓
                    GiftIndexViewHelper
                              ↓
                    Gift Model (query by contact_id)
```

### 6.2 Life Event Integration

**Integration Type:** Optional association

**How:**

- Gifts can link to life events
- Life event page shows associated gifts
- Event participants suggested as gift givers

**Data Flow:**

```
Life Event Page → Gifts Section → API endpoint
                                     ↓
                              Filter gifts by life_event_id
```

**Suggested Giver Logic:**

```php
// When creating gift for event, suggest participants
$lifeEvent->participants()->get(); // Suggested givers
```

### 6.3 Currency System Integration

**Integration Type:** Optional metadata

**How:**

- Gift prices use currency from contact's vault
- Support for account-level currencies
- Currency is display-only (no conversion)

### 6.4 Photo Storage Integration

**Integration Type:** Optional feature

**How:**

- Uploadcare for cloud storage
- Local filesystem for self-hosted
- Single photo per gift
- Photo URL stored in database

---

## 7. Security & Permissions

### 7.1 Permission Model

Following Monica's vault-based permissions:

**Permission Levels:**

- **MANAGE (100)** - Full control over vault and gifts
- **VIEW (200)** - Read-only access to gifts
- **EDIT (300)** - Can create/edit/delete gifts

**Permission Checks in Services:**

```php
public function permissions(): array
{
    return [
        'author_must_belong_to_account',
        'vault_must_belong_to_account',
        'author_must_be_vault_editor',    // Requires EDIT permission
        'contact_must_belong_to_vault',
    ];
}
```

### 7.2 Multi-Tenancy Isolation

**Account Isolation:**

- Gifts scoped via Contact → Vault → Account
- No cross-account gift visibility

**Vault Isolation (CRITICAL):**

- User can only see gifts in vaults they have access to
- Giver/recipient contacts MUST be in same vault
- Life events MUST be in same vault

**Validation Order for Security:**

Services MUST validate in this order to prevent vault isolation bypass:

1. Validate input data format
2. Load vault and check user permission
3. Load contact and verify it belongs to vault
4. If updating/deleting, load gift and verify its contact belongs to vault
5. If linking to life event, verify event's contact belongs to vault
6. If specifying giver/recipient, verify they belong to same vault
7. Only then perform the operation

**Example (CreateGift service):**

```php
public function execute(array $data): Gift
{
    $this->validateRules($data);  // Step 1

    $vault = Vault::findOrFail($data['vault_id']);  // Step 2
    $this->author->can('vault:manage', $vault);

    $contact = Contact::findOrFail($data['contact_id']);  // Step 3
    if ($contact->vault_id !== $vault->id) {
        throw new \Exception('Contact does not belong to vault');
    }

    // Step 6: Validate giver/recipient isolation
    if ($data['giver_contact_id']) {
        $giver = Contact::findOrFail($data['giver_contact_id']);
        if ($giver->vault_id !== $vault->id) {
            throw new \Exception('Giver must be in same vault');
        }
    }

    // NOW safe to create
    return Gift::create($data);
}
```

### 7.3 Data Privacy

**Personal Data Protection:**

- Gift data is personal and sensitive
- Never share gift data between vaults
- Respect GDPR/data privacy requirements
- Support data export (future)
- Support data deletion (cascade from contact)

### 7.4 Input Validation

**XSS Prevention:**

- All user input sanitized
- Vue auto-escapes template output
- Use `v-html` only for trusted content

**SQL Injection Prevention:**

- Eloquent ORM prevents SQL injection
- Never concatenate user input into SQL

**File Upload Security:**

- Validate file types for photos
- Use Uploadcare or sanitized local storage
- Limit file sizes

---

## 8. Performance Considerations

### 8.1 Database Optimization

**Indexes:**

```sql
-- Single column indexes
CREATE INDEX idx_gifts_contact_id ON gifts(contact_id);
CREATE INDEX idx_gifts_giver_contact_id ON gifts(giver_contact_id);
CREATE INDEX idx_gifts_recipient_contact_id ON gifts(recipient_contact_id);
CREATE INDEX idx_gifts_life_event_id ON gifts(life_event_id);

-- Composite indexes (order matters for query optimization!)
CREATE INDEX idx_gifts_contact_occasion ON gifts(contact_id, gift_occasion_id);
CREATE INDEX idx_gifts_contact_type ON gifts(contact_id, type);
CREATE INDEX idx_gifts_thank_you_pending ON gifts(type, thank_you_sent);
```

**Supported Queries:**

```sql
-- List all gifts for a contact (primary use case)
SELECT * FROM gifts WHERE contact_id = ? ORDER BY created_at DESC;
-- Uses: idx_gifts_contact_id

-- Filter by occasion
SELECT * FROM gifts WHERE contact_id = ? AND gift_occasion_id = ?;
-- Uses: idx_gifts_contact_occasion (composite)

-- Filter by type
SELECT * FROM gifts WHERE contact_id = ? AND type = 'received';
-- Uses: idx_gifts_contact_type (composite)

-- Pending thank you notes (across all contacts)
SELECT * FROM gifts WHERE type = 'received' AND thank_you_sent = false;
-- Uses: idx_gifts_thank_you_pending (composite)

-- Gifts from a specific giver
SELECT * FROM gifts WHERE giver_contact_id = ?;
-- Uses: idx_gifts_giver_contact_id

-- Gifts at a life event
SELECT * FROM gifts WHERE life_event_id = ?;
-- Uses: idx_gifts_life_event_id
```

**Eager Loading:**

```php
// Prevent N+1 queries
$gifts = $contact->gifts()
    ->with(['givenBy', 'lifeEvent', 'giftOccasion', 'giftState', 'currency'])
    ->get();
```

### 8.2 Pagination

**Strategy:**

- Use cursor-based pagination for better performance with large gift lists
- Default: 15 gifts per page (max 100)
- Cursor-based prevents page drift as new gifts are added

**Implementation:**

```php
$gifts = $contact->gifts()
    ->with(['givenBy', 'givenTo', 'lifeEvent', 'occasion', 'state'])
    ->orderByDesc('created_at')
    ->cursorPaginate(15);

return [
    'gifts' => $gifts->items()->map(fn($g) => self::dtoGift($g, $contact, $user)),
    'pagination' => [
        'next_cursor' => $gifts->nextCursor()?->encode(),
        'previous_cursor' => $gifts->previousCursor()?->encode(),
        'has_more' => $gifts->hasMorePages(),
        'per_page' => 15,
    ],
];
```

**Frontend:**

```javascript
// Load next page
axios
  .get(`/vaults/${vaultId}/contacts/${contactId}/gifts`, {
    params: { cursor: nextCursor },
  })
  .then((response) => {
    gifts.push(...response.data.gifts);
    nextCursor = response.data.pagination.next_cursor;
  });
```

### 8.3 Caching

**Cache Strategy:**

- Cache gift counts per contact (invalidate on create/delete)
- Cache gift occasions and states (account-level, rarely change)
- Don't cache individual gift data (frequently updated)

**Example:**

```php
Cache::remember("contact.{$contactId}.gift_count", 3600, function() {
    return $contact->gifts()->count();
});
```

### 8.4 Search and Filtering

**Strategy: Client-Side Filtering**

Since gifts are paginated (max 100 loaded at once), search and filtering is performed client-side in the Vue.js frontend.

**Implementation:**

```javascript
// Vue component computed property
computed: {
    filteredGifts() {
        let filtered = this.gifts;

        // Search by name/description
        if (this.searchQuery) {
            const query = this.searchQuery.toLowerCase();
            filtered = filtered.filter(gift =>
                gift.name.toLowerCase().includes(query) ||
                (gift.description && gift.description.toLowerCase().includes(query))
            );
        }

        // Filter by occasion
        if (this.filterOccasion) {
            filtered = filtered.filter(gift =>
                gift.occasion && gift.occasion.id === this.filterOccasion
            );
        }

        // Filter by type (received/given)
        if (this.filterType) {
            filtered = filtered.filter(gift => gift.type === this.filterType);
        }

        return filtered;
    }
}
```

**Future Enhancement:**

If users commonly have 1000+ gifts per contact, implement server-side search:

- Add Laravel Scout integration
- Index Gift model with search engine (Meilisearch/Typesense)
- Add search endpoint: `GET /vaults/{vault}/contacts/{contact}/gifts/search?q={query}`

### 8.5 Response Time Targets

- Gift list page load: < 500ms
- Gift creation: < 200ms
- Gift update: < 200ms
- Thank you toggle: < 100ms

---

## 9. Scalability

### 9.1 Data Volume Projections

**Assumptions:**

- Average user tracks 20-50 gifts per year
- 10-year usage = 200-500 gifts per user
- 10,000 users = 2-5 million gift records

**Database Size:**

- Each gift record: ~1KB (with text fields)
- 5 million gifts: ~5GB uncompressed
- With indexes: ~7-10GB
- Well within single database capacity

### 9.2 Query Performance at Scale

**Strategies:**

1. Partition by date (archive old gifts)
2. Use read replicas for reporting
3. Implement full-text search via Scout if needed
4. Consider sharding by account_id if necessary

### 9.3 Horizontal Scaling

**Application Layer:**

- Stateless design allows horizontal scaling
- Load balancer distributes traffic
- Session data in database/Redis

**Database Layer:**

- Primary-replica replication
- Read queries to replicas
- Write queries to primary

---

## 10. Deployment

### 10.1 Migration Strategy

**Phase 1: Schema Migration**

```bash
php artisan migrate
# Runs new migration to add gift tracking fields
```

**Phase 2: Data Seeding (optional)**

```bash
php artisan db:seed --class=GiftOccasionSeeder
php artisan db:seed --class=GiftStateSeeder
```

**Phase 3: Feature Flag (recommended)**

```php
if (config('features.gift_tracking')) {
    // Show gift tracking UI
}
```

### 10.2 Rollback Plan

**If Issues Occur:**

1. Disable feature flag (hide UI)
2. Rollback migration if needed
3. Data preserved (don't drop tables)
4. Fix issues and redeploy

**Rollback Command:**

```bash
php artisan migrate:rollback --step=1
```

### 10.3 Monitoring

**Metrics to Track:**

- Gift creation rate
- Gift list page load time
- Thank you completion rate
- Error rate (service failures)
- Database query performance

**Alerts:**

- High error rate (> 1%)
- Slow queries (> 1s)
- Failed migrations
- Storage quota exceeded (photos)

---

## Appendix

### A. Glossary

- **Gift** - An item given or received, tracked in Monica
- **Giver** - Contact who gave the gift
- **Recipient** - Contact who received the gift
- **Gift Type** - "received" (you got it) or "given" (you gave it)
- **Gift Occasion** - Reason for gift (birthday, holiday, etc.)
- **Gift State** - Status (idea, purchased, received, given)
- **Thank You Note** - Acknowledgment of received gift
- **Life Event** - Occasion where gifts may be exchanged

### B. References

- [Monica Architecture Documentation](/docs/README.md)
- [Laravel Documentation](https://laravel.com/docs)
- [Inertia.js Documentation](https://inertiajs.com)
- [Vue 3 Documentation](https://vuejs.org)

### C. Open Questions

1. Should gifts be full-text searchable via Scout?
2. Should we support gift exchanges (Secret Santa)?
3. Should we allow multiple photos per gift?
4. Should gift occasions be vault-level or account-level?
5. Should we track gift wrapping details?
6. Should we allow gifts without recipient contact?

### D. Future Enhancements

1. **Gift Wishlists** - Track desired gifts
2. **Gift Reminders** - Notify about upcoming occasions
3. **Gift Ideas** - Store ideas for future gifts
4. **Gift Reports** - Analytics on gift giving patterns
5. **Gift Export** - Export gift history to CSV/PDF
6. **Gift Templates** - Quick entry for common gifts
7. **Bulk Import** - Import gifts from spreadsheet
8. **Gift Tags** - Additional categorization beyond occasions

---

**Document Status:** Draft  
**Next Review:** After stakeholder feedback  
**Approval Required:** Product Owner, Tech Lead
