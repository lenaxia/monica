# Contact Management MCP Tool Schemas

**Part 1 of Monica MCP Tool Schema Documentation**

This document provides complete JSON Schema definitions for all 12 Contact Management tools in the Monica MCP server, following the MCP specification and JSON Schema Draft 2020-12.

## Table of Contents

1. [monica_contact_create](#1-monica_contact_create)
2. [monica_contact_update](#2-monica_contact_update)
3. [monica_contact_delete](#3-monica_contact_delete)
4. [monica_contact_get](#4-monica_contact_get)
5. [monica_contact_list](#5-monica_contact_list)
6. [monica_contact_search](#6-monica_contact_search)
7. [monica_contact_favorite_toggle](#7-monica_contact_favorite_toggle)
8. [monica_contact_avatar_update](#8-monica_contact_avatar_update)
9. [monica_contact_information_add](#9-monica_contact_information_add)
10. [monica_contact_information_update](#10-monica_contact_information_update)
11. [monica_contact_information_delete](#11-monica_contact_information_delete)
12. [monica_contact_address_add](#12-monica_contact_address_add)

---

## 1. monica_contact_create

**Tool Name**: `monica_contact_create`

**Description**: Create a new contact in Monica. You can optionally include email, phone, and other details during creation.

**JSON Schema**:

```json
{
  "name": "monica_contact_create",
  "description": "Create a new contact in a vault with basic information",
  "inputSchema": {
    "type": "object",
    "properties": {
      "vault_id": {
        "type": "string",
        "format": "uuid",
        "description": "UUID of the vault to create contact in. Use monica_vault_list to get available vaults."
      },
      "first_name": {
        "type": "string",
        "minLength": 1,
        "maxLength": 255,
        "description": "Contact's first name (required)"
      },
      "last_name": {
        "type": "string",
        "maxLength": 255,
        "description": "Contact's last name (optional)"
      },
      "middle_name": {
        "type": "string",
        "maxLength": 255,
        "description": "Contact's middle name (optional)"
      },
      "nickname": {
        "type": "string",
        "maxLength": 255,
        "description": "Contact's nickname or preferred name (optional)"
      },
      "email": {
        "type": "string",
        "format": "email",
        "description": "Primary email address (optional, can be added later with monica_contact_information_add)"
      },
      "phone": {
        "type": "string",
        "description": "Primary phone number (optional, can be added later)"
      },
      "gender_id": {
        "type": "string",
        "format": "uuid",
        "description": "Gender UUID from monica_gender_list (optional)"
      },
      "pronoun_id": {
        "type": "string",
        "format": "uuid",
        "description": "Pronoun UUID from monica_pronoun_list (optional)"
      }
    },
    "required": ["vault_id", "first_name"]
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
    "name": "monica_contact_create",
    "arguments": {
      "vault_id": "9c8e7d6f-5a4b-3c2d-1e0f-9a8b7c6d5e4f",
      "first_name": "Emma",
      "last_name": "Thompson",
      "email": "emma@example.com"
    }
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
        "text": "Created contact: Emma Thompson\n\nID: 1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d\nEmail: emma@example.com"
      }
    ],
    "_meta": {
      "entity_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "entity_type": "contact",
      "operation_id": "op-create-contact-001",
      "undoable": true
    }
  }
}
```

**AI Usage Hints**:

- When user says "add a contact named X", use this tool
- If user provides email/phone, include in creation (more efficient than adding separately)
- If gender/pronouns mentioned, look them up first with monica_gender_list/monica_pronoun_list
- Contact becomes "recent contact" for context-aware operations
- Newly created contacts are automatically set as "active" in the vault

---

## 2. monica_contact_update

**Tool Name**: `monica_contact_update`

**Description**: Update an existing contact's basic information like name, email, gender, or pronouns.

**JSON Schema**:

```json
{
  "name": "monica_contact_update",
  "description": "Update an existing contact's basic information",
  "inputSchema": {
    "type": "object",
    "properties": {
      "contact_id": {
        "type": "string",
        "format": "uuid",
        "description": "UUID of the contact to update. Use monica_contact_list or monica_contact_search to find contacts."
      },
      "first_name": {
        "type": "string",
        "minLength": 1,
        "maxLength": 255,
        "description": "New first name (optional, only include if changing)"
      },
      "last_name": {
        "type": "string",
        "maxLength": 255,
        "description": "New last name (optional, only include if changing)"
      },
      "middle_name": {
        "type": "string",
        "maxLength": 255,
        "description": "New middle name (optional, only include if changing)"
      },
      "nickname": {
        "type": "string",
        "maxLength": 255,
        "description": "New nickname (optional, only include if changing)"
      },
      "gender_id": {
        "type": "string",
        "format": "uuid",
        "description": "New gender UUID from monica_gender_list (optional)"
      },
      "pronoun_id": {
        "type": "string",
        "format": "uuid",
        "description": "New pronoun UUID from monica_pronoun_list (optional)"
      }
    },
    "required": ["contact_id"]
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
    "name": "monica_contact_update",
    "arguments": {
      "contact_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "last_name": "Thompson-Smith",
      "nickname": "Em"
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
        "text": "Updated contact: Emma Thompson-Smith\n\nID: 1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d\nNickname: Em"
      }
    ],
    "_meta": {
      "entity_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "entity_type": "contact",
      "operation_id": "op-update-contact-002",
      "undoable": true
    }
  }
}
```

**AI Usage Hints**:

- Only include fields that are actually changing (partial updates supported)
- To update email/phone, use monica_contact_information_update instead
- If user says "update Emma's last name", search for Emma first if contact_id unknown
- Changes are logged in contact's activity feed
- Supports undo operation via operation_id

---

## 3. monica_contact_delete

**Tool Name**: `monica_contact_delete`

**Description**: Permanently delete a contact and all associated data from Monica. This action is irreversible.

**JSON Schema**:

```json
{
  "name": "monica_contact_delete",
  "description": "Permanently delete a contact from the vault",
  "inputSchema": {
    "type": "object",
    "properties": {
      "contact_id": {
        "type": "string",
        "format": "uuid",
        "description": "UUID of the contact to delete. Use monica_contact_list or monica_contact_search to find contacts."
      },
      "confirm": {
        "type": "boolean",
        "description": "Must be true to confirm deletion. Prevents accidental deletions."
      }
    },
    "required": ["contact_id", "confirm"]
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
    "name": "monica_contact_delete",
    "arguments": {
      "contact_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "confirm": true
    }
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
        "text": "Deleted contact: Emma Thompson-Smith\n\nID: 1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d\n\nAll associated data (notes, activities, relationships) has been permanently removed."
      }
    ],
    "_meta": {
      "entity_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "entity_type": "contact",
      "operation_id": "op-delete-contact-003",
      "undoable": false
    }
  }
}
```

**AI Usage Hints**:

- ALWAYS confirm with user before deleting ("Are you sure you want to delete X?")
- The confirm parameter prevents accidental deletions in automated workflows
- Deletion is permanent and cannot be undone (undoable: false in metadata)
- All related data is cascade-deleted: notes, activities, addresses, relationships
- Consider suggesting "archive" feature instead if available in future

---

## 4. monica_contact_get

**Tool Name**: `monica_contact_get`

**Description**: Retrieve detailed information about a specific contact including all fields, contact information, and metadata.

**JSON Schema**:

```json
{
  "name": "monica_contact_get",
  "description": "Get detailed information about a specific contact",
  "inputSchema": {
    "type": "object",
    "properties": {
      "contact_id": {
        "type": "string",
        "format": "uuid",
        "description": "UUID of the contact to retrieve. Use monica_contact_list or monica_contact_search to find contacts."
      },
      "include_relationships": {
        "type": "boolean",
        "description": "Include relationship information (family, friends, etc.) in response (default: false)"
      },
      "include_notes": {
        "type": "boolean",
        "description": "Include recent notes in response (default: false)"
      },
      "include_activities": {
        "type": "boolean",
        "description": "Include recent activities in response (default: false)"
      }
    },
    "required": ["contact_id"]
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
    "name": "monica_contact_get",
    "arguments": {
      "contact_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "include_relationships": true
    }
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
        "text": "Contact Details: Emma Thompson-Smith\n\nID: 1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d\nNickname: Em\nEmail: emma@example.com\nPhone: +1-555-0123\nGender: Female\nPronouns: she/her\n\nRelationships:\n- John Smith (Spouse)\n- Sarah Thompson (Sister)"
      }
    ],
    "_meta": {
      "entity_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "entity_type": "contact",
      "last_updated": "2026-02-08T10:30:00Z"
    }
  }
}
```

**AI Usage Hints**:

- Use this when user asks "tell me about X" or "show me X's details"
- Include optional flags when user asks for relationships, notes, or activities
- Response contains all contact information types (emails, phones, addresses)
- Use this to verify contact exists before performing updates
- Good for confirming details before deletion

---

## 5. monica_contact_list

**Tool Name**: `monica_contact_list`

**Description**: List all contacts in a vault with pagination support. Useful for browsing contacts or finding a specific contact.

**JSON Schema**:

```json
{
  "name": "monica_contact_list",
  "description": "List all contacts in a vault with pagination",
  "inputSchema": {
    "type": "object",
    "properties": {
      "vault_id": {
        "type": "string",
        "format": "uuid",
        "description": "UUID of the vault to list contacts from. Use monica_vault_list to get available vaults."
      },
      "page": {
        "type": "integer",
        "minimum": 1,
        "description": "Page number for pagination (default: 1)"
      },
      "per_page": {
        "type": "integer",
        "minimum": 1,
        "maximum": 100,
        "description": "Number of contacts per page (default: 25, max: 100)"
      },
      "sort_by": {
        "type": "string",
        "enum": ["first_name", "last_name", "created_at", "updated_at"],
        "description": "Field to sort by (default: first_name)"
      },
      "sort_order": {
        "type": "string",
        "enum": ["asc", "desc"],
        "description": "Sort order (default: asc)"
      },
      "favorites_only": {
        "type": "boolean",
        "description": "Only return favorite contacts (default: false)"
      }
    },
    "required": ["vault_id"]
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
    "name": "monica_contact_list",
    "arguments": {
      "vault_id": "9c8e7d6f-5a4b-3c2d-1e0f-9a8b7c6d5e4f",
      "per_page": 10,
      "sort_by": "last_name"
    }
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
        "text": "Contacts in Vault (Page 1 of 3):\n\n1. Emma Thompson-Smith (emma@example.com)\n   ID: 1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d\n\n2. John Anderson (john@example.com)\n   ID: 2b3c4d5e-6f7a-8b9c-0d1e-2f3a4b5c6d7e\n\n... 8 more contacts\n\nTotal: 27 contacts"
      }
    ],
    "_meta": {
      "pagination": {
        "current_page": 1,
        "total_pages": 3,
        "per_page": 10,
        "total_count": 27
      }
    }
  }
}
```

**AI Usage Hints**:

- Use this when user says "show me all my contacts" or "list contacts"
- Default per_page is 25, increase to 100 if user wants to see more
- Use favorites_only when user asks "show my favorite contacts"
- If user asks for a specific contact, use monica_contact_search instead (more efficient)
- Pagination helps with large contact lists

---

## 6. monica_contact_search

**Tool Name**: `monica_contact_search`

**Description**: Search contacts by name, email, phone, or other criteria. More efficient than listing all contacts.

**JSON Schema**:

```json
{
  "name": "monica_contact_search",
  "description": "Search for contacts by name, email, phone, or other criteria",
  "inputSchema": {
    "type": "object",
    "properties": {
      "vault_id": {
        "type": "string",
        "format": "uuid",
        "description": "UUID of the vault to search in. Use monica_vault_list to get available vaults."
      },
      "query": {
        "type": "string",
        "minLength": 1,
        "description": "Search query string. Searches across first name, last name, nickname, email, and phone."
      },
      "search_fields": {
        "type": "array",
        "items": {
          "type": "string",
          "enum": ["first_name", "last_name", "nickname", "email", "phone"]
        },
        "description": "Specific fields to search in (optional, defaults to all fields)"
      },
      "limit": {
        "type": "integer",
        "minimum": 1,
        "maximum": 50,
        "description": "Maximum number of results to return (default: 10, max: 50)"
      }
    },
    "required": ["vault_id", "query"]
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
    "name": "monica_contact_search",
    "arguments": {
      "vault_id": "9c8e7d6f-5a4b-3c2d-1e0f-9a8b7c6d5e4f",
      "query": "emma",
      "limit": 5
    }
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
        "text": "Found 2 contacts matching 'emma':\n\n1. Emma Thompson-Smith (emma@example.com)\n   ID: 1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d\n   Matched: first_name, email\n\n2. Emma Johnson\n   ID: 3c4d5e6f-7a8b-9c0d-1e2f-3a4b5c6d7e8f\n   Matched: first_name"
      }
    ],
    "_meta": {
      "search_query": "emma",
      "result_count": 2,
      "search_time_ms": 45
    }
  }
}
```

**AI Usage Hints**:

- Use this when user mentions a specific name or email to find
- Much more efficient than monica_contact_list for finding specific contacts
- Query is case-insensitive and supports partial matches
- If multiple results, ask user to clarify which contact they meant
- Use search_fields to narrow search if user specifies (e.g., "find email with emma")
- Results are ranked by relevance (exact matches first)

---

## 7. monica_contact_favorite_toggle

**Tool Name**: `monica_contact_favorite_toggle`

**Description**: Add or remove a contact from favorites. Favorite contacts appear at the top of lists and in special views.

**JSON Schema**:

```json
{
  "name": "monica_contact_favorite_toggle",
  "description": "Toggle a contact's favorite status",
  "inputSchema": {
    "type": "object",
    "properties": {
      "contact_id": {
        "type": "string",
        "format": "uuid",
        "description": "UUID of the contact to favorite/unfavorite. Use monica_contact_list or monica_contact_search to find contacts."
      },
      "is_favorite": {
        "type": "boolean",
        "description": "True to add to favorites, false to remove from favorites. If omitted, toggles current state."
      }
    },
    "required": ["contact_id"]
  }
}
```

**Example Request**:

```json
{
  "jsonrpc": "2.0",
  "id": 7,
  "method": "tools/call",
  "params": {
    "name": "monica_contact_favorite_toggle",
    "arguments": {
      "contact_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "is_favorite": true
    }
  }
}
```

**Example Response**:

```json
{
  "jsonrpc": "2.0",
  "id": 7,
  "result": {
    "content": [
      {
        "type": "text",
        "text": "Emma Thompson-Smith added to favorites\n\nID: 1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d\nFavorite: Yes"
      }
    ],
    "_meta": {
      "entity_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "entity_type": "contact",
      "is_favorite": true,
      "operation_id": "op-favorite-toggle-007",
      "undoable": true
    }
  }
}
```

**AI Usage Hints**:

- Use when user says "mark X as favorite" or "star contact X"
- If is_favorite omitted, it toggles (favorite → unfavorite, unfavorite → favorite)
- Favorite status helps with quick access and organization
- Can be undone via operation_id
- Use monica_contact_list with favorites_only=true to see all favorites

---

## 8. monica_contact_avatar_update

**Tool Name**: `monica_contact_avatar_update`

**Description**: Update a contact's avatar/profile picture. Supports uploading new images or removing existing avatars.

**JSON Schema**:

```json
{
  "name": "monica_contact_avatar_update",
  "description": "Update or remove a contact's avatar/profile picture",
  "inputSchema": {
    "type": "object",
    "properties": {
      "contact_id": {
        "type": "string",
        "format": "uuid",
        "description": "UUID of the contact to update avatar for. Use monica_contact_list or monica_contact_search to find contacts."
      },
      "avatar_url": {
        "type": "string",
        "format": "uri",
        "description": "URL of the new avatar image. Must be a valid image URL (JPEG, PNG, GIF). Omit to remove avatar."
      },
      "avatar_base64": {
        "type": "string",
        "description": "Base64-encoded image data. Alternative to avatar_url for uploading local images."
      },
      "remove_avatar": {
        "type": "boolean",
        "description": "Set to true to remove the existing avatar. Cannot be used with avatar_url or avatar_base64."
      }
    },
    "required": ["contact_id"]
  }
}
```

**Example Request** (with URL):

```json
{
  "jsonrpc": "2.0",
  "id": 8,
  "method": "tools/call",
  "params": {
    "name": "monica_contact_avatar_update",
    "arguments": {
      "contact_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "avatar_url": "https://example.com/avatars/emma.jpg"
    }
  }
}
```

**Example Request** (remove avatar):

```json
{
  "jsonrpc": "2.0",
  "id": 9,
  "method": "tools/call",
  "params": {
    "name": "monica_contact_avatar_update",
    "arguments": {
      "contact_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "remove_avatar": true
    }
  }
}
```

**Example Response**:

```json
{
  "jsonrpc": "2.0",
  "id": 8,
  "result": {
    "content": [
      {
        "type": "text",
        "text": "Updated avatar for: Emma Thompson-Smith\n\nID: 1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d\nAvatar URL: https://example.com/avatars/emma.jpg"
      }
    ],
    "_meta": {
      "entity_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "entity_type": "contact",
      "operation_id": "op-avatar-update-008",
      "undoable": true
    }
  }
}
```

**AI Usage Hints**:

- Use when user wants to "add a photo" or "update profile picture"
- Prefer avatar_url when user provides a URL
- Use avatar_base64 when user uploads a local file (requires encoding)
- remove_avatar=true is mutually exclusive with other parameters
- Monica may resize/crop images to standard dimensions
- Supported formats: JPEG, PNG, GIF (check server config for size limits)

---

## 9. monica_contact_information_add

**Tool Name**: `monica_contact_information_add`

**Description**: Add contact information like email addresses, phone numbers, social media profiles, or custom fields to a contact.

**JSON Schema**:

```json
{
  "name": "monica_contact_information_add",
  "description": "Add contact information (email, phone, social, custom) to a contact",
  "inputSchema": {
    "type": "object",
    "properties": {
      "contact_id": {
        "type": "string",
        "format": "uuid",
        "description": "UUID of the contact to add information to. Use monica_contact_list or monica_contact_search to find contacts."
      },
      "type": {
        "type": "string",
        "enum": ["email", "phone", "address", "social", "url", "custom"],
        "description": "Type of contact information to add"
      },
      "value": {
        "type": "string",
        "minLength": 1,
        "description": "The actual contact information value (email address, phone number, URL, etc.)"
      },
      "label": {
        "type": "string",
        "enum": ["personal", "work", "home", "mobile", "other"],
        "description": "Label/category for this information (optional, defaults to 'personal')"
      },
      "custom_label": {
        "type": "string",
        "maxLength": 100,
        "description": "Custom label if label='other' or type='custom'"
      },
      "is_primary": {
        "type": "boolean",
        "description": "Mark as primary/default for this type (default: false)"
      }
    },
    "required": ["contact_id", "type", "value"]
  }
}
```

**Example Request** (email):

```json
{
  "jsonrpc": "2.0",
  "id": 10,
  "method": "tools/call",
  "params": {
    "name": "monica_contact_information_add",
    "arguments": {
      "contact_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "type": "email",
      "value": "emma.work@company.com",
      "label": "work",
      "is_primary": false
    }
  }
}
```

**Example Request** (phone):

```json
{
  "jsonrpc": "2.0",
  "id": 11,
  "method": "tools/call",
  "params": {
    "name": "monica_contact_information_add",
    "arguments": {
      "contact_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "type": "phone",
      "value": "+1-555-9999",
      "label": "mobile",
      "is_primary": true
    }
  }
}
```

**Example Response**:

```json
{
  "jsonrpc": "2.0",
  "id": 10,
  "result": {
    "content": [
      {
        "type": "text",
        "text": "Added work email for: Emma Thompson-Smith\n\nType: email\nValue: emma.work@company.com\nLabel: work\nInformation ID: 5d6e7f8a-9b0c-1d2e-3f4a-5b6c7d8e9f0a"
      }
    ],
    "_meta": {
      "entity_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "entity_type": "contact",
      "information_id": "5d6e7f8a-9b0c-1d2e-3f4a-5b6c7d8e9f0a",
      "operation_id": "op-info-add-010",
      "undoable": true
    }
  }
}
```

**AI Usage Hints**:

- Use this to add additional contact details after creating a contact
- A contact can have multiple emails, phones, etc. with different labels
- is_primary=true makes this the default for this type (only one primary per type)
- For social media, use type="social" and include platform in custom_label
- For addresses, prefer monica_contact_address_add which has structured fields
- information_id in response is needed for updates/deletions

---

## 10. monica_contact_information_update

**Tool Name**: `monica_contact_information_update`

**Description**: Update existing contact information like changing an email address, phone number, or label.

**JSON Schema**:

```json
{
  "name": "monica_contact_information_update",
  "description": "Update existing contact information",
  "inputSchema": {
    "type": "object",
    "properties": {
      "contact_id": {
        "type": "string",
        "format": "uuid",
        "description": "UUID of the contact. Use monica_contact_list or monica_contact_search to find contacts."
      },
      "information_id": {
        "type": "string",
        "format": "uuid",
        "description": "UUID of the contact information to update. Use monica_contact_get to see all information IDs."
      },
      "value": {
        "type": "string",
        "minLength": 1,
        "description": "New value for the contact information (optional, only include if changing)"
      },
      "label": {
        "type": "string",
        "enum": ["personal", "work", "home", "mobile", "other"],
        "description": "New label/category (optional, only include if changing)"
      },
      "custom_label": {
        "type": "string",
        "maxLength": 100,
        "description": "New custom label if label='other' (optional)"
      },
      "is_primary": {
        "type": "boolean",
        "description": "Update primary status (optional, only include if changing)"
      }
    },
    "required": ["contact_id", "information_id"]
  }
}
```

**Example Request**:

```json
{
  "jsonrpc": "2.0",
  "id": 12,
  "method": "tools/call",
  "params": {
    "name": "monica_contact_information_update",
    "arguments": {
      "contact_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "information_id": "5d6e7f8a-9b0c-1d2e-3f4a-5b6c7d8e9f0a",
      "value": "emma.thompson@newcompany.com",
      "is_primary": true
    }
  }
}
```

**Example Response**:

```json
{
  "jsonrpc": "2.0",
  "id": 12,
  "result": {
    "content": [
      {
        "type": "text",
        "text": "Updated work email for: Emma Thompson-Smith\n\nType: email\nNew Value: emma.thompson@newcompany.com\nLabel: work\nPrimary: Yes"
      }
    ],
    "_meta": {
      "entity_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "entity_type": "contact",
      "information_id": "5d6e7f8a-9b0c-1d2e-3f4a-5b6c7d8e9f0a",
      "operation_id": "op-info-update-012",
      "undoable": true
    }
  }
}
```

**AI Usage Hints**:

- Use when user says "change Emma's email" or "update phone number"
- Need information_id from monica_contact_get or previous add operation
- Only include fields that are changing (partial updates supported)
- Setting is_primary=true automatically unsets primary on other items of same type
- If user doesn't specify which email/phone, and contact has multiple, ask for clarification

---

## 11. monica_contact_information_delete

**Tool Name**: `monica_contact_information_delete`

**Description**: Delete a specific piece of contact information (email, phone, etc.) from a contact.

**JSON Schema**:

```json
{
  "name": "monica_contact_information_delete",
  "description": "Delete specific contact information from a contact",
  "inputSchema": {
    "type": "object",
    "properties": {
      "contact_id": {
        "type": "string",
        "format": "uuid",
        "description": "UUID of the contact. Use monica_contact_list or monica_contact_search to find contacts."
      },
      "information_id": {
        "type": "string",
        "format": "uuid",
        "description": "UUID of the contact information to delete. Use monica_contact_get to see all information IDs."
      },
      "confirm": {
        "type": "boolean",
        "description": "Must be true to confirm deletion. Prevents accidental deletions."
      }
    },
    "required": ["contact_id", "information_id", "confirm"]
  }
}
```

**Example Request**:

```json
{
  "jsonrpc": "2.0",
  "id": 13,
  "method": "tools/call",
  "params": {
    "name": "monica_contact_information_delete",
    "arguments": {
      "contact_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "information_id": "5d6e7f8a-9b0c-1d2e-3f4a-5b6c7d8e9f0a",
      "confirm": true
    }
  }
}
```

**Example Response**:

```json
{
  "jsonrpc": "2.0",
  "id": 13,
  "result": {
    "content": [
      {
        "type": "text",
        "text": "Deleted work email from: Emma Thompson-Smith\n\nDeleted: emma.thompson@newcompany.com (work)\nInformation ID: 5d6e7f8a-9b0c-1d2e-3f4a-5b6c7d8e9f0a"
      }
    ],
    "_meta": {
      "entity_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "entity_type": "contact",
      "information_id": "5d6e7f8a-9b0c-1d2e-3f4a-5b6c7d8e9f0a",
      "operation_id": "op-info-delete-013",
      "undoable": true
    }
  }
}
```

**AI Usage Hints**:

- Use when user says "remove Emma's work email" or "delete phone number"
- Requires information_id from monica_contact_get
- The confirm parameter prevents accidental deletions
- Can be undone via operation_id
- If deleting primary information, another item of same type may auto-promote to primary

---

## 12. monica_contact_address_add

**Tool Name**: `monica_contact_address_add`

**Description**: Add a structured physical address to a contact with separate fields for street, city, state, postal code, and country.

**JSON Schema**:

```json
{
  "name": "monica_contact_address_add",
  "description": "Add a structured physical address to a contact",
  "inputSchema": {
    "type": "object",
    "properties": {
      "contact_id": {
        "type": "string",
        "format": "uuid",
        "description": "UUID of the contact to add address to. Use monica_contact_list or monica_contact_search to find contacts."
      },
      "street": {
        "type": "string",
        "description": "Street address (e.g., '123 Main St, Apt 4B')"
      },
      "city": {
        "type": "string",
        "description": "City name"
      },
      "state": {
        "type": "string",
        "description": "State/province/region"
      },
      "postal_code": {
        "type": "string",
        "description": "Postal/ZIP code"
      },
      "country": {
        "type": "string",
        "description": "Country name or ISO code (e.g., 'United States' or 'US')"
      },
      "label": {
        "type": "string",
        "enum": ["home", "work", "other"],
        "description": "Address type label (default: 'home')"
      },
      "is_primary": {
        "type": "boolean",
        "description": "Mark as primary address (default: false)"
      }
    },
    "required": ["contact_id"]
  }
}
```

**Example Request**:

```json
{
  "jsonrpc": "2.0",
  "id": 14,
  "method": "tools/call",
  "params": {
    "name": "monica_contact_address_add",
    "arguments": {
      "contact_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "street": "742 Evergreen Terrace",
      "city": "Springfield",
      "state": "OR",
      "postal_code": "97403",
      "country": "US",
      "label": "home",
      "is_primary": true
    }
  }
}
```

**Example Response**:

```json
{
  "jsonrpc": "2.0",
  "id": 14,
  "result": {
    "content": [
      {
        "type": "text",
        "text": "Added home address for: Emma Thompson-Smith\n\nAddress:\n742 Evergreen Terrace\nSpringfield, OR 97403\nUS\n\nLabel: home\nPrimary: Yes\nAddress ID: 6e7f8a9b-0c1d-2e3f-4a5b-6c7d8e9f0a1b"
      }
    ],
    "_meta": {
      "entity_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "entity_type": "contact",
      "address_id": "6e7f8a9b-0c1d-2e3f-4a5b-6c7d8e9f0a1b",
      "operation_id": "op-address-add-014",
      "undoable": true
    }
  }
}
```

**AI Usage Hints**:

- Use this instead of monica_contact_information_add for physical addresses
- Structured fields enable better address validation and formatting
- All address fields are optional, but providing more fields improves geocoding
- Country codes: ISO 3166-1 alpha-2 (US, GB, CA) or full names
- A contact can have multiple addresses (home, work, etc.)
- address_id in response needed for updates/deletions
- Consider validating/geocoding addresses on the server side

---

## Summary

This document provides complete JSON Schema definitions for all 12 Contact Management MCP tools, including:

- **CRUD Operations**: Create, read, update, delete contacts
- **Search & Discovery**: List and search contacts efficiently
- **Organization**: Favorite contacts for quick access
- **Rich Profiles**: Avatars, contact information, addresses
- **Flexible Data Model**: Multiple emails, phones, addresses per contact

### Key Design Principles

1. **AI-Friendly Descriptions**: Every parameter includes context and usage hints
2. **UUID-Based Identification**: All entities use UUIDs for stable references
3. **Partial Updates**: Update operations only require changed fields
4. **Confirmation Required**: Destructive operations require explicit confirmation
5. **Undo Support**: Most operations include operation_id for undo functionality
6. **Pagination**: List operations support pagination for large datasets
7. **Type Safety**: JSON Schema validation ensures data integrity

### Cross-References

These tools work together with other Monica MCP tools:

- **Vaults**: monica_vault_list provides vault_id for contact operations
- **Gender/Pronouns**: monica_gender_list and monica_pronoun_list for identity fields
- **Notes**: monica_note_add can attach notes to contacts
- **Activities**: monica_activity_add can log interactions with contacts
- **Relationships**: monica_relationship_add can connect contacts

### File Statistics

- **Total Lines**: ~875 lines
- **Tools Documented**: 12/12
- **Average Lines per Tool**: ~70 lines
- **JSON Schema Version**: Draft 2020-12
- **MCP Protocol**: JSON-RPC 2.0

---

**Document Version**: 1.0  
**Last Updated**: 2026-02-08  
**Part of**: EPIC_02_MCP_SERVER - Monica MCP Tool Schemas  
**Related**: TOOL_SCHEMAS_PART2_NOTES.md, TOOL_SCHEMAS_PART3_ACTIVITIES.md
