# Vault & Metadata MCP Tool Schemas

**Part 3 of Monica MCP Tool Schema Documentation (v3.0 - Stateless)**

This document provides complete JSON Schema definitions for 6 Vault & Metadata tools in the Monica MCP server. These tools enable AI assistants to access vault information and system metadata without maintaining state.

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

## Vault Management Tools

---

## 1. monica_vault_list

**Tool Name**: `monica_vault_list`

**Description**: List all vaults accessible to the authenticated user. The LLM should remember vault IDs from this response for use in subsequent contact operations.

**Required OAuth Scopes**: `monica:vaults:read`

**JSON Schema**:

```json
{
  "name": "monica_vault_list",
  "description": "List all vaults accessible to the authenticated user with metadata (contact counts, creation dates). The LLM should cache vault IDs for future operations.",
  "inputSchema": {
    "type": "object",
    "properties": {},
    "required": [],
    "additionalProperties": false
  }
}
```

**Example Request**:

```json
{
  "jsonrpc": "2.0",
  "id": 1,
  "method": "tools/call",
  "params": {
    "name": "monica_vault_list",
    "arguments": {}
  }
}
```

**Example Response**:

```json
{
  "jsonrpc": "2.0",
  "id": 1,
  "result": {
    "content": [
      {
        "type": "text",
        "text": "Found 2 vaults:\n\n**Personal** (15 contacts)\n- Created: 2024-01-15\n\n**Work** (8 contacts)\n- Created: 2024-02-01"
      },
      {
        "type": "resource",
        "resource": {
          "uri": "monica://vaults",
          "mimeType": "application/json",
          "text": "{\"vaults\": [{\"id\": \"9d285c52-1234-5678-90ab-cdef12345678\", \"name\": \"Personal\", \"description\": \"My personal contacts\", \"contact_count\": 15, \"created_at\": \"2024-01-15T10:00:00Z\"}, {\"id\": \"9d285c52-abcd-5678-90ab-cdef12345679\", \"name\": \"Work\", \"description\": \"Work relationships\", \"contact_count\": 8, \"created_at\": \"2024-02-01T08:30:00Z\"}]}"
        }
      }
    ]
  }
}
```

**LLM Usage Notes**:

- First tool to call in new conversations
- Cache vault IDs for subsequent operations
- Most users have 1-2 vaults (default: "Personal")
- Always provide vault_id in contact operations

---

## 2. monica_vault_get

**Tool Name**: `monica_vault_get`

**Description**: Get detailed information about a specific vault including settings, statistics, and recent activity.

**Required OAuth Scopes**: `monica:vaults:read`

**JSON Schema**:

```json
{
  "name": "monica_vault_get",
  "description": "Get detailed information about a specific vault including contact count, note count, settings, and recent activity.",
  "inputSchema": {
    "type": "object",
    "properties": {
      "vault_id": {
        "type": "string",
        "format": "uuid",
        "description": "Vault UUID (from monica_vault_list response). Required."
      }
    },
    "required": ["vault_id"],
    "additionalProperties": false
  }
}
```

**Example Request**:

```json
{
  "jsonrpc": "2.0",
  "id": 2,
  "method": "tools/call",
  "params": {
    "name": "monica_vault_get",
    "arguments": {
      "vault_id": "9d285c52-1234-5678-90ab-cdef12345678"
    }
  }
}
```

**Example Response**:

```json
{
  "jsonrpc": "2.0",
  "id": 2,
  "result": {
    "content": [
      {
        "type": "text",
        "text": "Vault: Personal\n\nStatistics:\n- 15 contacts\n- 23 notes\n- 5 relationships\n- 12 reminders\n\nCreated: 2024-01-15"
      },
      {
        "type": "resource",
        "resource": {
          "uri": "monica://vault/9d285c52-1234-5678-90ab-cdef12345678",
          "mimeType": "application/json",
          "text": "{\"id\": \"9d285c52-1234-5678-90ab-cdef12345678\", \"name\": \"Personal\", \"description\": \"My personal contacts\", \"contact_count\": 15, \"note_count\": 23, \"relationship_count\": 5, \"reminder_count\": 12, \"created_at\": \"2024-01-15T10:00:00Z\"}"
        }
      }
    ]
  }
}
```

**Possible Errors**:

- **-32003** (Not Found): Vault does not exist
- **-32002** (Permission Denied): User doesn't have access to this vault

---

## Metadata Tools

Metadata tools provide lists of system-defined types (genders, pronouns, group types, etc.) that are used when creating or updating entities. The LLM can cache these responses as they rarely change.

---

## 3. monica_gender_list

**Tool Name**: `monica_gender_list`

**Description**: List all available gender types for creating/updating contacts. The LLM can cache this data.

**Required OAuth Scopes**: `monica:metadata:read`

**JSON Schema**:

```json
{
  "name": "monica_gender_list",
  "description": "List all available gender types (Male, Female, Non-binary, etc.) with their IDs. Use these IDs when creating or updating contacts with gender information. This data rarely changes and can be cached by the LLM.",
  "inputSchema": {
    "type": "object",
    "properties": {},
    "required": [],
    "additionalProperties": false
  }
}
```

**Example Request**:

```json
{
  "jsonrpc": "2.0",
  "id": 3,
  "method": "tools/call",
  "params": {
    "name": "monica_gender_list",
    "arguments": {}
  }
}
```

**Example Response**:

```json
{
  "jsonrpc": "2.0",
  "id": 3,
  "result": {
    "content": [
      {
        "type": "text",
        "text": "Available genders:\n- Male (id: 1)\n- Female (id: 2)\n- Non-binary (id: 3)\n- Prefer not to say (id: 4)"
      },
      {
        "type": "resource",
        "resource": {
          "uri": "monica://metadata/genders",
          "mimeType": "application/json",
          "text": "{\"genders\": [{\"id\": 1, \"name\": \"Male\", \"type\": \"male\"}, {\"id\": 2, \"name\": \"Female\", \"type\": \"female\"}, {\"id\": 3, \"name\": \"Non-binary\", \"type\": \"other\"}, {\"id\": 4, \"name\": \"Prefer not to say\", \"type\": \"other\"}]}"
        }
      }
    ]
  }
}
```

**LLM Usage Notes**:

- Cache this data (rarely changes)
- When user says "add John as male contact", map "male" → id: 1
- Use gender_id in monica_contact_create/update

---

## 4. monica_pronoun_list

**Tool Name**: `monica_pronoun_list`

**Description**: List all available pronoun options for contacts. The LLM can cache this data.

**Required OAuth Scopes**: `monica:metadata:read`

**JSON Schema**:

```json
{
  "name": "monica_pronoun_list",
  "description": "List all available pronouns (he/him, she/her, they/them, etc.) with their IDs. Use these IDs when creating or updating contacts with pronoun preferences. This data rarely changes and can be cached by the LLM.",
  "inputSchema": {
    "type": "object",
    "properties": {},
    "required": [],
    "additionalProperties": false
  }
}
```

**Example Request**:

```json
{
  "jsonrpc": "2.0",
  "id": 4,
  "method": "tools/call",
  "params": {
    "name": "monica_pronoun_list",
    "arguments": {}
  }
}
```

**Example Response**:

```json
{
  "jsonrpc": "2.0",
  "id": 4,
  "result": {
    "content": [
      {
        "type": "text",
        "text": "Available pronouns:\n- he/him (id: 1)\n- she/her (id: 2)\n- they/them (id: 3)\n- ze/zir (id: 4)\n- Other (id: 5)"
      },
      {
        "type": "resource",
        "resource": {
          "uri": "monica://metadata/pronouns",
          "mimeType": "application/json",
          "text": "{\"pronouns\": [{\"id\": 1, \"name\": \"he/him\"}, {\"id\": 2, \"name\": \"she/her\"}, {\"id\": 3, \"name\": \"they/them\"}, {\"id\": 4, \"name\": \"ze/zir\"}, {\"id\": 5, \"name\": \"Other\"}]}"
        }
      }
    ]
  }
}
```

**LLM Usage Notes**:

- Cache this data (rarely changes)
- When user specifies pronouns, map to ID
- Use pronoun_id in monica_contact_create/update

---

## 5. monica_group_type_list

**Tool Name**: `monica_group_type_list`

**Description**: List all available group types (Family, Friends, Work, etc.). The LLM can cache this data.

**Required OAuth Scopes**: `monica:metadata:read`

**JSON Schema**:

```json
{
  "name": "monica_group_type_list",
  "description": "List all available group types (Family, Friends, Work, Hobby, etc.) with their IDs. Use these IDs when creating groups. This data rarely changes and can be cached by the LLM.",
  "inputSchema": {
    "type": "object",
    "properties": {},
    "required": [],
    "additionalProperties": false
  }
}
```

**Example Request**:

```json
{
  "jsonrpc": "2.0",
  "id": 5,
  "method": "tools/call",
  "params": {
    "name": "monica_group_type_list",
    "arguments": {}
  }
}
```

**Example Response**:

```json
{
  "jsonrpc": "2.0",
  "id": 5,
  "result": {
    "content": [
      {
        "type": "text",
        "text": "Available group types:\n- Family (id: 1)\n- Friends (id: 2)\n- Work (id: 3)\n- Hobby (id: 4)\n- Other (id: 5)"
      },
      {
        "type": "resource",
        "resource": {
          "uri": "monica://metadata/group_types",
          "mimeType": "application/json",
          "text": "{\"group_types\": [{\"id\": 1, \"name\": \"Family\", \"position\": 1}, {\"id\": 2, \"name\": \"Friends\", \"position\": 2}, {\"id\": 3, \"name\": \"Work\", \"position\": 3}, {\"id\": 4, \"name\": \"Hobby\", \"position\": 4}, {\"id\": 5, \"name\": \"Other\", \"position\": 5}]}"
        }
      }
    ]
  }
}
```

**LLM Usage Notes**:

- Cache this data (rarely changes)
- When user says "create family group", map "family" → id: 1
- Use group_type_id in monica_group_create

---

## 6. monica_gift_occasion_list

**Tool Name**: `monica_gift_occasion_list`

**Description**: List all gift occasions (Birthday, Christmas, Anniversary, etc.). The LLM can cache this data.

**Required OAuth Scopes**: `monica:metadata:read`

**JSON Schema**:

```json
{
  "name": "monica_gift_occasion_list",
  "description": "List all gift occasions (Birthday, Christmas, Anniversary, Just because, etc.) with their IDs. Use these IDs when creating gift ideas or marking gifts. This data rarely changes and can be cached by the LLM.",
  "inputSchema": {
    "type": "object",
    "properties": {},
    "required": [],
    "additionalProperties": false
  }
}
```

**Example Request**:

```json
{
  "jsonrpc": "2.0",
  "id": 6,
  "method": "tools/call",
  "params": {
    "name": "monica_gift_occasion_list",
    "arguments": {}
  }
}
```

**Example Response**:

```json
{
  "jsonrpc": "2.0",
  "id": 6,
  "result": {
    "content": [
      {
        "type": "text",
        "text": "Gift occasions:\n- Birthday (id: 1)\n- Christmas (id: 2)\n- Anniversary (id: 3)\n- Wedding (id: 4)\n- Just because (id: 5)"
      },
      {
        "type": "resource",
        "resource": {
          "uri": "monica://metadata/gift_occasions",
          "mimeType": "application/json",
          "text": "{\"occasions\": [{\"id\": 1, \"label\": \"Birthday\", \"position\": 1}, {\"id\": 2, \"label\": \"Christmas\", \"position\": 2}, {\"id\": 3, \"label\": \"Anniversary\", \"position\": 3}, {\"id\": 4, \"label\": \"Wedding\", \"position\": 4}, {\"id\": 5, \"label\": \"Just because\", \"position\": 5}]}"
        }
      }
    ]
  }
}
```

**LLM Usage Notes**:

- Cache this data (rarely changes)
- When user mentions gift occasion, map to ID
- Use gift_occasion_id in monica_gift_create

---

## Summary

### Tool Count: 6 (down from 20 in v2.0)

**Vault Tools (2)**:

- monica_vault_list - No parameters, returns all accessible vaults
- monica_vault_get - Requires vault_id

**Metadata Tools (4)**:

- monica_gender_list - No parameters, cacheable
- monica_pronoun_list - No parameters, cacheable
- monica_group_type_list - No parameters, cacheable
- monica_gift_occasion_list - No parameters, cacheable

### Design Philosophy (v3.0 Stateless)

1. **Simple Schemas**: No complex nested objects or conditional logic
2. **LLM Caching**: Metadata tools return data the LLM can cache
3. **Explicit Parameters**: All required data must be provided (no context inference)
4. **No Side Effects**: These tools only read data, never modify state
5. **Standard Responses**: Consistent text + resource format

### Removed from v2.0

**Context Tools (8 schemas removed)**:

- monica_context_get
- monica_context_resolve_entity
- monica_context_recent_contacts
- monica_context_clear
- monica_operation_history
- monica_operation_undo
- monica_operation_redo
- monica_context_disambiguate

**Vault Tools (2 schemas removed)**:

- monica_vault_create
- monica_vault_switch

**Metadata Tools (4 schemas removed)**:

- monica_gift_state_list
- monica_call_reason_list
- monica_address_type_list
- monica_contact_information_type_list

**Total Reduction**: 14 tools removed (70% less complexity)

---

**Document History**:

- v1.0: 20 tool schemas with context management
- v2.0: 6 tool schemas, stateless design

**Related Documents**:

- `TOOL_SERVICE_MAPPING_PART3_VAULT_METADATA.md` - Service mappings for these tools
- `HIGH_LEVEL_DESIGN.md` - Architecture overview (v3.0 stateless)
