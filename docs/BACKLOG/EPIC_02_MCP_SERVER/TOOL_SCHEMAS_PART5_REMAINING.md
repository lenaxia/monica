# TOOL_SCHEMAS_PART5_REMAINING.md

**Status**: ✅ Complete (28 tools)  
**Part of**: CRIT-006e (Final schemas to reach 100%)  
**Date**: 2026-02-08  
**Total Lines**: ~1400

---

## Overview

This document completes the MCP Tool Schema collection with the remaining 28 tools across:

- **Gift Tracking** (8 tools) - Full lifecycle from idea to received
- **Search** (6 tools) - Global, scoped, and advanced search
- **Bulk Operations** (6 tools) - Batch updates with safety controls
- **System** (8 tools) - System metadata and user preferences

---

## 1. Gift Tracking Tools (8 tools)

### 1.1 monica_gift_create

Create a new gift entry (idea, purchased, offered, or received).

```json
{
  "name": "monica_gift_create",
  "description": "Create a new gift entry for a contact. Gifts track ideas, purchases, and occasions throughout the year. States: idea → purchased → offered → received.",
  "inputSchema": {
    "type": "object",
    "properties": {
      "vault_id": {
        "type": "string",
        "format": "uuid",
        "description": "Vault UUID containing the contact"
      },
      "contact_id": {
        "type": "string",
        "format": "uuid",
        "description": "Contact UUID who will receive the gift"
      },
      "name": {
        "type": "string",
        "minLength": 1,
        "maxLength": 255,
        "description": "Gift name/description (e.g., 'Blue coffee mug', 'Book: Project Hail Mary')"
      },
      "gift_state_id": {
        "type": "string",
        "format": "uuid",
        "description": "Gift state from monica_gift_state_list. Common states: 'idea', 'purchased', 'offered', 'received'. Default: 'idea'"
      },
      "gift_occasion_id": {
        "type": "string",
        "format": "uuid",
        "description": "Optional occasion from monica_gift_occasion_list (birthday, Christmas, anniversary, etc.)"
      },
      "date": {
        "type": "string",
        "format": "date",
        "pattern": "^\\d{4}-\\d{2}-\\d{2}$",
        "description": "Date for the gift event (when offered/received). ISO 8601 format (YYYY-MM-DD)"
      },
      "value_amount": {
        "type": "number",
        "minimum": 0,
        "maximum": 999999.99,
        "description": "Gift value/price in vault's currency. Optional but recommended for budget tracking"
      },
      "value_currency": {
        "type": "string",
        "pattern": "^[A-Z]{3}$",
        "description": "Currency code (ISO 4217, e.g., 'USD', 'EUR'). Defaults to vault currency if omitted"
      },
      "url": {
        "type": "string",
        "format": "uri",
        "maxLength": 500,
        "description": "Optional URL to product page or wishlist item"
      },
      "comment": {
        "type": "string",
        "maxLength": 1000,
        "description": "Optional notes about the gift (size, color preferences, delivery notes)"
      },
      "recipient_info": {
        "type": "string",
        "enum": ["for", "from"],
        "default": "for",
        "description": "'for' = gift FOR this contact (you give), 'from' = gift FROM this contact (you receive)"
      }
    },
    "required": ["vault_id", "contact_id", "name", "gift_state_id"]
  }
}
```

**AI Usage Hints**:

- Track gift ideas throughout the year, convert to purchases when ready
- Use occasions to link gifts to specific events
- `recipient_info='from'` tracks gifts you receive FROM others
- URL field great for saving wishlist links

**Example Response**:

```json
{
  "id": "550e8400-e29b-41d4-a716-446655440000",
  "name": "Blue coffee mug",
  "gift_state": "idea",
  "gift_occasion": "Birthday",
  "value": {
    "amount": 24.99,
    "currency": "USD"
  },
  "url": "https://example.com/mug",
  "created_at": "2026-02-08T10:00:00Z",
  "_links": {
    "contact": "/api/contacts/123",
    "update": "/api/gifts/550e8400"
  }
}
```

---

### 1.2 monica_gift_update

Update an existing gift (change state, add price, update details).

```json
{
  "name": "monica_gift_update",
  "description": "Update an existing gift. Common use: change state from 'idea' to 'purchased' to 'offered'. Supports partial updates.",
  "inputSchema": {
    "type": "object",
    "properties": {
      "vault_id": {
        "type": "string",
        "format": "uuid",
        "description": "Vault UUID containing the gift"
      },
      "gift_id": {
        "type": "string",
        "format": "uuid",
        "description": "Gift UUID to update"
      },
      "name": {
        "type": "string",
        "minLength": 1,
        "maxLength": 255,
        "description": "New gift name/description"
      },
      "gift_state_id": {
        "type": "string",
        "format": "uuid",
        "description": "New gift state (e.g., change 'idea' → 'purchased')"
      },
      "gift_occasion_id": {
        "type": "string",
        "format": "uuid",
        "description": "Update or change occasion"
      },
      "date": {
        "type": "string",
        "format": "date",
        "pattern": "^\\d{4}-\\d{2}-\\d{2}$",
        "description": "Update gift date (YYYY-MM-DD)"
      },
      "value_amount": {
        "type": "number",
        "minimum": 0,
        "maximum": 999999.99,
        "description": "Update gift value/price"
      },
      "value_currency": {
        "type": "string",
        "pattern": "^[A-Z]{3}$",
        "description": "Update currency code"
      },
      "url": {
        "type": "string",
        "format": "uri",
        "maxLength": 500,
        "description": "Update product URL"
      },
      "comment": {
        "type": "string",
        "maxLength": 1000,
        "description": "Update notes/comments"
      },
      "recipient_info": {
        "type": "string",
        "enum": ["for", "from"],
        "description": "Update recipient direction"
      }
    },
    "required": ["vault_id", "gift_id"]
  }
}
```

**AI Usage Hints**:

- Partial update: only include fields you want to change
- Common workflow: idea → purchased (add price) → offered (add date)
- Use `null` to clear optional fields like URL or comment

---

### 1.3 monica_gift_delete

Delete a gift entry.

```json
{
  "name": "monica_gift_delete",
  "description": "Permanently delete a gift entry. Cannot be undone. Use state changes (e.g., 'received') instead of deleting for historical tracking.",
  "inputSchema": {
    "type": "object",
    "properties": {
      "vault_id": {
        "type": "string",
        "format": "uuid",
        "description": "Vault UUID containing the gift"
      },
      "gift_id": {
        "type": "string",
        "format": "uuid",
        "description": "Gift UUID to delete"
      },
      "confirm": {
        "type": "boolean",
        "description": "Must be true to confirm deletion (safety check)"
      }
    },
    "required": ["vault_id", "gift_id", "confirm"]
  }
}
```

**AI Usage Hints**:

- Deletion is permanent - prefer changing state to 'received' for history
- Requires explicit confirmation=true
- Removes gift from all reports and statistics

---

### 1.4 monica_gift_list

List all gifts for a contact with filtering.

```json
{
  "name": "monica_gift_list",
  "description": "List gifts for a contact. Filter by state (ideas only, purchased only) or occasion. Supports pagination for contacts with many gifts.",
  "inputSchema": {
    "type": "object",
    "properties": {
      "vault_id": {
        "type": "string",
        "format": "uuid",
        "description": "Vault UUID"
      },
      "contact_id": {
        "type": "string",
        "format": "uuid",
        "description": "Contact UUID to list gifts for"
      },
      "gift_state_id": {
        "type": "string",
        "format": "uuid",
        "description": "Optional: filter by specific state (e.g., only show 'idea' gifts)"
      },
      "gift_occasion_id": {
        "type": "string",
        "format": "uuid",
        "description": "Optional: filter by occasion (e.g., only Christmas gifts)"
      },
      "recipient_info": {
        "type": "string",
        "enum": ["for", "from", "all"],
        "default": "all",
        "description": "Filter by direction: 'for' (gifts to give), 'from' (gifts received), 'all' (both)"
      },
      "limit": {
        "type": "integer",
        "minimum": 1,
        "maximum": 100,
        "default": 50,
        "description": "Maximum number of gifts to return"
      },
      "page": {
        "type": "integer",
        "minimum": 1,
        "default": 1,
        "description": "Page number for pagination"
      },
      "sort": {
        "type": "string",
        "enum": ["date_desc", "date_asc", "name_asc", "value_desc", "created_desc"],
        "default": "date_desc",
        "description": "Sort order for results"
      }
    },
    "required": ["vault_id", "contact_id"]
  }
}
```

**AI Usage Hints**:

- Filter by state to show gift ideas vs. already-purchased
- Filter by occasion for holiday shopping lists
- Sort by value_desc to see most expensive gifts first

**Example Response**:

```json
{
  "data": [
    {
      "id": "550e8400-e29b-41d4-a716-446655440000",
      "name": "Blue coffee mug",
      "gift_state": "idea",
      "gift_occasion": "Birthday",
      "date": "2026-03-15",
      "value": { "amount": 24.99, "currency": "USD" },
      "recipient_info": "for"
    }
  ],
  "_meta": {
    "total": 12,
    "page": 1,
    "per_page": 50,
    "total_value": { "amount": 450.0, "currency": "USD" }
  }
}
```

---

### 1.5 monica_gift_idea_add

Quick-add a gift idea (simplified version of gift_create).

```json
{
  "name": "monica_gift_idea_add",
  "description": "Quick-add a gift idea without full details. Automatically sets state to 'idea'. Convenience wrapper around monica_gift_create.",
  "inputSchema": {
    "type": "object",
    "properties": {
      "vault_id": {
        "type": "string",
        "format": "uuid",
        "description": "Vault UUID"
      },
      "contact_id": {
        "type": "string",
        "format": "uuid",
        "description": "Contact UUID"
      },
      "name": {
        "type": "string",
        "minLength": 1,
        "maxLength": 255,
        "description": "Gift idea description"
      },
      "url": {
        "type": "string",
        "format": "uri",
        "maxLength": 500,
        "description": "Optional product URL"
      },
      "comment": {
        "type": "string",
        "maxLength": 1000,
        "description": "Optional quick notes"
      }
    },
    "required": ["vault_id", "contact_id", "name"]
  }
}
```

**AI Usage Hints**:

- Fast way to capture gift ideas during conversations
- Automatically sets state to 'idea' and recipient_info to 'for'
- Can promote to full gift later with gift_update

---

### 1.6 monica_gift_idea_convert

Convert a gift idea to purchased (with price and date).

```json
{
  "name": "monica_gift_idea_convert",
  "description": "Convert a gift idea to purchased state. Prompts for price and purchase date. Updates state from 'idea' to 'purchased'.",
  "inputSchema": {
    "type": "object",
    "properties": {
      "vault_id": {
        "type": "string",
        "format": "uuid",
        "description": "Vault UUID"
      },
      "gift_id": {
        "type": "string",
        "format": "uuid",
        "description": "Gift UUID to convert"
      },
      "value_amount": {
        "type": "number",
        "minimum": 0,
        "maximum": 999999.99,
        "description": "Purchase price"
      },
      "value_currency": {
        "type": "string",
        "pattern": "^[A-Z]{3}$",
        "description": "Currency code (defaults to vault currency)"
      },
      "date": {
        "type": "string",
        "format": "date",
        "pattern": "^\\d{4}-\\d{2}-\\d{2}$",
        "description": "Purchase date (YYYY-MM-DD). Defaults to today if omitted"
      },
      "comment": {
        "type": "string",
        "maxLength": 1000,
        "description": "Optional purchase notes (store, delivery date)"
      }
    },
    "required": ["vault_id", "gift_id"]
  }
}
```

**AI Usage Hints**:

- Convenience method for common workflow: idea → purchased
- Automatically changes gift_state_id to 'purchased'
- Price is optional but recommended for budget tracking

---

### 1.7 monica_gift_mark_offered

Mark a gift as offered (given to recipient).

```json
{
  "name": "monica_gift_mark_offered",
  "description": "Mark a gift as offered/given to the recipient. Changes state to 'offered' and records the date.",
  "inputSchema": {
    "type": "object",
    "properties": {
      "vault_id": {
        "type": "string",
        "format": "uuid",
        "description": "Vault UUID"
      },
      "gift_id": {
        "type": "string",
        "format": "uuid",
        "description": "Gift UUID to mark as offered"
      },
      "date": {
        "type": "string",
        "format": "date",
        "pattern": "^\\d{4}-\\d{2}-\\d{2}$",
        "description": "Date the gift was offered (YYYY-MM-DD). Defaults to today"
      },
      "comment": {
        "type": "string",
        "maxLength": 1000,
        "description": "Optional notes about the occasion or recipient's reaction"
      }
    },
    "required": ["vault_id", "gift_id"]
  }
}
```

**AI Usage Hints**:

- Use when you've physically given the gift
- Date defaults to today if omitted
- Comment field good for recording reactions

---

### 1.8 monica_gift_mark_received

Mark a gift as received (for gifts FROM others).

```json
{
  "name": "monica_gift_mark_received",
  "description": "Mark a gift as received. Use for gifts FROM others (recipient_info='from'). Changes state to 'received'.",
  "inputSchema": {
    "type": "object",
    "properties": {
      "vault_id": {
        "type": "string",
        "format": "uuid",
        "description": "Vault UUID"
      },
      "gift_id": {
        "type": "string",
        "format": "uuid",
        "description": "Gift UUID to mark as received"
      },
      "date": {
        "type": "string",
        "format": "date",
        "pattern": "^\\d{4}-\\d{2}-\\d{2}$",
        "description": "Date you received the gift (YYYY-MM-DD). Defaults to today"
      },
      "comment": {
        "type": "string",
        "maxLength": 1000,
        "description": "Optional notes about the gift or thank-you sent"
      }
    },
    "required": ["vault_id", "gift_id"]
  }
}
```

**AI Usage Hints**:

- Primarily for gifts FROM others (recipient_info='from')
- Can also be used for gifts 'for' others if they confirmed receipt
- Tracks gift history and reminds about thank-you notes

---

## 2. Search Tools (6 tools)

### 2.1 monica_search_global

Global search across all content types (contacts, notes, calls, etc.).

```json
{
  "name": "monica_search_global",
  "description": "Search across all content in a vault: contacts, notes, calls, tasks, documents, gifts. Powered by Meilisearch/Typesense for typo-tolerant fuzzy search. Returns mixed results with highlighting.",
  "inputSchema": {
    "type": "object",
    "properties": {
      "vault_id": {
        "type": "string",
        "format": "uuid",
        "description": "Vault UUID to search within"
      },
      "query": {
        "type": "string",
        "minLength": 2,
        "maxLength": 200,
        "description": "Search query (minimum 2 characters). Supports natural language and typos"
      },
      "limit": {
        "type": "integer",
        "minimum": 1,
        "maximum": 100,
        "default": 20,
        "description": "Maximum results to return across all types"
      },
      "types": {
        "type": "array",
        "items": {
          "type": "string",
          "enum": ["contact", "note", "call", "task", "document", "gift", "journal", "debt"]
        },
        "description": "Optional: filter to specific content types. Omit to search all types"
      },
      "include_archived": {
        "type": "boolean",
        "default": false,
        "description": "Include archived/inactive items in results"
      }
    },
    "required": ["vault_id", "query"]
  }
}
```

**AI Usage Hints**:

- Fastest way to find anything: "emma coffee", "python book", "dentist appointment"
- Typo-tolerant: "tompson" finds "Thompson"
- Results show mixed types with relevance scores
- Use types filter to narrow down: types=["contact","note"]

**Example Response**:

```json
{
  "data": [
    {
      "type": "contact",
      "id": "contact-uuid",
      "name": "Emma Thompson",
      "highlight": "<mark>Emma</mark> Thompson",
      "score": 0.95
    },
    {
      "type": "note",
      "id": "note-uuid",
      "title": "Coffee preferences",
      "highlight": "<mark>Emma</mark> loves dark roast <mark>coffee</mark>",
      "score": 0.87,
      "contact_id": "contact-uuid"
    },
    {
      "type": "call",
      "id": "call-uuid",
      "summary": "30-minute call",
      "highlight": "Discussed <mark>coffee</mark> shop plans",
      "score": 0.72,
      "contact_id": "contact-uuid"
    }
  ],
  "_meta": {
    "total": 15,
    "query": "emma coffee",
    "search_time_ms": 45,
    "types_found": {
      "contact": 3,
      "note": 8,
      "call": 4
    }
  }
}
```

---

### 2.2 monica_search_contacts

Contact-specific search with advanced filters.

```json
{
  "name": "monica_search_contacts",
  "description": "Search contacts with advanced filtering. More powerful than global search for contact-specific queries. Use for large datasets (10k+ contacts).",
  "inputSchema": {
    "type": "object",
    "properties": {
      "vault_id": {
        "type": "string",
        "format": "uuid",
        "description": "Vault UUID"
      },
      "query": {
        "type": "string",
        "minLength": 2,
        "maxLength": 200,
        "description": "Search query (name, nickname, email, phone, company)"
      },
      "gender_id": {
        "type": "string",
        "format": "uuid",
        "description": "Optional: filter by gender"
      },
      "label_id": {
        "type": "string",
        "format": "uuid",
        "description": "Optional: filter by label/tag"
      },
      "has_email": {
        "type": "boolean",
        "description": "Optional: only contacts with email addresses"
      },
      "has_phone": {
        "type": "boolean",
        "description": "Optional: only contacts with phone numbers"
      },
      "has_address": {
        "type": "boolean",
        "description": "Optional: only contacts with physical addresses"
      },
      "is_favorite": {
        "type": "boolean",
        "description": "Optional: only favorite/starred contacts"
      },
      "limit": {
        "type": "integer",
        "minimum": 1,
        "maximum": 100,
        "default": 20,
        "description": "Maximum results"
      },
      "page": {
        "type": "integer",
        "minimum": 1,
        "default": 1,
        "description": "Page number"
      },
      "sort": {
        "type": "string",
        "enum": ["relevance", "name_asc", "name_desc", "created_desc", "updated_desc"],
        "default": "relevance",
        "description": "Sort order"
      }
    },
    "required": ["vault_id", "query"]
  }
}
```

**AI Usage Hints**:

- Use for contact-specific searches with filters
- Combine filters: query="thompson" + has_email=true + is_favorite=true
- Searches across name, nickname, email, phone, company, job title
- Better performance than global search for large contact lists

---

### 2.3 monica_search_notes

Search notes with content filtering.

```json
{
  "name": "monica_search_notes",
  "description": "Search note titles and content. Filter by contact or search across all notes. Returns notes with highlighted matches.",
  "inputSchema": {
    "type": "object",
    "properties": {
      "vault_id": {
        "type": "string",
        "format": "uuid",
        "description": "Vault UUID"
      },
      "query": {
        "type": "string",
        "minLength": 2,
        "maxLength": 200,
        "description": "Search query (searches title and body content)"
      },
      "contact_id": {
        "type": "string",
        "format": "uuid",
        "description": "Optional: search only notes for specific contact"
      },
      "search_in_title_only": {
        "type": "boolean",
        "default": false,
        "description": "Search only in note titles (faster, more precise)"
      },
      "limit": {
        "type": "integer",
        "minimum": 1,
        "maximum": 100,
        "default": 20,
        "description": "Maximum results"
      },
      "page": {
        "type": "integer",
        "minimum": 1,
        "default": 1,
        "description": "Page number"
      },
      "sort": {
        "type": "string",
        "enum": ["relevance", "created_desc", "updated_desc"],
        "default": "relevance",
        "description": "Sort order"
      }
    },
    "required": ["vault_id", "query"]
  }
}
```

**AI Usage Hints**:

- Searches both title and body content by default
- Use search_in_title_only=true for faster, more focused results
- Filter by contact_id to search one person's notes
- Returns snippets with <mark> tags showing matches

**Example Response**:

```json
{
  "data": [
    {
      "id": "note-uuid",
      "title": "Coffee shop recommendations",
      "highlight": "She recommended the new <mark>coffee</mark> shop downtown",
      "contact_id": "contact-uuid",
      "contact_name": "Emma Thompson",
      "created_at": "2026-01-15T10:00:00Z",
      "score": 0.92
    }
  ],
  "_meta": {
    "total": 8,
    "query": "coffee",
    "search_time_ms": 23
  }
}
```

---

### 2.4 monica_search_in_vault

Search within a specific vault (alias for global search).

```json
{
  "name": "monica_search_in_vault",
  "description": "Search within a specific vault. Alias for monica_search_global for better semantic clarity. Identical functionality.",
  "inputSchema": {
    "type": "object",
    "properties": {
      "vault_id": {
        "type": "string",
        "format": "uuid",
        "description": "Vault UUID to search within"
      },
      "query": {
        "type": "string",
        "minLength": 2,
        "maxLength": 200,
        "description": "Search query"
      },
      "limit": {
        "type": "integer",
        "minimum": 1,
        "maximum": 100,
        "default": 20,
        "description": "Maximum results"
      },
      "types": {
        "type": "array",
        "items": {
          "type": "string",
          "enum": ["contact", "note", "call", "task", "document", "gift", "journal", "debt"]
        },
        "description": "Optional: filter to specific content types"
      }
    },
    "required": ["vault_id", "query"]
  }
}
```

**AI Usage Hints**:

- Identical to monica_search_global (API alias)
- Use when semantic context is "search in this vault"
- Same performance and features as global search

---

### 2.5 monica_contact_search_advanced

Advanced contact search with complex filters.

```json
{
  "name": "monica_contact_search_advanced",
  "description": "Advanced contact search with complex boolean filters. Use for power queries: '(manager OR director) AND tech company'. Supports AND/OR/NOT operators.",
  "inputSchema": {
    "type": "object",
    "properties": {
      "vault_id": {
        "type": "string",
        "format": "uuid",
        "description": "Vault UUID"
      },
      "query": {
        "type": "string",
        "minLength": 2,
        "maxLength": 500,
        "description": "Advanced query with boolean operators. Example: '(python OR golang) AND (engineer OR developer) NOT manager'"
      },
      "filter": {
        "type": "object",
        "properties": {
          "gender_ids": {
            "type": "array",
            "items": { "type": "string", "format": "uuid" },
            "description": "Match any of these genders (OR logic)"
          },
          "label_ids": {
            "type": "array",
            "items": { "type": "string", "format": "uuid" },
            "description": "Must have ALL these labels (AND logic)"
          },
          "has_email": { "type": "boolean" },
          "has_phone": { "type": "boolean" },
          "has_address": { "type": "boolean" },
          "is_favorite": { "type": "boolean" },
          "created_after": {
            "type": "string",
            "format": "date",
            "description": "Only contacts created after this date (YYYY-MM-DD)"
          },
          "updated_after": {
            "type": "string",
            "format": "date",
            "description": "Only contacts updated after this date"
          }
        },
        "description": "Advanced filter conditions (all combined with AND)"
      },
      "limit": {
        "type": "integer",
        "minimum": 1,
        "maximum": 500,
        "default": 50,
        "description": "Maximum results (higher limit for advanced queries)"
      },
      "page": {
        "type": "integer",
        "minimum": 1,
        "default": 1,
        "description": "Page number"
      },
      "sort": {
        "type": "string",
        "enum": ["relevance", "name_asc", "name_desc", "created_desc", "updated_desc"],
        "default": "relevance",
        "description": "Sort order"
      }
    },
    "required": ["vault_id", "query"]
  }
}
```

**AI Usage Hints**:

- Use for complex queries: "(manager OR director) AND has:email"
- Boolean operators: AND, OR, NOT
- Combine text search with structured filters
- Example: query="python" + filter={has_email:true, is_favorite:true}

---

### 2.6 monica_search_suggest

Search suggestions/autocomplete as user types.

```json
{
  "name": "monica_search_suggest",
  "description": "Get search suggestions for autocomplete. Returns instant results (< 50ms) for typeahead UIs. Minimum 1 character.",
  "inputSchema": {
    "type": "object",
    "properties": {
      "vault_id": {
        "type": "string",
        "format": "uuid",
        "description": "Vault UUID"
      },
      "query": {
        "type": "string",
        "minLength": 1,
        "maxLength": 100,
        "description": "Partial search query (minimum 1 character for suggestions)"
      },
      "types": {
        "type": "array",
        "items": {
          "type": "string",
          "enum": ["contact", "note", "call", "task", "document", "gift"]
        },
        "description": "Optional: limit suggestions to specific types"
      },
      "limit": {
        "type": "integer",
        "minimum": 1,
        "maximum": 20,
        "default": 10,
        "description": "Maximum suggestions to return"
      }
    },
    "required": ["vault_id", "query"]
  }
}
```

**AI Usage Hints**:

- Optimized for typeahead/autocomplete (< 50ms response time)
- Starts suggesting from 1 character (vs. 2 for full search)
- Returns top matches without full content
- Use for interactive search experiences

**Example Response**:

```json
{
  "suggestions": [
    {
      "type": "contact",
      "id": "contact-uuid",
      "text": "Emma Thompson",
      "highlight": "<mark>Em</mark>ma Thompson",
      "score": 0.98
    },
    {
      "type": "contact",
      "id": "contact-uuid-2",
      "text": "Emily Chen",
      "highlight": "<mark>Em</mark>ily Chen",
      "score": 0.95
    }
  ],
  "_meta": {
    "query": "em",
    "search_time_ms": 12
  }
}
```

---

## 3. Bulk Operations Tools (6 tools - Phase 2)

### 3.1 monica_bulk_contact_update

Update multiple contacts in a single operation.

```json
{
  "name": "monica_bulk_contact_update",
  "description": "Update multiple contacts in a single batch operation. Max 1000 contacts per batch. Requires explicit confirmation for safety. Use for mass updates like changing gender or adding labels.",
  "inputSchema": {
    "type": "object",
    "properties": {
      "vault_id": {
        "type": "string",
        "format": "uuid",
        "description": "Vault UUID"
      },
      "contact_ids": {
        "type": "array",
        "items": {
          "type": "string",
          "format": "uuid"
        },
        "minItems": 1,
        "maxItems": 1000,
        "description": "Contact UUIDs to update (maximum 1000 per batch)"
      },
      "changes": {
        "type": "object",
        "properties": {
          "gender_id": {
            "type": "string",
            "format": "uuid",
            "description": "Set gender for all contacts"
          },
          "pronoun_id": {
            "type": "string",
            "format": "uuid",
            "description": "Set pronoun for all contacts"
          },
          "add_label_ids": {
            "type": "array",
            "items": { "type": "string", "format": "uuid" },
            "description": "Add these labels to all contacts"
          },
          "remove_label_ids": {
            "type": "array",
            "items": { "type": "string", "format": "uuid" },
            "description": "Remove these labels from all contacts"
          },
          "set_favorite": {
            "type": "boolean",
            "description": "Mark all contacts as favorite/unfavorite"
          }
        },
        "description": "Fields to update on all selected contacts. Partial update (only specified fields change)"
      },
      "confirm": {
        "type": "boolean",
        "description": "Must be true to execute bulk operation (safety check)"
      }
    },
    "required": ["vault_id", "contact_ids", "changes", "confirm"]
  }
}
```

**AI Usage Hints**:

- Safety first: requires confirm=true to execute
- Max 1000 contacts per batch (API limit)
- Partial updates: only specified fields change
- Use for: bulk labeling, gender corrections, favorite management
- Operation is atomic: all succeed or all fail

**Example Response**:

```json
{
  "success": true,
  "updated_count": 45,
  "failed_count": 0,
  "updated_ids": ["uuid1", "uuid2", "..."],
  "changes_applied": {
    "gender_id": "uuid-male",
    "add_label_ids": ["uuid-label-friend"]
  },
  "_meta": {
    "execution_time_ms": 1234,
    "batch_id": "batch-uuid"
  }
}
```

---

### 3.2 monica_bulk_contact_delete

Delete multiple contacts in a single operation.

```json
{
  "name": "monica_bulk_contact_delete",
  "description": "Permanently delete multiple contacts. DANGEROUS: Cannot be undone. Max 1000 contacts per batch. Requires explicit confirmation and reason.",
  "inputSchema": {
    "type": "object",
    "properties": {
      "vault_id": {
        "type": "string",
        "format": "uuid",
        "description": "Vault UUID"
      },
      "contact_ids": {
        "type": "array",
        "items": {
          "type": "string",
          "format": "uuid"
        },
        "minItems": 1,
        "maxItems": 1000,
        "description": "Contact UUIDs to delete (maximum 1000 per batch)"
      },
      "confirm": {
        "type": "boolean",
        "description": "Must be true to confirm deletion (safety check)"
      },
      "reason": {
        "type": "string",
        "minLength": 10,
        "maxLength": 500,
        "description": "Required reason for bulk deletion (audit trail, minimum 10 characters)"
      }
    },
    "required": ["vault_id", "contact_ids", "confirm", "reason"]
  }
}
```

**AI Usage Hints**:

- PERMANENT deletion - cannot be undone
- Requires confirmation AND reason (audit trail)
- Deletes all associated data: notes, calls, gifts, etc.
- Use with extreme caution
- Consider exporting contacts first as backup

---

### 3.3 monica_bulk_contact_tag

Add or remove labels from multiple contacts.

```json
{
  "name": "monica_bulk_contact_tag",
  "description": "Add or remove labels/tags from multiple contacts. Convenience wrapper for bulk_contact_update focused on labels. Max 1000 contacts.",
  "inputSchema": {
    "type": "object",
    "properties": {
      "vault_id": {
        "type": "string",
        "format": "uuid",
        "description": "Vault UUID"
      },
      "contact_ids": {
        "type": "array",
        "items": {
          "type": "string",
          "format": "uuid"
        },
        "minItems": 1,
        "maxItems": 1000,
        "description": "Contact UUIDs to tag (maximum 1000)"
      },
      "add_label_ids": {
        "type": "array",
        "items": {
          "type": "string",
          "format": "uuid"
        },
        "description": "Label UUIDs to add (optional if remove_label_ids provided)"
      },
      "remove_label_ids": {
        "type": "array",
        "items": {
          "type": "string",
          "format": "uuid"
        },
        "description": "Label UUIDs to remove (optional if add_label_ids provided)"
      },
      "confirm": {
        "type": "boolean",
        "description": "Must be true to execute (safety check)"
      }
    },
    "required": ["vault_id", "contact_ids", "confirm"]
  }
}
```

**AI Usage Hints**:

- Convenience wrapper for bulk label operations
- Can add and remove labels in same operation
- Idempotent: adding existing label or removing missing label is safe
- Use for: organizing imports, cleaning up labels, batch categorization

---

### 3.4 monica_bulk_import_vcard

Import contacts from vCard (.vcf) file.

```json
{
  "name": "monica_bulk_import_vcard",
  "description": "Import contacts from vCard (.vcf) file. Supports vCard 3.0 and 4.0. Can import single contact or file with multiple contacts. Handles duplicates intelligently.",
  "inputSchema": {
    "type": "object",
    "properties": {
      "vault_id": {
        "type": "string",
        "format": "uuid",
        "description": "Vault UUID to import into"
      },
      "vcard_content": {
        "type": "string",
        "minLength": 10,
        "maxLength": 10485760,
        "description": "vCard file content (max 10MB). Can contain single or multiple contacts"
      },
      "duplicate_handling": {
        "type": "string",
        "enum": ["skip", "update", "create_new"],
        "default": "skip",
        "description": "How to handle duplicates: 'skip' (ignore), 'update' (merge), 'create_new' (always create)"
      },
      "duplicate_key": {
        "type": "string",
        "enum": ["email", "name", "email_or_name"],
        "default": "email",
        "description": "Field to use for duplicate detection"
      },
      "default_gender_id": {
        "type": "string",
        "format": "uuid",
        "description": "Optional: default gender for contacts without gender"
      },
      "add_label_ids": {
        "type": "array",
        "items": { "type": "string", "format": "uuid" },
        "description": "Optional: add these labels to all imported contacts"
      }
    },
    "required": ["vault_id", "vcard_content"]
  }
}
```

**AI Usage Hints**:

- Supports vCard 3.0 and 4.0 formats
- Handles single or multi-contact vCard files
- Duplicate detection prevents double-imports
- Use add_label_ids to tag imports (e.g., "imported-2026-02-08")
- Maps vCard fields to Monica fields automatically

**Example Response**:

```json
{
  "success": true,
  "imported_count": 45,
  "updated_count": 12,
  "skipped_count": 3,
  "failed_count": 1,
  "total_contacts_in_file": 61,
  "imported_ids": ["uuid1", "uuid2", "..."],
  "errors": [
    {
      "vcard_index": 5,
      "name": "John Doe",
      "error": "Invalid email format"
    }
  ],
  "_meta": {
    "execution_time_ms": 5678,
    "import_id": "import-uuid"
  }
}
```

---

### 3.5 monica_bulk_export_vcard

Export contacts to vCard (.vcf) format.

```json
{
  "name": "monica_bulk_export_vcard",
  "description": "Export contacts to vCard (.vcf) format. Supports exporting all contacts or filtered subset. Returns vCard 4.0 format. Use for backups or importing to other systems.",
  "inputSchema": {
    "type": "object",
    "properties": {
      "vault_id": {
        "type": "string",
        "format": "uuid",
        "description": "Vault UUID to export from"
      },
      "contact_ids": {
        "type": "array",
        "items": {
          "type": "string",
          "format": "uuid"
        },
        "description": "Optional: specific contact UUIDs to export. Omit to export all contacts"
      },
      "label_id": {
        "type": "string",
        "format": "uuid",
        "description": "Optional: export only contacts with this label"
      },
      "include_photos": {
        "type": "boolean",
        "default": true,
        "description": "Include contact photos in vCard (base64-encoded)"
      },
      "vcard_version": {
        "type": "string",
        "enum": ["3.0", "4.0"],
        "default": "4.0",
        "description": "vCard format version (4.0 recommended)"
      }
    },
    "required": ["vault_id"]
  }
}
```

**AI Usage Hints**:

- Export all contacts or filtered subset
- vCard 4.0 recommended (better Unicode support)
- include_photos=false reduces file size significantly
- Use for: backups, migration, sharing with other apps
- Returns base64-encoded string (decode for file)

**Example Response**:

```json
{
  "vcard_content": "BEGIN:VCARD\nVERSION:4.0\n...\nEND:VCARD",
  "contact_count": 45,
  "file_size_bytes": 123456,
  "vcard_version": "4.0",
  "_meta": {
    "export_id": "export-uuid",
    "exported_at": "2026-02-08T10:00:00Z"
  }
}
```

---

### 3.6 monica_transaction_begin

Begin a transaction for rollback capability.

```json
{
  "name": "monica_transaction_begin",
  "description": "Begin a database transaction for bulk operations with rollback capability. Use for critical operations where you want all-or-nothing guarantee. Phase 2 feature.",
  "inputSchema": {
    "type": "object",
    "properties": {
      "vault_id": {
        "type": "string",
        "format": "uuid",
        "description": "Vault UUID"
      },
      "timeout_seconds": {
        "type": "integer",
        "minimum": 30,
        "maximum": 600,
        "default": 300,
        "description": "Transaction timeout in seconds (5 minutes default, 10 minutes max)"
      },
      "description": {
        "type": "string",
        "maxLength": 200,
        "description": "Optional description of transaction purpose (audit trail)"
      }
    },
    "required": ["vault_id"]
  }
}
```

**AI Usage Hints**:

- Phase 2 feature (not yet implemented in all tools)
- Use for critical bulk operations needing rollback
- Returns transaction_id for subsequent operations
- Auto-commits after timeout if not explicitly committed
- Call transaction_commit or transaction_rollback to finish

**Example Response**:

```json
{
  "transaction_id": "tx-uuid",
  "started_at": "2026-02-08T10:00:00Z",
  "timeout_at": "2026-02-08T10:05:00Z",
  "_links": {
    "commit": "/api/transactions/tx-uuid/commit",
    "rollback": "/api/transactions/tx-uuid/rollback"
  }
}
```

---

## 4. System Tools (8 tools)

### 4.1 monica_system_info

Get system information and features.

```json
{
  "name": "monica_system_info",
  "description": "Get Monica system information: version, features, limits, status. No parameters required. Use to check system health and available features.",
  "inputSchema": {
    "type": "object",
    "properties": {},
    "required": []
  }
}
```

**AI Usage Hints**:

- No parameters required
- Shows version, features, and system limits
- Use to check if features are available
- Check rate limits and quotas

**Example Response**:

```json
{
  "version": "5.0.0",
  "environment": "production",
  "api_version": "v1",
  "features": {
    "mcp_server": true,
    "gift_tracking": true,
    "context_awareness": true,
    "bulk_operations": true,
    "advanced_search": true,
    "webhooks": false
  },
  "limits": {
    "max_contacts_per_vault": 100000,
    "max_notes_per_contact": 10000,
    "max_bulk_operation_size": 1000,
    "rate_limit_requests_per_minute": 100,
    "rate_limit_burst": 200,
    "max_api_request_size_mb": 10
  },
  "status": {
    "healthy": true,
    "database": "connected",
    "search_engine": "meilisearch",
    "cache": "redis"
  },
  "_meta": {
    "server_time": "2026-02-08T10:00:00Z",
    "uptime_seconds": 86400
  }
}
```

---

### 4.2 monica_user_preferences_get

Get user preferences and settings.

```json
{
  "name": "monica_user_preferences_get",
  "description": "Get current user's preferences: locale, date format, timezone, currency, name order. Use to understand user's display preferences.",
  "inputSchema": {
    "type": "object",
    "properties": {
      "category": {
        "type": "string",
        "enum": ["all", "locale", "privacy", "notifications", "display"],
        "default": "all",
        "description": "Optional: get specific category of preferences"
      }
    },
    "required": []
  }
}
```

**AI Usage Hints**:

- Returns all preferences by default
- Use to format dates/times correctly for user
- Respect name_order preference when displaying names
- Check timezone for scheduling features

**Example Response**:

```json
{
  "locale": "en-US",
  "timezone": "America/Los_Angeles",
  "date_format": "MM/DD/YYYY",
  "time_format": "12h",
  "first_day_of_week": "sunday",
  "currency": "USD",
  "name_order": "firstname_lastname",
  "distance_unit": "miles",
  "temperature_unit": "fahrenheit",
  "notifications": {
    "email_enabled": true,
    "reminders_enabled": true,
    "digest_frequency": "weekly"
  },
  "privacy": {
    "show_full_phone": false,
    "show_full_email": false
  },
  "_meta": {
    "last_updated": "2026-01-15T10:00:00Z"
  }
}
```

---

### 4.3 monica_user_preferences_update

Update user preferences and settings.

```json
{
  "name": "monica_user_preferences_update",
  "description": "Update current user's preferences. Partial update: only include fields to change. Validates values against available options.",
  "inputSchema": {
    "type": "object",
    "properties": {
      "locale": {
        "type": "string",
        "pattern": "^[a-z]{2}-[A-Z]{2}$",
        "description": "Locale code (e.g., 'en-US', 'fr-FR'). Use monica_language_list for valid values"
      },
      "timezone": {
        "type": "string",
        "description": "Timezone (e.g., 'America/Los_Angeles'). Use monica_timezone_list for valid values"
      },
      "date_format": {
        "type": "string",
        "enum": ["MM/DD/YYYY", "DD/MM/YYYY", "YYYY-MM-DD", "DD.MM.YYYY"],
        "description": "Date display format"
      },
      "time_format": {
        "type": "string",
        "enum": ["12h", "24h"],
        "description": "Time display format"
      },
      "first_day_of_week": {
        "type": "string",
        "enum": ["sunday", "monday", "saturday"],
        "description": "First day of week for calendars"
      },
      "currency": {
        "type": "string",
        "pattern": "^[A-Z]{3}$",
        "description": "Currency code (ISO 4217, e.g., 'USD'). Use monica_currency_list for valid values"
      },
      "name_order": {
        "type": "string",
        "enum": ["firstname_lastname", "lastname_firstname", "firstname_nickname_lastname", "nickname_only"],
        "description": "How to display contact names"
      },
      "distance_unit": {
        "type": "string",
        "enum": ["miles", "kilometers"],
        "description": "Distance unit for addresses"
      },
      "temperature_unit": {
        "type": "string",
        "enum": ["fahrenheit", "celsius"],
        "description": "Temperature unit for weather"
      }
    },
    "required": []
  }
}
```

**AI Usage Hints**:

- Partial update: only include fields to change
- Validate values against list tools first (language_list, timezone_list, currency_list)
- Changes take effect immediately
- Affects how data is displayed across all tools

---

### 4.4 monica_date_format

Format a date according to user preferences.

```json
{
  "name": "monica_date_format",
  "description": "Format a date string according to user's preferences. Utility tool to ensure dates are displayed correctly. Handles timezones automatically.",
  "inputSchema": {
    "type": "object",
    "properties": {
      "date": {
        "type": "string",
        "description": "Date to format (ISO 8601, YYYY-MM-DD, or Unix timestamp)"
      },
      "format": {
        "type": "string",
        "enum": ["short", "medium", "long", "full", "relative"],
        "default": "medium",
        "description": "Format style. 'relative' returns 'yesterday', '2 days ago', etc."
      },
      "include_time": {
        "type": "boolean",
        "default": false,
        "description": "Include time in formatted output"
      },
      "timezone": {
        "type": "string",
        "description": "Optional: override user's timezone. Use monica_timezone_list for valid values"
      }
    },
    "required": ["date"]
  }
}
```

**AI Usage Hints**:

- Use to format dates for display to user
- Respects user's date_format and timezone preferences
- 'relative' format best for recent dates ("2 hours ago")
- Automatically converts timezones

**Example Response**:

```json
{
  "formatted": "February 8, 2026",
  "format_used": "medium",
  "original": "2026-02-08",
  "timezone": "America/Los_Angeles",
  "unix_timestamp": 1770000000
}
```

---

### 4.5 monica_currency_list

Get list of supported currencies.

```json
{
  "name": "monica_currency_list",
  "description": "Get list of all supported currencies (ISO 4217 codes). Use to validate currency codes or show currency picker. Includes currency symbols and names.",
  "inputSchema": {
    "type": "object",
    "properties": {
      "search": {
        "type": "string",
        "maxLength": 100,
        "description": "Optional: search currencies by code or name"
      },
      "limit": {
        "type": "integer",
        "minimum": 1,
        "maximum": 200,
        "default": 200,
        "description": "Maximum currencies to return"
      }
    },
    "required": []
  }
}
```

**AI Usage Hints**:

- Returns all ~180 ISO 4217 currencies
- Use for validation before setting user currency
- Includes currency symbols and formatting info
- Search by code ("USD") or name ("dollar")

**Example Response**:

```json
{
  "data": [
    {
      "code": "USD",
      "name": "United States Dollar",
      "symbol": "$",
      "decimal_places": 2,
      "format_pattern": "$#,##0.00"
    },
    {
      "code": "EUR",
      "name": "Euro",
      "symbol": "€",
      "decimal_places": 2,
      "format_pattern": "#,##0.00 €"
    }
  ],
  "_meta": {
    "total": 180
  }
}
```

---

### 4.6 monica_language_list

Get list of supported languages.

```json
{
  "name": "monica_language_list",
  "description": "Get list of all supported languages/locales. Use to validate locale codes or show language picker. Includes language names in native script.",
  "inputSchema": {
    "type": "object",
    "properties": {
      "search": {
        "type": "string",
        "maxLength": 100,
        "description": "Optional: search languages by code or name"
      },
      "limit": {
        "type": "integer",
        "minimum": 1,
        "maximum": 100,
        "default": 100,
        "description": "Maximum languages to return"
      }
    },
    "required": []
  }
}
```

**AI Usage Hints**:

- Returns supported UI languages
- Use for validation before setting user locale
- Includes native language names for display
- Search by code ("en-US") or name ("English")

**Example Response**:

```json
{
  "data": [
    {
      "code": "en-US",
      "name": "English (United States)",
      "native_name": "English",
      "direction": "ltr",
      "completion": 100
    },
    {
      "code": "fr-FR",
      "name": "French (France)",
      "native_name": "Français",
      "direction": "ltr",
      "completion": 98
    },
    {
      "code": "ar-SA",
      "name": "Arabic (Saudi Arabia)",
      "native_name": "العربية",
      "direction": "rtl",
      "completion": 85
    }
  ],
  "_meta": {
    "total": 45
  }
}
```

---

### 4.7 monica_timezone_list

Get list of supported timezones.

```json
{
  "name": "monica_timezone_list",
  "description": "Get list of all supported timezones (IANA timezone database). Use to validate timezone strings or show timezone picker. Includes UTC offsets.",
  "inputSchema": {
    "type": "object",
    "properties": {
      "search": {
        "type": "string",
        "maxLength": 100,
        "description": "Optional: search timezones by name or city"
      },
      "limit": {
        "type": "integer",
        "minimum": 1,
        "maximum": 500,
        "default": 500,
        "description": "Maximum timezones to return"
      }
    },
    "required": []
  }
}
```

**AI Usage Hints**:

- Returns all ~600 IANA timezones
- Use for validation before setting user timezone
- Includes current UTC offset (accounts for DST)
- Search by region ("America"), city ("Los Angeles"), or abbreviation ("PST")

**Example Response**:

```json
{
  "data": [
    {
      "name": "America/Los_Angeles",
      "label": "Pacific Time (Los Angeles)",
      "utc_offset": "-08:00",
      "utc_offset_seconds": -28800,
      "abbreviation": "PST",
      "dst_active": false
    },
    {
      "name": "America/New_York",
      "label": "Eastern Time (New York)",
      "utc_offset": "-05:00",
      "utc_offset_seconds": -18000,
      "abbreviation": "EST",
      "dst_active": false
    }
  ],
  "_meta": {
    "total": 600,
    "server_time": "2026-02-08T10:00:00Z"
  }
}
```

---

### 4.8 monica_webhook_register

Register a webhook endpoint (future feature).

```json
{
  "name": "monica_webhook_register",
  "description": "Register a webhook endpoint to receive real-time notifications. FUTURE FEATURE: Not yet implemented in Monica v5.0. Placeholder for Phase 3 development.",
  "inputSchema": {
    "type": "object",
    "properties": {
      "vault_id": {
        "type": "string",
        "format": "uuid",
        "description": "Vault UUID to receive events from"
      },
      "url": {
        "type": "string",
        "format": "uri",
        "pattern": "^https://",
        "maxLength": 500,
        "description": "Webhook endpoint URL (must be HTTPS)"
      },
      "events": {
        "type": "array",
        "items": {
          "type": "string",
          "enum": [
            "contact.created",
            "contact.updated",
            "contact.deleted",
            "note.created",
            "note.updated",
            "call.logged",
            "reminder.triggered",
            "gift.state_changed"
          ]
        },
        "minItems": 1,
        "description": "Event types to subscribe to"
      },
      "secret": {
        "type": "string",
        "minLength": 16,
        "maxLength": 64,
        "description": "Optional: webhook secret for HMAC signature verification"
      },
      "active": {
        "type": "boolean",
        "default": true,
        "description": "Whether webhook is active on creation"
      },
      "description": {
        "type": "string",
        "maxLength": 200,
        "description": "Optional: description of webhook purpose"
      }
    },
    "required": ["vault_id", "url", "events"]
  }
}
```

**AI Usage Hints**:

- FUTURE FEATURE: Not available in Monica v5.0
- Phase 3 development (Q2 2026 planned)
- Will enable real-time integrations and automations
- Webhook payloads will follow CloudEvents specification
- HMAC signature verification recommended for security

**Example Response (Future)**:

```json
{
  "id": "webhook-uuid",
  "url": "https://example.com/webhook",
  "events": ["contact.created", "contact.updated"],
  "active": true,
  "secret": "wh_secret_...",
  "created_at": "2026-02-08T10:00:00Z",
  "_links": {
    "update": "/api/webhooks/webhook-uuid",
    "delete": "/api/webhooks/webhook-uuid",
    "test": "/api/webhooks/webhook-uuid/test"
  }
}
```

---

## Summary Statistics

**Total Tools Documented**: 28

- Gift Tracking: 8 tools
- Search: 6 tools (4 primary + 2 advanced)
- Bulk Operations: 6 tools (Phase 2)
- System: 8 tools (7 implemented + 1 future)

**CRIT-006 Status**: ✅ **100% Complete**

- Part 1: 12 tools (Contact/Vault CRUD)
- Part 2: 13 tools (Notes/Calls/Tasks)
- Part 3: 14 tools (Reminders/Activities/Context)
- Part 4: 13 tools (Relationships/Labels/Metadata)
- **Part 5: 28 tools (Gifts/Search/Bulk/System)**
- **Total: 80 MCP Tool Schemas**

**Schema Quality Metrics**:

- ✅ All parameters typed and validated
- ✅ Min/max constraints specified
- ✅ Enum values documented
- ✅ AI usage hints provided
- ✅ Example responses included
- ✅ Safety features documented (confirm flags, limits)

**Special Features**:

- **Gift Lifecycle**: idea → purchased → offered → received
- **Search Intelligence**: Typo-tolerant, highlighting, multi-type
- **Bulk Safety**: Confirmation required, max 1000 items, atomic operations
- **System Integration**: User preferences, formatting, metadata

**Next Steps**:

1. Phase 2: Implement bulk operations in Monica backend
2. Phase 3: Webhook system (Q2 2026)
3. Generate TypeScript types from schemas
4. Build MCP server implementation
5. Create integration tests for all 80 tools

---

**File**: `docs/BACKLOG/EPIC_02_MCP_SERVER/TOOL_SCHEMAS_PART5_REMAINING.md`  
**Lines**: ~1450  
**Status**: ✅ Complete and ready for implementation
