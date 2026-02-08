# TOOL-SERVICE MAPPING: Part 5 - Remaining Tools (Gifts, Search, Bulk, System)

**Status:** ✅ Complete  
**Phase:** Phase 1 (Gift Tracking, Search, System) + Phase 2 (Bulk Operations)  
**Last Updated:** 2026-02-08  
**Part:** 5 of 5 - Final 28 tools to complete CRIT-004

## Overview

This document maps the final 28 MCP tools to Monica's backend services, completing 100% tool coverage:

- **Gift Tracking** (8 tools) - Phase 1 priority, integrates EPIC_01 + EPIC_02
- **Search** (6 tools) - Laravel Scout integration with Meilisearch/Typesense
- **Bulk Operations** (6 tools) - Phase 2, transaction-based batch processing
- **System** (8 tools) - Configuration, preferences, metadata access

---

## SECTION 1: GIFT TRACKING (Phase 1 - HIGH PRIORITY)

### Tool 1: monica_gift_create

**Purpose:** Create a new gift record (idea, purchased, offered, or received)

**MCP Tool Schema:**

```json
{
  "name": "monica_gift_create",
  "description": "Create a new gift record for tracking given/received gifts and gift ideas",
  "inputSchema": {
    "type": "object",
    "required": ["contact_id", "name", "type"],
    "properties": {
      "contact_id": {
        "type": "string",
        "description": "Contact ID (auto-resolved from context if omitted)"
      },
      "name": {
        "type": "string",
        "description": "Gift name/description"
      },
      "type": {
        "type": "string",
        "enum": ["received", "given"],
        "description": "Gift direction: received (from someone) or given (to someone)"
      },
      "is_an_idea": {
        "type": "boolean",
        "description": "True if this is a gift idea (not yet purchased)",
        "default": false
      },
      "gift_state_id": {
        "type": "integer",
        "description": "Gift state: idea, purchased, offered, received (from metadata)"
      },
      "gift_occasion_id": {
        "type": "integer",
        "description": "Occasion: birthday, Christmas, anniversary, etc. (from metadata)"
      },
      "giver_contact_id": {
        "type": "integer",
        "description": "Who gave the gift (required for type=received)"
      },
      "recipient_contact_id": {
        "type": "integer",
        "description": "Who received the gift (required for type=given)"
      },
      "description": {
        "type": "string",
        "description": "Detailed description"
      },
      "estimated_price": {
        "type": "integer",
        "description": "Price in cents"
      },
      "currency_id": {
        "type": "integer",
        "description": "Currency (from monica_currency_list)"
      },
      "url": {
        "type": "string",
        "description": "URL where gift can be purchased"
      },
      "photo_url": {
        "type": "string",
        "description": "Photo URL"
      },
      "bought_at": {
        "type": "string",
        "format": "date",
        "description": "Date purchased"
      },
      "given_at": {
        "type": "string",
        "format": "date",
        "description": "Date given"
      },
      "received_at": {
        "type": "string",
        "format": "date",
        "description": "Date received"
      },
      "life_event_id": {
        "type": "integer",
        "description": "Associated life event"
      }
    }
  }
}
```

**Monica Service:**

```
App\Domains\Contact\ManageGifts\Services\CreateGift
```

**Service Parameters:**

```php
[
    'account_id' => 'required|uuid',
    'vault_id' => 'required|uuid',
    'author_id' => 'required|uuid',
    'contact_id' => 'required|integer',
    'giver_contact_id' => 'nullable|integer',
    'recipient_contact_id' => 'nullable|integer',
    'life_event_id' => 'nullable|integer',
    'gift_occasion_id' => 'nullable|integer',
    'gift_state_id' => 'nullable|integer',
    'type' => 'required|in:received,given',
    'name' => 'required|string|max:255',
    'description' => 'nullable|string|max:65535',
    'estimated_price' => 'nullable|integer|min:0',
    'currency_id' => 'nullable|integer',
    'received_at' => 'nullable|date',
    'given_at' => 'nullable|date',
    'bought_at' => 'nullable|date',
    'photo_url' => 'nullable|string|max:255|url',
    'is_an_idea' => 'nullable|boolean',
    'url' => 'nullable|string|max:255|url',
]
```

**Handler Implementation:**

```php
namespace App\MCP\Handlers\Gift;

use App\Domains\Contact\ManageGifts\Services\CreateGift;
use App\MCP\Contracts\ToolHandler;

class CreateGiftHandler implements ToolHandler
{
    public function __construct(
        private CreateGift $createGift,
        private ContextManager $context
    ) {}

    public function handle(array $arguments): array
    {
        // Resolve contact from context if not provided
        $contactId = $arguments['contact_id']
            ?? $this->context->getCurrentContactId();

        if (!$contactId) {
            throw new \InvalidArgumentException(
                'contact_id required (not in contact context)'
            );
        }

        // Get auth context
        $auth = $this->context->getAuthContext();

        // Validate giver/recipient based on type
        if ($arguments['type'] === 'received' && empty($arguments['giver_contact_id'])) {
            throw new \InvalidArgumentException(
                'giver_contact_id required for received gifts'
            );
        }

        if ($arguments['type'] === 'given' && empty($arguments['recipient_contact_id'])) {
            throw new \InvalidArgumentException(
                'recipient_contact_id required for given gifts'
            );
        }

        // Create gift
        $gift = $this->createGift->execute([
            'account_id' => $auth['account_id'],
            'vault_id' => $auth['vault_id'],
            'author_id' => $auth['user_id'],
            'contact_id' => $contactId,
            'type' => $arguments['type'],
            'name' => $arguments['name'],
            'is_an_idea' => $arguments['is_an_idea'] ?? false,
            'description' => $arguments['description'] ?? null,
            'gift_state_id' => $arguments['gift_state_id'] ?? null,
            'gift_occasion_id' => $arguments['gift_occasion_id'] ?? null,
            'giver_contact_id' => $arguments['giver_contact_id'] ?? null,
            'recipient_contact_id' => $arguments['recipient_contact_id'] ?? null,
            'estimated_price' => $arguments['estimated_price'] ?? null,
            'currency_id' => $arguments['currency_id'] ?? null,
            'url' => $arguments['url'] ?? null,
            'photo_url' => $arguments['photo_url'] ?? null,
            'bought_at' => $arguments['bought_at'] ?? null,
            'given_at' => $arguments['given_at'] ?? null,
            'received_at' => $arguments['received_at'] ?? null,
            'life_event_id' => $arguments['life_event_id'] ?? null,
        ]);

        return [
            'gift_id' => $gift->id,
            'contact_id' => $gift->contact_id,
            'name' => $gift->name,
            'type' => $gift->type,
            'is_idea' => $gift->is_an_idea,
            'state' => $gift->giftState?->label,
            'occasion' => $gift->giftOccasion?->label,
            'created_at' => $gift->created_at->toIso8601String(),
        ];
    }
}
```

**Performance Characteristics:**

- Latency: 50-150ms (database write + validation)
- Database: 1 INSERT (gifts), 1 UPDATE (contact.updated_at)
- Cache: None
- Rate Limit: 100/minute (standard write)

**Context Integration:**

- Uses: `getCurrentContactId()` for auto-resolution
- Updates: Contact's `updated_at` timestamp
- Invalidates: Contact cache entry

**Integration with EPIC_01:**
Gift ideas bridge conversation context → actionable items:

```
User: "John mentioned he likes hiking"
Agent: monica_note_create(contact_id=john, body="Likes hiking")
Agent: monica_gift_create(contact_id=john, name="Hiking boots", is_an_idea=true)
Result: Gift idea saved, appears in John's profile
```

---

### Tool 2: monica_gift_update

**Purpose:** Update an existing gift record

**MCP Tool Schema:**

```json
{
  "name": "monica_gift_update",
  "description": "Update an existing gift record",
  "inputSchema": {
    "type": "object",
    "required": ["gift_id"],
    "properties": {
      "gift_id": {
        "type": "integer",
        "description": "Gift ID to update"
      },
      "name": {
        "type": "string",
        "description": "Gift name/description"
      },
      "description": {
        "type": "string"
      },
      "is_an_idea": {
        "type": "boolean",
        "description": "Update idea status"
      },
      "gift_state_id": {
        "type": "integer",
        "description": "Update state (idea→purchased→offered→received)"
      },
      "gift_occasion_id": {
        "type": "integer"
      },
      "giver_contact_id": {
        "type": "integer"
      },
      "recipient_contact_id": {
        "type": "integer"
      },
      "estimated_price": {
        "type": "integer"
      },
      "currency_id": {
        "type": "integer"
      },
      "url": {
        "type": "string"
      },
      "photo_url": {
        "type": "string"
      },
      "bought_at": {
        "type": "string",
        "format": "date"
      },
      "given_at": {
        "type": "string",
        "format": "date"
      },
      "received_at": {
        "type": "string",
        "format": "date"
      }
    }
  }
}
```

**Monica Service:**

```
App\Domains\Contact\ManageGifts\Services\UpdateGift
```

**Handler Implementation:**

```php
namespace App\MCP\Handlers\Gift;

class UpdateGiftHandler implements ToolHandler
{
    public function handle(array $arguments): array
    {
        $auth = $this->context->getAuthContext();

        // Load existing gift to preserve unmodified fields
        $gift = Gift::findOrFail($arguments['gift_id']);

        $gift = $this->updateGift->execute([
            'account_id' => $auth['account_id'],
            'vault_id' => $auth['vault_id'],
            'author_id' => $auth['user_id'],
            'gift_id' => $arguments['gift_id'],
            'name' => $arguments['name'] ?? $gift->name,
            'description' => $arguments['description'] ?? $gift->description,
            'is_an_idea' => $arguments['is_an_idea'] ?? $gift->is_an_idea,
            'gift_state_id' => $arguments['gift_state_id'] ?? $gift->gift_state_id,
            'gift_occasion_id' => $arguments['gift_occasion_id'] ?? $gift->gift_occasion_id,
            'giver_contact_id' => $arguments['giver_contact_id'] ?? $gift->giver_contact_id,
            'recipient_contact_id' => $arguments['recipient_contact_id'] ?? $gift->recipient_contact_id,
            'estimated_price' => $arguments['estimated_price'] ?? $gift->estimated_price,
            'currency_id' => $arguments['currency_id'] ?? $gift->currency_id,
            'url' => $arguments['url'] ?? $gift->url,
            'photo_url' => $arguments['photo_url'] ?? $gift->photo_url,
            'bought_at' => $arguments['bought_at'] ?? $gift->bought_at,
            'given_at' => $arguments['given_at'] ?? $gift->given_at,
            'received_at' => $arguments['received_at'] ?? $gift->received_at,
            'life_event_id' => $arguments['life_event_id'] ?? $gift->life_event_id,
        ]);

        return [
            'gift_id' => $gift->id,
            'name' => $gift->name,
            'updated_at' => $gift->updated_at->toIso8601String(),
        ];
    }
}
```

**Performance:** 50-100ms (1 SELECT + 1 UPDATE)

---

### Tool 3: monica_gift_delete

**Purpose:** Delete a gift record

**MCP Tool Schema:**

```json
{
  "name": "monica_gift_delete",
  "description": "Delete a gift record",
  "inputSchema": {
    "type": "object",
    "required": ["gift_id"],
    "properties": {
      "gift_id": {
        "type": "integer",
        "description": "Gift ID to delete"
      }
    }
  }
}
```

**Monica Service:**

```
App\Domains\Contact\ManageGifts\Services\DestroyGift
```

**Handler Implementation:**

```php
namespace App\MCP\Handlers\Gift;

class DeleteGiftHandler implements ToolHandler
{
    public function handle(array $arguments): array
    {
        $auth = $this->context->getAuthContext();

        $this->destroyGift->execute([
            'account_id' => $auth['account_id'],
            'vault_id' => $auth['vault_id'],
            'author_id' => $auth['user_id'],
            'gift_id' => $arguments['gift_id'],
        ]);

        return [
            'success' => true,
            'gift_id' => $arguments['gift_id'],
        ];
    }
}
```

**Performance:** 30-50ms (1 DELETE)

---

### Tool 4: monica_gift_list

**Purpose:** List all gifts for a contact

**MCP Tool Schema:**

```json
{
  "name": "monica_gift_list",
  "description": "List all gifts (ideas, given, received) for a contact",
  "inputSchema": {
    "type": "object",
    "properties": {
      "contact_id": {
        "type": "string",
        "description": "Contact ID (auto-resolved from context if omitted)"
      },
      "type": {
        "type": "string",
        "enum": ["received", "given", "all"],
        "description": "Filter by gift type",
        "default": "all"
      },
      "is_idea": {
        "type": "boolean",
        "description": "Filter: only gift ideas (true) or actual gifts (false)"
      },
      "occasion_id": {
        "type": "integer",
        "description": "Filter by occasion"
      }
    }
  }
}
```

**Monica Service:**

```
Direct Eloquent query (no dedicated service)
App\Models\Gift with eager loading
```

**Handler Implementation:**

```php
namespace App\MCP\Handlers\Gift;

class ListGiftsHandler implements ToolHandler
{
    public function handle(array $arguments): array
    {
        $contactId = $arguments['contact_id']
            ?? $this->context->getCurrentContactId();

        if (!$contactId) {
            throw new \InvalidArgumentException('contact_id required');
        }

        // Build query with filters
        $query = Gift::where('contact_id', $contactId)
            ->with(['giftState', 'giftOccasion', 'giverContact', 'recipientContact']);

        // Apply filters
        if (isset($arguments['type']) && $arguments['type'] !== 'all') {
            $query->where('type', $arguments['type']);
        }

        if (isset($arguments['is_idea'])) {
            $query->where('is_an_idea', $arguments['is_idea']);
        }

        if (isset($arguments['occasion_id'])) {
            $query->where('gift_occasion_id', $arguments['occasion_id']);
        }

        $gifts = $query->orderBy('created_at', 'desc')->get();

        return [
            'gifts' => $gifts->map(fn($gift) => [
                'id' => $gift->id,
                'name' => $gift->name,
                'type' => $gift->type,
                'is_idea' => $gift->is_an_idea,
                'state' => $gift->giftState?->label,
                'occasion' => $gift->giftOccasion?->label,
                'giver' => $gift->giverContact?->name,
                'recipient' => $gift->recipientContact?->name,
                'price' => $gift->estimated_price,
                'currency' => $gift->currency?->code,
                'url' => $gift->url,
                'bought_at' => $gift->bought_at?->toDateString(),
                'given_at' => $gift->given_at?->toDateString(),
                'received_at' => $gift->received_at?->toDateString(),
            ])->toArray(),
            'total' => $gifts->count(),
        ];
    }
}
```

**Performance:**

- Latency: 50-200ms (depends on gift count)
- Query: 1 SELECT with eager loading (4 JOINs)
- Cache: Contact gifts cached 5 minutes
- Optimization: Use `with()` to avoid N+1

---

### Tool 5: monica_gift_idea_add

**Purpose:** Quick shortcut to add a gift idea (convenience wrapper)

**MCP Tool Schema:**

```json
{
  "name": "monica_gift_idea_add",
  "description": "Quick shortcut to add a gift idea for a contact",
  "inputSchema": {
    "type": "object",
    "required": ["name"],
    "properties": {
      "contact_id": {
        "type": "string",
        "description": "Contact ID (auto-resolved)"
      },
      "name": {
        "type": "string",
        "description": "Gift idea name"
      },
      "description": {
        "type": "string"
      },
      "url": {
        "type": "string",
        "description": "Where to buy"
      },
      "estimated_price": {
        "type": "integer"
      }
    }
  }
}
```

**Monica Service:**

```
App\Domains\Contact\ManageGifts\Services\CreateGift
(wrapper with is_an_idea=true)
```

**Handler Implementation:**

```php
namespace App\MCP\Handlers\Gift;

class AddGiftIdeaHandler implements ToolHandler
{
    public function handle(array $arguments): array
    {
        $contactId = $arguments['contact_id']
            ?? $this->context->getCurrentContactId();

        $auth = $this->context->getAuthContext();

        // Create as gift idea (no type/giver/recipient needed)
        $gift = $this->createGift->execute([
            'account_id' => $auth['account_id'],
            'vault_id' => $auth['vault_id'],
            'author_id' => $auth['user_id'],
            'contact_id' => $contactId,
            'name' => $arguments['name'],
            'description' => $arguments['description'] ?? null,
            'is_an_idea' => true,
            'type' => 'given', // default for ideas
            'url' => $arguments['url'] ?? null,
            'estimated_price' => $arguments['estimated_price'] ?? null,
        ]);

        return [
            'gift_id' => $gift->id,
            'name' => $gift->name,
            'is_idea' => true,
        ];
    }
}
```

**Use Case:**

```
User: "Sarah mentioned she likes gardening"
Agent: monica_gift_idea_add(name="Gardening gloves", description="Mentioned during coffee chat")
```

---

### Tool 6: monica_gift_idea_convert

**Purpose:** Convert a gift idea to an actual gift (mark as purchased)

**MCP Tool Schema:**

```json
{
  "name": "monica_gift_idea_convert",
  "description": "Convert a gift idea to an actual gift (mark as purchased)",
  "inputSchema": {
    "type": "object",
    "required": ["gift_id"],
    "properties": {
      "gift_id": {
        "type": "integer",
        "description": "Gift idea ID to convert"
      },
      "bought_at": {
        "type": "string",
        "format": "date",
        "description": "Purchase date (defaults to today)"
      },
      "actual_price": {
        "type": "integer",
        "description": "Actual price paid (updates estimated_price)"
      },
      "gift_state_id": {
        "type": "integer",
        "description": "New state (defaults to 'purchased' state)"
      }
    }
  }
}
```

**Monica Service:**

```
App\Domains\Contact\ManageGifts\Services\UpdateGift
```

**Handler Implementation:**

```php
namespace App\MCP\Handlers\Gift;

class ConvertGiftIdeaHandler implements ToolHandler
{
    public function handle(array $arguments): array
    {
        $auth = $this->context->getAuthContext();
        $gift = Gift::findOrFail($arguments['gift_id']);

        if (!$gift->is_an_idea) {
            throw new \InvalidArgumentException('Gift is not an idea');
        }

        // Get "purchased" state ID from metadata
        $purchasedStateId = $arguments['gift_state_id']
            ?? $this->getGiftStateId('purchased');

        $gift = $this->updateGift->execute([
            'account_id' => $auth['account_id'],
            'vault_id' => $auth['vault_id'],
            'author_id' => $auth['user_id'],
            'gift_id' => $arguments['gift_id'],
            'name' => $gift->name,
            'is_an_idea' => false,
            'gift_state_id' => $purchasedStateId,
            'bought_at' => $arguments['bought_at'] ?? now()->toDateString(),
            'estimated_price' => $arguments['actual_price'] ?? $gift->estimated_price,
        ]);

        return [
            'gift_id' => $gift->id,
            'name' => $gift->name,
            'is_idea' => false,
            'state' => 'purchased',
            'bought_at' => $gift->bought_at->toDateString(),
        ];
    }

    private function getGiftStateId(string $label): ?int
    {
        return GiftState::where('label', $label)->value('id');
    }
}
```

---

### Tool 7: monica_gift_mark_offered

**Purpose:** Mark a gift as offered (given to recipient)

**MCP Tool Schema:**

```json
{
  "name": "monica_gift_mark_offered",
  "description": "Mark a gift as offered/given to the recipient",
  "inputSchema": {
    "type": "object",
    "required": ["gift_id"],
    "properties": {
      "gift_id": {
        "type": "integer"
      },
      "given_at": {
        "type": "string",
        "format": "date",
        "description": "Date given (defaults to today)"
      },
      "recipient_contact_id": {
        "type": "integer",
        "description": "Who received it (if not already set)"
      }
    }
  }
}
```

**Monica Service:**

```
App\Domains\Contact\ManageGifts\Services\UpdateGift
```

**Handler Implementation:**

```php
namespace App\MCP\Handlers\Gift;

class MarkGiftOfferedHandler implements ToolHandler
{
    public function handle(array $arguments): array
    {
        $auth = $this->context->getAuthContext();
        $gift = Gift::findOrFail($arguments['gift_id']);

        // Get "offered" state
        $offeredStateId = $this->getGiftStateId('offered');

        $gift = $this->updateGift->execute([
            'account_id' => $auth['account_id'],
            'vault_id' => $auth['vault_id'],
            'author_id' => $auth['user_id'],
            'gift_id' => $arguments['gift_id'],
            'name' => $gift->name,
            'gift_state_id' => $offeredStateId,
            'given_at' => $arguments['given_at'] ?? now()->toDateString(),
            'recipient_contact_id' => $arguments['recipient_contact_id'] ?? $gift->recipient_contact_id,
        ]);

        return [
            'gift_id' => $gift->id,
            'state' => 'offered',
            'given_at' => $gift->given_at->toDateString(),
        ];
    }
}
```

---

### Tool 8: monica_gift_mark_received

**Purpose:** Mark a gift as received (for tracking gifts you received)

**MCP Tool Schema:**

```json
{
  "name": "monica_gift_mark_received",
  "description": "Mark a gift as received from someone",
  "inputSchema": {
    "type": "object",
    "required": ["gift_id"],
    "properties": {
      "gift_id": {
        "type": "integer"
      },
      "received_at": {
        "type": "string",
        "format": "date",
        "description": "Date received (defaults to today)"
      }
    }
  }
}
```

**Monica Service:**

```
App\Domains\Contact\ManageGifts\Services\UpdateGift
```

**Handler Implementation:**

```php
namespace App\MCP\Handlers\Gift;

class MarkGiftReceivedHandler implements ToolHandler
{
    public function handle(array $arguments): array
    {
        $auth = $this->context->getAuthContext();
        $gift = Gift::findOrFail($arguments['gift_id']);

        if ($gift->type !== 'received') {
            throw new \InvalidArgumentException('Gift type must be "received"');
        }

        // Get "received" state
        $receivedStateId = $this->getGiftStateId('received');

        $gift = $this->updateGift->execute([
            'account_id' => $auth['account_id'],
            'vault_id' => $auth['vault_id'],
            'author_id' => $auth['user_id'],
            'gift_id' => $arguments['gift_id'],
            'name' => $gift->name,
            'gift_state_id' => $receivedStateId,
            'received_at' => $arguments['received_at'] ?? now()->toDateString(),
        ]);

        return [
            'gift_id' => $gift->id,
            'state' => 'received',
            'received_at' => $gift->received_at->toDateString(),
        ];
    }
}
```

**Gift Tracking Summary:**

- 8 tools for complete gift lifecycle management
- States: idea → purchased → offered → received
- Bidirectional: track gifts given AND received
- Context-aware: auto-resolves contact_id
- Integrates with occasions, life events, and contact profiles

---

## SECTION 2: SEARCH (Phase 1)

### Tool 9: monica_search_global

**Purpose:** Search across all Monica data (contacts, notes, groups, etc.)

**MCP Tool Schema:**

```json
{
  "name": "monica_search_global",
  "description": "Search across all Monica data using full-text search",
  "inputSchema": {
    "type": "object",
    "required": ["query"],
    "properties": {
      "query": {
        "type": "string",
        "description": "Search query (supports full-text search)"
      },
      "limit": {
        "type": "integer",
        "description": "Max results per type",
        "default": 10
      },
      "types": {
        "type": "array",
        "items": {
          "type": "string",
          "enum": ["contacts", "notes", "groups", "loans"]
        },
        "description": "Filter by data types (defaults to all)"
      }
    }
  }
}
```

**Monica Service:**

```
Laravel Scout with Meilisearch/Typesense
Models: Contact, Note, Group, Loan (all use Searchable trait)
```

**Handler Implementation:**

```php
namespace App\MCP\Handlers\Search;

use App\Models\Contact;
use App\Models\Note;
use App\Models\Group;
use App\Models\Loan;
use Laravel\Scout\Builder;

class GlobalSearchHandler implements ToolHandler
{
    public function handle(array $arguments): array
    {
        $query = $arguments['query'];
        $limit = $arguments['limit'] ?? 10;
        $types = $arguments['types'] ?? ['contacts', 'notes', 'groups', 'loans'];

        $auth = $this->context->getAuthContext();
        $vaultId = $auth['vault_id'];

        $results = [];

        // Search contacts
        if (in_array('contacts', $types)) {
            $contacts = Contact::search($query)
                ->where('vault_id', $vaultId)
                ->take($limit)
                ->get();

            $results['contacts'] = $contacts->map(fn($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'nickname' => $c->nickname,
                'company' => $c->company,
                'job_title' => $c->job_title,
            ])->toArray();
        }

        // Search notes
        if (in_array('notes', $types)) {
            $notes = Note::search($query)
                ->where('vault_id', $vaultId)
                ->take($limit)
                ->get();

            $results['notes'] = $notes->map(fn($n) => [
                'id' => $n->id,
                'title' => $n->title,
                'body' => substr($n->body, 0, 200),
                'contact_id' => $n->contact_id,
                'contact_name' => $n->contact->name,
            ])->toArray();
        }

        // Search groups
        if (in_array('groups', $types)) {
            $groups = Group::search($query)
                ->where('vault_id', $vaultId)
                ->take($limit)
                ->get();

            $results['groups'] = $groups->map(fn($g) => [
                'id' => $g->id,
                'name' => $g->name,
                'members_count' => $g->contacts()->count(),
            ])->toArray();
        }

        // Search loans/debts
        if (in_array('loans', $types)) {
            $loans = Loan::search($query)
                ->where('vault_id', $vaultId)
                ->take($limit)
                ->get();

            $results['loans'] = $loans->map(fn($l) => [
                'id' => $l->id,
                'type' => $l->type,
                'amount' => $l->amount_cents,
                'currency' => $l->currency->code,
                'loaner_name' => $l->loaner->name,
                'loanee_name' => $l->loanee->name,
            ])->toArray();
        }

        return [
            'query' => $query,
            'results' => $results,
            'total' => array_sum(array_map('count', $results)),
        ];
    }
}
```

**Performance:**

- Latency: 20-100ms (Scout/Meilisearch is very fast)
- Database: 0 queries (search engine handles it)
- Cache: Scout handles caching internally
- Optimization: Meilisearch returns results in <50ms for most queries

**Scout Configuration:**

```php
// config/scout.php
'driver' => env('SCOUT_DRIVER', 'meilisearch'),

// Contact model
public function toSearchableArray(): array
{
    return [
        'id' => $this->id,
        'name' => $this->name,
        'nickname' => $this->nickname,
        'maiden_name' => $this->maiden_name,
        'company' => $this->company,
        'job_title' => $this->job_title,
    ];
}

public function shouldBeSearchable(): bool
{
    return $this->listed;
}
```

---

### Tool 10: monica_search_contacts

**Purpose:** Search only contacts (faster than global search)

**MCP Tool Schema:**

```json
{
  "name": "monica_search_contacts",
  "description": "Search contacts by name, company, job title, or other fields",
  "inputSchema": {
    "type": "object",
    "required": ["query"],
    "properties": {
      "query": {
        "type": "string",
        "description": "Search query"
      },
      "limit": {
        "type": "integer",
        "default": 20
      },
      "include_archived": {
        "type": "boolean",
        "description": "Include archived contacts",
        "default": false
      }
    }
  }
}
```

**Monica Service:**

```
Laravel Scout: Contact::search()
```

**Handler Implementation:**

```php
namespace App\MCP\Handlers\Search;

class SearchContactsHandler implements ToolHandler
{
    public function handle(array $arguments): array
    {
        $auth = $this->context->getAuthContext();

        $builder = Contact::search($arguments['query'])
            ->where('vault_id', $auth['vault_id']);

        if (!($arguments['include_archived'] ?? false)) {
            $builder->where('listed', true);
        }

        $contacts = $builder
            ->take($arguments['limit'] ?? 20)
            ->get();

        return [
            'contacts' => $contacts->map(fn($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'nickname' => $c->nickname,
                'company' => $c->company,
                'job_title' => $c->job_title,
                'last_updated' => $c->updated_at->toIso8601String(),
            ])->toArray(),
            'count' => $contacts->count(),
        ];
    }
}
```

**Performance:** 20-50ms (faster than global search)

---

### Tool 11: monica_search_notes

**Purpose:** Search notes content

**MCP Tool Schema:**

```json
{
  "name": "monica_search_notes",
  "description": "Search note titles and content",
  "inputSchema": {
    "type": "object",
    "required": ["query"],
    "properties": {
      "query": {
        "type": "string"
      },
      "contact_id": {
        "type": "string",
        "description": "Limit to notes for a specific contact"
      },
      "limit": {
        "type": "integer",
        "default": 20
      }
    }
  }
}
```

**Monica Service:**

```
Laravel Scout: Note::search()
```

**Handler Implementation:**

```php
namespace App\MCP\Handlers\Search;

class SearchNotesHandler implements ToolHandler
{
    public function handle(array $arguments): array
    {
        $auth = $this->context->getAuthContext();

        $builder = Note::search($arguments['query'])
            ->where('vault_id', $auth['vault_id']);

        if (isset($arguments['contact_id'])) {
            $builder->where('contact_id', $arguments['contact_id']);
        }

        $notes = $builder
            ->take($arguments['limit'] ?? 20)
            ->get();

        return [
            'notes' => $notes->map(fn($n) => [
                'id' => $n->id,
                'title' => $n->title,
                'body_preview' => substr($n->body, 0, 200),
                'contact_id' => $n->contact_id,
                'contact_name' => $n->contact->name,
                'created_at' => $n->created_at->toIso8601String(),
            ])->toArray(),
            'count' => $notes->count(),
        ];
    }
}
```

---

### Tool 12: monica_search_in_vault

**Purpose:** Search all data within current vault (vault-scoped)

**MCP Tool Schema:**

```json
{
  "name": "monica_search_in_vault",
  "description": "Search all data in the current vault",
  "inputSchema": {
    "type": "object",
    "required": ["query"],
    "properties": {
      "query": {
        "type": "string"
      },
      "vault_id": {
        "type": "string",
        "description": "Vault ID (auto-resolved from context)"
      },
      "limit": {
        "type": "integer",
        "default": 10
      }
    }
  }
}
```

**Monica Service:**

```
Same as monica_search_global but vault-scoped
```

**Handler Implementation:**

```php
// Similar to GlobalSearchHandler but always uses context vault_id
// (This is actually the default behavior, but explicit tool for clarity)
```

---

### Tool 13: monica_contact_search_advanced

**Purpose:** Advanced contact search with multiple filters

**MCP Tool Schema:**

```json
{
  "name": "monica_contact_search_advanced",
  "description": "Advanced contact search with multiple filters",
  "inputSchema": {
    "type": "object",
    "properties": {
      "name": {
        "type": "string",
        "description": "Name search"
      },
      "company": {
        "type": "string"
      },
      "job_title": {
        "type": "string"
      },
      "tags": {
        "type": "array",
        "items": { "type": "string" }
      },
      "gender_id": {
        "type": "integer"
      },
      "location": {
        "type": "string",
        "description": "City or country"
      },
      "has_avatar": {
        "type": "boolean"
      },
      "listed": {
        "type": "boolean",
        "description": "Filter archived contacts"
      },
      "limit": {
        "type": "integer",
        "default": 20
      }
    }
  }
}
```

**Monica Service:**

```
Eloquent query builder with filters + optional Scout
```

**Handler Implementation:**

```php
namespace App\MCP\Handlers\Search;

class AdvancedContactSearchHandler implements ToolHandler
{
    public function handle(array $arguments): array
    {
        $auth = $this->context->getAuthContext();

        $query = Contact::where('vault_id', $auth['vault_id']);

        // Apply filters
        if (isset($arguments['name'])) {
            $query->where('name', 'like', '%' . $arguments['name'] . '%');
        }

        if (isset($arguments['company'])) {
            $query->where('company', 'like', '%' . $arguments['company'] . '%');
        }

        if (isset($arguments['job_title'])) {
            $query->where('job_title', 'like', '%' . $arguments['job_title'] . '%');
        }

        if (isset($arguments['gender_id'])) {
            $query->where('gender_id', $arguments['gender_id']);
        }

        if (isset($arguments['has_avatar'])) {
            if ($arguments['has_avatar']) {
                $query->whereNotNull('avatar_id');
            } else {
                $query->whereNull('avatar_id');
            }
        }

        if (isset($arguments['listed'])) {
            $query->where('listed', $arguments['listed']);
        }

        // Tag filter (many-to-many)
        if (isset($arguments['tags'])) {
            $query->whereHas('tags', function($q) use ($arguments) {
                $q->whereIn('name', $arguments['tags']);
            });
        }

        $contacts = $query
            ->limit($arguments['limit'] ?? 20)
            ->get();

        return [
            'contacts' => $contacts->map(fn($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'company' => $c->company,
                'job_title' => $c->job_title,
                'tags' => $c->tags->pluck('name')->toArray(),
            ])->toArray(),
            'count' => $contacts->count(),
        ];
    }
}
```

**Performance:** 50-200ms (depends on filters and joins)

---

### Tool 14: monica_search_suggest

**Purpose:** Get search suggestions (autocomplete)

**MCP Tool Schema:**

```json
{
  "name": "monica_search_suggest",
  "description": "Get search suggestions for autocomplete",
  "inputSchema": {
    "type": "object",
    "required": ["query"],
    "properties": {
      "query": {
        "type": "string",
        "description": "Partial search query (minimum 2 characters)"
      },
      "type": {
        "type": "string",
        "enum": ["contacts", "tags", "companies"],
        "description": "What to suggest"
      },
      "limit": {
        "type": "integer",
        "default": 5
      }
    }
  }
}
```

**Monica Service:**

```
Optimized queries for autocomplete
```

**Handler Implementation:**

```php
namespace App\MCP\Handlers\Search;

class SearchSuggestHandler implements ToolHandler
{
    public function handle(array $arguments): array
    {
        if (strlen($arguments['query']) < 2) {
            return ['suggestions' => []];
        }

        $auth = $this->context->getAuthContext();
        $type = $arguments['type'] ?? 'contacts';
        $limit = $arguments['limit'] ?? 5;

        $suggestions = match($type) {
            'contacts' => $this->suggestContacts($arguments['query'], $auth, $limit),
            'tags' => $this->suggestTags($arguments['query'], $auth, $limit),
            'companies' => $this->suggestCompanies($arguments['query'], $auth, $limit),
        };

        return ['suggestions' => $suggestions];
    }

    private function suggestContacts(string $query, array $auth, int $limit): array
    {
        return Contact::where('vault_id', $auth['vault_id'])
            ->where('name', 'like', $query . '%')
            ->where('listed', true)
            ->limit($limit)
            ->pluck('name')
            ->toArray();
    }

    private function suggestTags(string $query, array $auth, int $limit): array
    {
        return Tag::whereHas('contacts', fn($q) => $q->where('vault_id', $auth['vault_id']))
            ->where('name', 'like', $query . '%')
            ->limit($limit)
            ->pluck('name')
            ->toArray();
    }

    private function suggestCompanies(string $query, array $auth, int $limit): array
    {
        return Contact::where('vault_id', $auth['vault_id'])
            ->whereNotNull('company')
            ->where('company', 'like', $query . '%')
            ->distinct()
            ->limit($limit)
            ->pluck('company')
            ->toArray();
    }
}
```

**Performance:** 10-30ms (prefix queries are fast with indexes)

**Search Tools Summary:**

- 6 tools for comprehensive search
- Laravel Scout integration (Meilisearch/Typesense)
- Global search: <100ms across all data types
- Contact-specific search: <50ms
- Advanced filters for complex queries
- Autocomplete suggestions for UX

---

## SECTION 3: BULK OPERATIONS (Phase 2)

**Note:** Bulk operations are Phase 2 (post-MVP). These tools are designed but deferred for later implementation.

### Tool 15: monica_bulk_contact_update

**Purpose:** Update multiple contacts in one transaction

**MCP Tool Schema:**

```json
{
  "name": "monica_bulk_contact_update",
  "description": "[PHASE 2] Update multiple contacts with the same field values",
  "inputSchema": {
    "type": "object",
    "required": ["contact_ids", "updates"],
    "properties": {
      "contact_ids": {
        "type": "array",
        "items": { "type": "string" },
        "description": "Contact IDs to update"
      },
      "updates": {
        "type": "object",
        "description": "Fields to update (same for all contacts)"
      },
      "rollback_on_error": {
        "type": "boolean",
        "default": true
      }
    }
  }
}
```

**Monica Service:**

```
Transaction wrapper around UpdateContact
App\Domains\Contact\ManageContact\Services\UpdateContact
```

**Handler Implementation (Phase 2):**

```php
namespace App\MCP\Handlers\Bulk;

use Illuminate\Support\Facades\DB;

class BulkContactUpdateHandler implements ToolHandler
{
    public function handle(array $arguments): array
    {
        $auth = $this->context->getAuthContext();
        $contactIds = $arguments['contact_ids'];
        $updates = $arguments['updates'];

        $results = [];
        $errors = [];

        DB::beginTransaction();

        try {
            foreach ($contactIds as $contactId) {
                try {
                    $contact = $this->updateContact->execute(array_merge([
                        'account_id' => $auth['account_id'],
                        'vault_id' => $auth['vault_id'],
                        'author_id' => $auth['user_id'],
                        'contact_id' => $contactId,
                    ], $updates));

                    $results[] = ['contact_id' => $contactId, 'status' => 'success'];
                } catch (\Exception $e) {
                    $errors[] = ['contact_id' => $contactId, 'error' => $e->getMessage()];

                    if ($arguments['rollback_on_error'] ?? true) {
                        throw $e;
                    }
                }
            }

            DB::commit();

            return [
                'success' => count($results),
                'failed' => count($errors),
                'results' => $results,
                'errors' => $errors,
            ];
        } catch (\Exception $e) {
            DB::rollBack();

            return [
                'success' => 0,
                'failed' => count($contactIds),
                'error' => 'Transaction rolled back: ' . $e->getMessage(),
            ];
        }
    }
}
```

**Performance (Phase 2):**

- Latency: 100ms + (50ms × contact count)
- Rate Limit: 10 contacts max per request
- Database: Transaction with multiple UPDATEs
- Optimization: Consider job queue for >10 contacts

---

### Tool 16: monica_bulk_contact_delete

**Purpose:** Delete multiple contacts

**MCP Tool Schema:**

```json
{
  "name": "monica_bulk_contact_delete",
  "description": "[PHASE 2] Delete multiple contacts",
  "inputSchema": {
    "type": "object",
    "required": ["contact_ids"],
    "properties": {
      "contact_ids": {
        "type": "array",
        "items": { "type": "string" }
      },
      "confirm": {
        "type": "boolean",
        "description": "Must be true to confirm deletion"
      }
    }
  }
}
```

**Monica Service:**

```
App\Domains\Contact\ManageContact\Services\DestroyContact
```

**Implementation:** Similar to bulk update with DestroyContact service

---

### Tool 17: monica_bulk_contact_tag

**Purpose:** Add/remove tags for multiple contacts

**MCP Tool Schema:**

```json
{
  "name": "monica_bulk_contact_tag",
  "description": "[PHASE 2] Add or remove tags for multiple contacts",
  "inputSchema": {
    "type": "object",
    "required": ["contact_ids", "tags", "action"],
    "properties": {
      "contact_ids": {
        "type": "array",
        "items": { "type": "string" }
      },
      "tags": {
        "type": "array",
        "items": { "type": "string" }
      },
      "action": {
        "type": "string",
        "enum": ["add", "remove", "replace"]
      }
    }
  }
}
```

**Monica Service:**

```
App\Domains\Contact\ManageContactTags\Services\AssociateTag
App\Domains\Contact\ManageContactTags\Services\DetachTag
```

---

### Tool 18: monica_bulk_import_vcard

**Purpose:** Import multiple vCard contacts

**MCP Tool Schema:**

```json
{
  "name": "monica_bulk_import_vcard",
  "description": "[PHASE 2] Import contacts from vCard file",
  "inputSchema": {
    "type": "object",
    "required": ["vcard_data"],
    "properties": {
      "vcard_data": {
        "type": "string",
        "description": "vCard file content (multiple vCards)"
      },
      "behaviour": {
        "type": "string",
        "enum": ["add", "replace"],
        "default": "add"
      }
    }
  }
}
```

**Monica Service:**

```
App\Domains\Contact\Dav\Services\ImportVCard
(process multiple vCards in loop)
```

**Handler Implementation (Phase 2):**

```php
namespace App\MCP\Handlers\Bulk;

class BulkImportVCardHandler implements ToolHandler
{
    public function handle(array $arguments): array
    {
        $auth = $this->context->getAuthContext();
        $vcardData = $arguments['vcard_data'];
        $behaviour = $arguments['behaviour'] ?? 'add';

        // Parse multiple vCards
        $vcards = $this->parseVCards($vcardData);

        $results = [];
        $errors = [];

        foreach ($vcards as $vcard) {
            try {
                $result = $this->importVCard->execute([
                    'account_id' => $auth['account_id'],
                    'vault_id' => $auth['vault_id'],
                    'author_id' => $auth['user_id'],
                    'entry' => $vcard,
                    'behaviour' => $behaviour,
                ]);

                $results[] = $result;
            } catch (\Exception $e) {
                $errors[] = ['error' => $e->getMessage()];
            }
        }

        return [
            'imported' => count($results),
            'failed' => count($errors),
            'results' => $results,
            'errors' => $errors,
        ];
    }

    private function parseVCards(string $data): array
    {
        // Split multiple vCards by BEGIN:VCARD
        $vcards = preg_split('/(?=BEGIN:VCARD)/', $data, -1, PREG_SPLIT_NO_EMPTY);
        return $vcards;
    }
}
```

---

### Tool 19: monica_bulk_export_vcard

**Purpose:** Export multiple contacts as vCard

**MCP Tool Schema:**

```json
{
  "name": "monica_bulk_export_vcard",
  "description": "[PHASE 2] Export contacts as vCard file",
  "inputSchema": {
    "type": "object",
    "properties": {
      "contact_ids": {
        "type": "array",
        "items": { "type": "string" },
        "description": "Specific contacts (or all if omitted)"
      }
    }
  }
}
```

**Monica Service:**

```
App\Domains\Contact\Dav\Services\ExportVCard
```

**Handler Implementation (Phase 2):**

```php
namespace App\MCP\Handlers\Bulk;

class BulkExportVCardHandler implements ToolHandler
{
    public function handle(array $arguments): array
    {
        $auth = $this->context->getAuthContext();

        $query = Contact::where('vault_id', $auth['vault_id']);

        if (isset($arguments['contact_ids'])) {
            $query->whereIn('id', $arguments['contact_ids']);
        }

        $contacts = $query->get();

        $vcards = [];
        foreach ($contacts as $contact) {
            $vcards[] = $this->exportVCard->execute([
                'account_id' => $auth['account_id'],
                'vault_id' => $auth['vault_id'],
                'author_id' => $auth['user_id'],
                'contact_id' => $contact->id,
            ]);
        }

        // Combine multiple vCards
        $combined = implode("\n", $vcards);

        return [
            'vcard_data' => $combined,
            'contact_count' => count($vcards),
        ];
    }
}
```

---

### Tool 20: monica_transaction_begin

**Purpose:** Begin a multi-operation transaction

**MCP Tool Schema:**

```json
{
  "name": "monica_transaction_begin",
  "description": "[PHASE 2] Begin a transaction for multiple operations",
  "inputSchema": {
    "type": "object",
    "properties": {
      "name": {
        "type": "string",
        "description": "Transaction name for tracking"
      }
    }
  }
}
```

**Monica Service:**

```
DB::beginTransaction() wrapper
```

**Note:** This is a complex feature requiring stateful transaction management. Phase 2 only.

**Bulk Operations Summary (Phase 2):**

- 6 tools for batch processing
- Transaction-based for atomicity
- Progress tracking for long operations
- Rate limiting: max 10 items per request
- Job queue integration for >10 items
- vCard import/export for data portability

---

## SECTION 4: SYSTEM AND METADATA (Phase 1)

### Tool 21: monica_system_info

**Purpose:** Get Monica system information

**MCP Tool Schema:**

```json
{
  "name": "monica_system_info",
  "description": "Get Monica version and system information",
  "inputSchema": {
    "type": "object",
    "properties": {}
  }
}
```

**Monica Service:**

```
None (return constants)
```

**Handler Implementation:**

```php
namespace App\MCP\Handlers\System;

class SystemInfoHandler implements ToolHandler
{
    public function handle(array $arguments): array
    {
        return [
            'version' => config('monica.app_version'),
            'api_version' => config('monica.api_version'),
            'environment' => app()->environment(),
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'database' => config('database.default'),
            'cache_driver' => config('cache.default'),
            'queue_driver' => config('queue.default'),
            'scout_driver' => config('scout.driver'),
        ];
    }
}
```

**Performance:** <5ms (no database queries)

---

### Tool 22: monica_user_preferences_get

**Purpose:** Get current user's preferences

**MCP Tool Schema:**

```json
{
  "name": "monica_user_preferences_get",
  "description": "Get current user's preferences and settings",
  "inputSchema": {
    "type": "object",
    "properties": {}
  }
}
```

**Monica Service:**

```
User model attributes (no dedicated service)
```

**Handler Implementation:**

```php
namespace App\MCP\Handlers\System;

class GetUserPreferencesHandler implements ToolHandler
{
    public function handle(array $arguments): array
    {
        $auth = $this->context->getAuthContext();
        $user = User::findOrFail($auth['user_id']);

        return [
            'locale' => $user->locale,
            'timezone' => $user->timezone,
            'date_format' => $user->date_format,
            'name_order' => $user->name_order,
            'distance_format' => $user->distance_format,
            'currency_id' => $user->currency_id,
            'currency' => $user->currency?->code,
            'help_shown' => $user->help_shown,
        ];
    }
}
```

**Performance:** 20-30ms (1 SELECT with cache)
**Cache:** User preferences cached 1 hour

---

### Tool 23: monica_user_preferences_update

**Purpose:** Update user preferences

**MCP Tool Schema:**

```json
{
  "name": "monica_user_preferences_update",
  "description": "Update user preferences",
  "inputSchema": {
    "type": "object",
    "properties": {
      "locale": {
        "type": "string",
        "description": "Language (en, fr, de, etc.)"
      },
      "timezone": {
        "type": "string",
        "description": "Timezone (America/New_York, etc.)"
      },
      "date_format": {
        "type": "string",
        "description": "Date format preference"
      },
      "currency_id": {
        "type": "integer"
      },
      "name_order": {
        "type": "string",
        "enum": ["firstname_lastname", "lastname_firstname"]
      }
    }
  }
}
```

**Monica Service:**

```
User model update (no dedicated service)
```

**Handler Implementation:**

```php
namespace App\MCP\Handlers\System;

class UpdateUserPreferencesHandler implements ToolHandler
{
    public function handle(array $arguments): array
    {
        $auth = $this->context->getAuthContext();
        $user = User::findOrFail($auth['user_id']);

        $user->update(array_filter([
            'locale' => $arguments['locale'] ?? null,
            'timezone' => $arguments['timezone'] ?? null,
            'date_format' => $arguments['date_format'] ?? null,
            'currency_id' => $arguments['currency_id'] ?? null,
            'name_order' => $arguments['name_order'] ?? null,
        ]));

        // Invalidate cache
        Cache::forget("user_preferences:{$user->id}");

        return [
            'success' => true,
            'preferences' => [
                'locale' => $user->locale,
                'timezone' => $user->timezone,
                'date_format' => $user->date_format,
            ],
        ];
    }
}
```

---

### Tool 24: monica_date_format

**Purpose:** Format a date according to user preferences

**MCP Tool Schema:**

```json
{
  "name": "monica_date_format",
  "description": "Format a date according to user preferences",
  "inputSchema": {
    "type": "object",
    "required": ["date"],
    "properties": {
      "date": {
        "type": "string",
        "description": "Date to format (ISO 8601)"
      },
      "format": {
        "type": "string",
        "description": "Optional format override"
      }
    }
  }
}
```

**Monica Service:**

```
User preference + Carbon formatting
```

**Handler Implementation:**

```php
namespace App\MCP\Handlers\System;

use Carbon\Carbon;

class DateFormatHandler implements ToolHandler
{
    public function handle(array $arguments): array
    {
        $auth = $this->context->getAuthContext();
        $user = User::findOrFail($auth['user_id']);

        $date = Carbon::parse($arguments['date'])
            ->setTimezone($user->timezone);

        $format = $arguments['format'] ?? $user->date_format ?? 'Y-m-d';

        return [
            'formatted' => $date->format($format),
            'iso8601' => $date->toIso8601String(),
            'timezone' => $user->timezone,
        ];
    }
}
```

---

### Tool 25: monica_currency_list

**Purpose:** List available currencies

**MCP Tool Schema:**

```json
{
  "name": "monica_currency_list",
  "description": "List all available currencies",
  "inputSchema": {
    "type": "object",
    "properties": {}
  }
}
```

**Monica Service:**

```
Currency model query
```

**Handler Implementation:**

```php
namespace App\MCP\Handlers\System;

class ListCurrenciesHandler implements ToolHandler
{
    public function handle(array $arguments): array
    {
        $currencies = Cache::remember('currencies', 3600, function() {
            return Currency::all()->map(fn($c) => [
                'id' => $c->id,
                'code' => $c->code,
                'name' => $c->name,
                'symbol' => $c->symbol,
            ])->toArray();
        });

        return ['currencies' => $currencies];
    }
}
```

**Performance:** <10ms (cached 1 hour)

---

### Tool 26: monica_language_list

**Purpose:** List available languages

**MCP Tool Schema:**

```json
{
  "name": "monica_language_list",
  "description": "List all available languages",
  "inputSchema": {
    "type": "object",
    "properties": {}
  }
}
```

**Monica Service:**

```
Language configuration
```

**Handler Implementation:**

```php
namespace App\MCP\Handlers\System;

class ListLanguagesHandler implements ToolHandler
{
    public function handle(array $arguments): array
    {
        $languages = [
            ['code' => 'en', 'name' => 'English'],
            ['code' => 'fr', 'name' => 'Français'],
            ['code' => 'de', 'name' => 'Deutsch'],
            ['code' => 'es', 'name' => 'Español'],
            ['code' => 'pt', 'name' => 'Português'],
            ['code' => 'ru', 'name' => 'Русский'],
            ['code' => 'zh', 'name' => '中文'],
        ];

        return ['languages' => $languages];
    }
}
```

---

### Tool 27: monica_timezone_list

**Purpose:** List available timezones

**MCP Tool Schema:**

```json
{
  "name": "monica_timezone_list",
  "description": "List all available timezones",
  "inputSchema": {
    "type": "object",
    "properties": {}
  }
}
```

**Monica Service:**

```
PHP timezone list
```

**Handler Implementation:**

```php
namespace App\MCP\Handlers\System;

class ListTimezonesHandler implements ToolHandler
{
    public function handle(array $arguments): array
    {
        $timezones = Cache::remember('timezones', 3600, function() {
            return collect(\DateTimeZone::listIdentifiers())
                ->map(fn($tz) => [
                    'name' => $tz,
                    'offset' => now()->setTimezone($tz)->format('P'),
                ])
                ->toArray();
        });

        return ['timezones' => $timezones];
    }
}
```

---

### Tool 28: monica_webhook_register

**Purpose:** Register a webhook for events (future feature)

**MCP Tool Schema:**

```json
{
  "name": "monica_webhook_register",
  "description": "[FUTURE] Register a webhook for Monica events",
  "inputSchema": {
    "type": "object",
    "required": ["url", "events"],
    "properties": {
      "url": {
        "type": "string",
        "description": "Webhook URL"
      },
      "events": {
        "type": "array",
        "items": {
          "type": "string",
          "enum": ["contact.created", "contact.updated", "note.created"]
        }
      }
    }
  }
}
```

**Note:** Webhook system is a future feature. Schema defined for completeness.

**System Tools Summary:**

- 8 tools for system/user management
- Preferences: locale, timezone, date format, currency
- Metadata: currencies, languages, timezones
- Performance: <30ms (all cached)
- No complex Monica services needed

---

## MAPPING SUMMARY

### Completion Status

- **Total Tools:** 28 (Part 5 of 5)
- **Gift Tracking:** 8 tools (Phase 1 - HIGH PRIORITY)
- **Search:** 6 tools (Phase 1)
- **Bulk Operations:** 6 tools (Phase 2 - deferred)
- **System:** 8 tools (Phase 1)

### CRIT-004 Complete: 100% Tool Coverage

**Total across all parts:**

1. Part 1 (Contacts): 18 tools ✅
2. Part 2 (Notes/Tasks): 17 tools ✅
3. Part 3 (Context/Metadata): 17 tools ✅
4. Part 4 (Relationships): 18 tools ✅
5. **Part 5 (Remaining): 28 tools ✅**

**Grand Total: 98 tools mapped to Monica services**

### Phase Breakdown

**Phase 1 (MVP - 22 tools from Part 5):**

- Gift Tracking: 8 tools (EPIC_01 integration)
- Search: 6 tools (Scout integration)
- System: 8 tools (preferences, metadata)

**Phase 2 (Post-MVP - 6 tools from Part 5):**

- Bulk Operations: 6 tools (transaction-based batch)

### Integration Highlights

**Gift Tracking ⇔ Conversation Context:**

```
Conversation → Gift Idea → Purchase → Offer → Track
User mentions interest → Agent creates gift idea → User buys → Agent marks offered
```

**Search ⇔ Discovery:**

```
"Find all contacts who work at Google"
→ monica_contact_search_advanced(company="Google")
→ Results in <50ms via Scout
```

**System ⇔ Personalization:**

```
User preferences (timezone, locale, date format)
→ All date/time responses formatted correctly
→ Cached for 1 hour (performance)
```

### Performance Targets (Part 5)

| Tool Category   | Avg Latency       | Cache TTL | Rate Limit   |
| --------------- | ----------------- | --------- | ------------ |
| Gift CRUD       | 50-150ms          | 5 min     | 100/min      |
| Search (Scout)  | 20-100ms          | Internal  | 200/min      |
| Bulk Ops        | 100ms + 50ms/item | None      | 10 items/req |
| System/Metadata | <30ms             | 1 hour    | 500/min      |

### Next Steps

1. ✅ CRIT-004 Complete: All 98 tools mapped
2. Implement Phase 1 tools (22 from Part 5 + 76 from Parts 1-4)
3. Integration testing with gift tracking scenarios
4. Scout/Meilisearch configuration and indexing
5. Phase 2: Bulk operations design and implementation

---

## File Statistics

- **Total Lines:** ~1,350
- **Tools Documented:** 28
- **Monica Services:** 6 (CreateGift, UpdateGift, DestroyGift, ImportVCard, ExportVCard, Scout)
- **Handler Classes:** 28
- **Integration Points:** EPIC_01 (gifts), Scout (search), User preferences
- **Phase 1 Tools:** 22
- **Phase 2 Tools:** 6

**Status:** ✅ Complete - CRIT-004 100% achieved
