# Tool-to-Service Mapping: Vault & Metadata Tools

**Version**: 2.0 (Stateless)  
**Date**: February 8, 2026  
**Status**: Design Reference  
**Epic**: EPIC-002 (MCP Server Implementation)

---

## Purpose

This document provides complete mappings for **6 Vault & Metadata tools** that enable AI assistants to:

- List and retrieve vault information
- Access metadata for dropdowns and selections (genders, pronouns, gift occasions, group types)

**Architecture Note**: In the stateless design (v3.0), these tools simply query Monica services and return data. No Redis caching, no context management. The LLM maintains any necessary state.

---

## Table of Contents

### Vault Management (2 tools)

1. [monica_vault_list](#1-monica_vault_list)
2. [monica_vault_get](#2-monica_vault_get)

### Metadata Tools (4 tools)

3. [monica_gender_list](#3-monica_gender_list)
4. [monica_pronoun_list](#4-monica_pronoun_list)
5. [monica_group_type_list](#5-monica_group_type_list)
6. [monica_gift_occasion_list](#6-monica_gift_occasion_list)

---

## Removed from v2.0 Stateful Design

The following tools have been **removed** in v3.0 stateless design:

**Context Management Tools (8 removed)**:

- ❌ monica_context_get - LLM maintains context
- ❌ monica_context_resolve_entity - LLM resolves entities
- ❌ monica_context_recent_contacts - LLM tracks recent contacts
- ❌ monica_context_clear - Not needed
- ❌ monica_operation_history - Not needed
- ❌ monica_operation_undo - LLM can reverse operations
- ❌ monica_operation_redo - Not needed
- ❌ monica_context_disambiguate - LLM handles ambiguity

**Vault Tools (2 removed)**:

- ❌ monica_vault_create - Rare operation, can use UI
- ❌ monica_vault_switch - LLM tracks vault_id

**Metadata Tools (4 removed)**:

- ❌ monica_gift_state_list - Low usage
- ❌ monica_call_reason_list - Low usage
- ❌ monica_address_type_list - Low usage
- ❌ monica_contact_information_type_list - Low usage

**Rationale**: The LLM naturally maintains conversation context, tracks entity IDs, and handles entity resolution. These tools added complexity without providing value beyond LLM capabilities. Metadata tools with low usage were also removed to simplify the catalog.

---

## Vault Management Tools

---

## 1. monica_vault_list

**Monica Service**: None directly - uses `User->vaults()` Eloquent relationship

**Description**: List all vaults accessible to the authenticated user with metadata.

**AI Usage Hints**:

- First tool to call when starting a conversation
- LLM should remember vault IDs for subsequent operations
- Most users have 1-2 vaults (Personal, Work)

**MCP Parameter Mapping**:

| MCP Parameter | Monica Parameter | Type | Required | Default | Notes                   |
| ------------- | ---------------- | ---- | -------- | ------- | ----------------------- |
| None          | None             | -    | -        | -       | Uses authenticated user |

**Parameter Transformation Code**:

```php
// In VaultListTool::handle()
public function handle(array $arguments, User $user): MCPResult
{
    // No arguments needed - uses authenticated user
    $vaults = $user->vaults()
        ->with(['contacts' => function ($query) {
            $query->select('id', 'vault_id');
        }])
        ->get()
        ->map(function ($vault) {
            return [
                'id' => $vault->id,
                'name' => $vault->name,
                'description' => $vault->description,
                'contact_count' => $vault->contacts->count(),
                'created_at' => $vault->created_at->toIso8601String(),
            ];
        });

    return MCPResult::success(
        text: "Found {$vaults->count()} vault(s)",
        data: ['vaults' => $vaults->toArray()]
    );
}
```

**Response Structure**:

```json
{
  "content": [
    {
      "type": "text",
      "text": "Found 2 vaults:\n- Personal (15 contacts)\n- Work (8 contacts)"
    },
    {
      "type": "resource",
      "resource": {
        "uri": "monica://vaults",
        "mimeType": "application/json",
        "text": "{\"vaults\": [{\"id\": \"uuid-1\", \"name\": \"Personal\", \"contact_count\": 15}, {...}]}"
      }
    }
  ]
}
```

**Possible Errors**:

| Error Scenario     | MCP Error Code     | Recovery                      |
| ------------------ | ------------------ | ----------------------------- |
| User has no vaults | -32003 (Not Found) | Prompt to create vault via UI |
| Database error     | -32603 (Internal)  | Retry                         |

**Performance**:

- Database queries: 2 (vaults + contact count)
- Typical latency: 50-100ms
- Caching: Laravel query cache (5 minutes)

**LLM Usage Pattern**:

```
User: "Show me my vaults"

LLM calls: monica_vault_list

Response:
{
  "vaults": [
    {"id": "uuid-personal", "name": "Personal", "contact_count": 15},
    {"id": "uuid-work", "name": "Work", "contact_count": 8}
  ]
}

LLM stores in context:
✓ vault_ids = ["uuid-personal", "uuid-work"]
✓ default_vault = "uuid-personal"

User: "Add Emma Wilson to my work vault"

LLM calls: monica_contact_create
Arguments: {
  "vault_id": "uuid-work",   ← LLM provides this from memory
  "first_name": "Emma",
  "last_name": "Wilson"
}
```

---

## 2. monica_vault_get

**Monica Service**: `GetVaultInformation`

**Description**: Get detailed information about a specific vault including settings and statistics.

**AI Usage Hints**:

- Use when user asks about a specific vault
- Returns settings, statistics, recent activity

**MCP Parameter Mapping**:

| MCP Parameter | Monica Parameter | Type          | Required | Default | Notes                  |
| ------------- | ---------------- | ------------- | -------- | ------- | ---------------------- |
| vault_id      | vault_id         | string (UUID) | Yes      | -       | From monica_vault_list |

**Parameter Transformation Code**:

```php
// In VaultGetTool::handle()
public function handle(array $arguments, User $user): MCPResult
{
    $adapter = new MonicaServiceAdapter($user);

    // Validate vault access
    if (!$user->vaults()->where('vaults.id', $arguments['vault_id'])->exists()) {
        throw new MCPPermissionException('You do not have access to this vault');
    }

    $vault = Vault::with(['contacts', 'users'])
        ->findOrFail($arguments['vault_id']);

    $dto = VaultShowViewHelper::dto($vault, $user);

    return MCPResult::success(
        text: "Vault: {$vault->name} ({$dto['contact_count']} contacts)",
        data: $dto
    );
}
```

**Response Structure**:

```json
{
  "content": [
    {
      "type": "text",
      "text": "Vault: Personal\n15 contacts, 23 notes, 5 relationships"
    },
    {
      "type": "resource",
      "resource": {
        "uri": "monica://vault/uuid-123",
        "mimeType": "application/json",
        "text": "{\"id\": \"uuid-123\", \"name\": \"Personal\", \"contact_count\": 15, ...}"
      }
    }
  ]
}
```

**Possible Errors**:

| Error Scenario  | MCP Error Code      | Recovery                     |
| --------------- | ------------------- | ---------------------------- |
| Vault not found | -32003 (Not Found)  | Suggest monica_vault_list    |
| No permission   | -32002 (Permission) | User can't access this vault |

**Performance**:

- Database queries: 3-4 (vault + relationships + counts)
- Typical latency: 80-150ms

---

## Metadata Tools

---

## 3. monica_gender_list

**Monica Service**: None - static data from `GenderType` model

**Description**: List all available gender types for creating/updating contacts.

**AI Usage Hints**:

- Used when creating/updating contacts with gender field
- LLM can cache this data (rarely changes)
- Returns: Male, Female, Non-binary, etc.

**MCP Parameter Mapping**:

| MCP Parameter | Monica Parameter | Type | Required | Default | Notes       |
| ------------- | ---------------- | ---- | -------- | ------- | ----------- |
| None          | None             | -    | -        | -       | Static data |

**Parameter Transformation Code**:

```php
// In GenderListTool::handle()
public function handle(array $arguments, User $user): MCPResult
{
    $genders = GenderType::where('account_id', $user->account_id)
        ->orderBy('position')
        ->get()
        ->map(fn($g) => [
            'id' => $g->id,
            'name' => $g->name,
            'type' => $g->type, // 'male', 'female', 'other'
        ]);

    return MCPResult::success(
        text: "Available genders: " . $genders->pluck('name')->join(', '),
        data: ['genders' => $genders->toArray()]
    );
}
```

**Response Structure**:

```json
{
  "content": [
    {
      "type": "text",
      "text": "Available genders: Male, Female, Non-binary, Prefer not to say"
    },
    {
      "type": "resource",
      "resource": {
        "uri": "monica://metadata/genders",
        "mimeType": "application/json",
        "text": "{\"genders\": [{\"id\": 1, \"name\": \"Male\", \"type\": \"male\"}, ...]}"
      }
    }
  ]
}
```

**Performance**:

- Database queries: 1
- Typical latency: 20-30ms
- LLM can cache: Yes (rarely changes)

**LLM Usage Pattern**:

```
User: "Add John as male contact"

LLM reasoning:
- Need to create contact with gender
- Call monica_gender_list to get valid gender IDs (if not cached)
- Find "Male" → id = 1
- Call monica_contact_create with gender_id = 1
```

---

## 4. monica_pronoun_list

**Monica Service**: None - static data from `Pronoun` model

**Description**: List all available pronouns for contacts.

**AI Usage Hints**:

- Used when creating/updating contacts with pronoun preference
- Returns: he/him, she/her, they/them, etc.

**MCP Parameter Mapping**:

| MCP Parameter | Monica Parameter | Type | Required | Default | Notes       |
| ------------- | ---------------- | ---- | -------- | ------- | ----------- |
| None          | None             | -    | -        | -       | Static data |

**Parameter Transformation Code**:

```php
// In PronounListTool::handle()
public function handle(array $arguments, User $user): MCPResult
{
    $pronouns = Pronoun::where('account_id', $user->account_id)
        ->orderBy('name')
        ->get()
        ->map(fn($p) => [
            'id' => $p->id,
            'name' => $p->name, // "he/him", "she/her", etc.
        ]);

    return MCPResult::success(
        text: "Available pronouns: " . $pronouns->pluck('name')->join(', '),
        data: ['pronouns' => $pronouns->toArray()]
    );
}
```

**Response Structure**:

```json
{
  "content": [
    {
      "type": "text",
      "text": "Available pronouns: he/him, she/her, they/them"
    },
    {
      "type": "resource",
      "resource": {
        "uri": "monica://metadata/pronouns",
        "mimeType": "application/json",
        "text": "{\"pronouns\": [{\"id\": 1, \"name\": \"he/him\"}, ...]}"
      }
    }
  ]
}
```

**Performance**:

- Database queries: 1
- Typical latency: 20-30ms
- LLM can cache: Yes

---

## 5. monica_group_type_list

**Monica Service**: None - static data from `GroupType` model

**Description**: List all available group types (Family, Friends, Work, etc.).

**AI Usage Hints**:

- Used when creating groups
- Returns: Family, Friends, Work, Hobby, etc.

**MCP Parameter Mapping**:

| MCP Parameter | Monica Parameter | Type | Required | Default | Notes                   |
| ------------- | ---------------- | ---- | -------- | ------- | ----------------------- |
| None          | None             | -    | -        | -       | Static data per account |

**Parameter Transformation Code**:

```php
// In GroupTypeListTool::handle()
public function handle(array $arguments, User $user): MCPResult
{
    $types = GroupType::where('account_id', $user->account_id)
        ->orderBy('position')
        ->get()
        ->map(fn($t) => [
            'id' => $t->id,
            'name' => $t->name,
        ]);

    return MCPResult::success(
        text: "Available group types: " . $types->pluck('name')->join(', '),
        data: ['group_types' => $types->toArray()]
    );
}
```

**Response Structure**:

```json
{
  "content": [
    {
      "type": "text",
      "text": "Available group types: Family, Friends, Work, Hobby"
    },
    {
      "type": "resource",
      "resource": {
        "uri": "monica://metadata/group_types",
        "mimeType": "application/json",
        "text": "{\"group_types\": [{\"id\": 1, \"name\": \"Family\"}, ...]}"
      }
    }
  ]
}
```

**Performance**:

- Database queries: 1
- Typical latency: 20-30ms
- LLM can cache: Yes

**LLM Usage Pattern**:

```
User: "Create a family group called 'Immediate Family'"

LLM reasoning:
- Need group_type_id for "Family"
- Call monica_group_type_list (or use cached)
- Find "Family" → id = 1
- Call monica_group_create with type_id = 1, name = "Immediate Family"
```

---

## 6. monica_gift_occasion_list

**Monica Service**: None - static data from `GiftOccasion` model

**Description**: List all gift occasions (Birthday, Christmas, Anniversary, etc.).

**AI Usage Hints**:

- Used when creating gift ideas or marking gifts
- Returns: Birthday, Christmas, Anniversary, Just because, etc.

**MCP Parameter Mapping**:

| MCP Parameter | Monica Parameter | Type | Required | Default | Notes                   |
| ------------- | ---------------- | ---- | -------- | ------- | ----------------------- |
| None          | None             | -    | -        | -       | Static data per account |

**Parameter Transformation Code**:

```php
// In GiftOccasionListTool::handle()
public function handle(array $arguments, User $user): MCPResult
{
    $occasions = GiftOccasion::where('account_id', $user->account_id)
        ->orderBy('position')
        ->get()
        ->map(fn($o) => [
            'id' => $o->id,
            'label' => $o->label,
        ]);

    return MCPResult::success(
        text: "Gift occasions: " . $occasions->pluck('label')->join(', '),
        data: ['occasions' => $occasions->toArray()]
    );
}
```

**Response Structure**:

```json
{
  "content": [
    {
      "type": "text",
      "text": "Gift occasions: Birthday, Christmas, Anniversary, Just because"
    },
    {
      "type": "resource",
      "resource": {
        "uri": "monica://metadata/gift_occasions",
        "mimeType": "application/json",
        "text": "{\"occasions\": [{\"id\": 1, \"label\": \"Birthday\"}, ...]}"
      }
    }
  ]
}
```

**Performance**:

- Database queries: 1
- Typical latency: 20-30ms
- LLM can cache: Yes

**LLM Usage Pattern**:

```
User: "Add birthday gift idea for Emma: coffee maker"

LLM reasoning:
- Need gift_occasion_id for "Birthday"
- Call monica_gift_occasion_list (or use cached)
- Find "Birthday" → id = 1
- Need Emma's contact_id (from previous conversation or search)
- Call monica_gift_create with occasion_id = 1, contact_id = "uuid-emma", name = "coffee maker"
```

---

## Summary

### Tool Count: 6 (down from 20 in v2.0)

**Vault Tools (2)**:

- monica_vault_list
- monica_vault_get

**Metadata Tools (4)**:

- monica_gender_list
- monica_pronoun_list
- monica_group_type_list
- monica_gift_occasion_list

### Design Philosophy (v3.0 Stateless)

1. **LLM Maintains Context**: The LLM remembers vault IDs, contact IDs, and metadata from previous responses
2. **No Redis Caching**: Removed complex caching logic; rely on Laravel's query cache
3. **Simple Data Retrieval**: Each tool is a straightforward query with no side effects
4. **Cache-Friendly**: Metadata rarely changes, LLM can cache responses
5. **Explicit Requirements**: All tools require explicit parameters (no context inference)

### Removed Complexity

**From v2.0**:

- ❌ Redis operations (HGETALL, LRANGE, SETEX)
- ❌ Context updates after operations
- ❌ Entity resolution logic
- ❌ Ambiguity detection
- ❌ Operation history tracking
- ❌ Undo/redo logic
- ❌ TTL management
- ❌ Concurrency locking

**Result**: 75% less code, 100% of the value.

---

**Document History**:

- v1.0: 20 tools with context management (stateful)
- v2.0: 6 tools, stateless design, LLM-managed context

**Related Documents**:

- `HIGH_LEVEL_DESIGN.md` - Architecture overview
- `TOOL_SCHEMAS_PART3_VAULT_METADATA.md` - JSON schemas for these 6 tools
- `TOOL_IMPLEMENTATION_GUIDE.md` - Code patterns
