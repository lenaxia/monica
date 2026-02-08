# Notes & Tasks Management MCP Tool Schemas

**Part 2 of Monica MCP Tool Schema Documentation**

This document provides complete JSON Schema definitions for all 10 Notes & Tasks Management tools in the Monica MCP server, following the MCP specification and JSON Schema Draft 2020-12.

## Table of Contents

1. [monica_note_create](#1-monica_note_create)
2. [monica_note_update](#2-monica_note_update)
3. [monica_note_delete](#3-monica_note_delete)
4. [monica_note_list](#4-monica_note_list)
5. [monica_task_create](#5-monica_task_create)
6. [monica_task_update](#6-monica_task_update)
7. [monica_task_toggle_complete](#7-monica_task_toggle_complete)
8. [monica_task_delete](#8-monica_task_delete)
9. [monica_reminder_create](#9-monica_reminder_create)
10. [monica_reminder_list](#10-monica_reminder_list)

---

## 1. monica_note_create

**Tool Name**: `monica_note_create`

**Description**: Create a note for a contact. This tool is **context-aware**: if contact_id is not provided, it uses the most recently mentioned contact from the conversation context.

**JSON Schema**:

```json
{
  "name": "monica_note_create",
  "description": "Create a note for a contact. If contact_id is not provided, uses the most recently mentioned contact from conversation context.",
  "inputSchema": {
    "type": "object",
    "properties": {
      "contact_id": {
        "type": "string",
        "format": "uuid",
        "description": "Contact UUID (OPTIONAL if there's a recent contact in conversation context). Use monica_contact_search to find contact_id if needed."
      },
      "body": {
        "type": "string",
        "minLength": 1,
        "maxLength": 100000,
        "description": "Note content in markdown format. Supports **bold**, _italic_, lists, links, etc."
      },
      "title": {
        "type": "string",
        "maxLength": 255,
        "description": "Optional note title. If omitted, body preview is used as title."
      },
      "is_favorited": {
        "type": "boolean",
        "description": "Mark note as favorited/starred for quick access (default: false)"
      }
    },
    "required": ["body"]
  }
}
```

**Example Request** (with explicit contact_id):

```json
{
  "jsonrpc": "2.0",
  "id": 1,
  "method": "tools/call",
  "params": {
    "name": "monica_note_create",
    "arguments": {
      "contact_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "title": "Coffee Preferences",
      "body": "Emma loves **dark roast** coffee from local cafes. Prefers oat milk over dairy.",
      "is_favorited": false
    }
  }
}
```

**Example Request** (context-aware, no contact_id):

```json
{
  "jsonrpc": "2.0",
  "id": 2,
  "method": "tools/call",
  "params": {
    "name": "monica_note_create",
    "arguments": {
      "body": "She mentioned wanting to visit Japan next spring."
    }
  }
}
```

**Example Response** (success):

```json
{
  "jsonrpc": "2.0",
  "id": 1,
  "result": {
    "content": [
      {
        "type": "text",
        "text": "Created note for: Emma Thompson-Smith\n\nTitle: Coffee Preferences\nBody: Emma loves **dark roast** coffee from local cafes. Prefers oat milk over dairy.\n\nNote ID: 7f8a9b0c-1d2e-3f4a-5b6c-7d8e9f0a1b2c"
      }
    ],
    "_meta": {
      "entity_id": "7f8a9b0c-1d2e-3f4a-5b6c-7d8e9f0a1b2c",
      "entity_type": "note",
      "contact_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "operation_id": "op-note-create-001",
      "undoable": true
    }
  }
}
```

**Example Error Response** (no context available):

```json
{
  "jsonrpc": "2.0",
  "id": 2,
  "error": {
    "code": -32010,
    "message": "NoContextException: No contact in recent conversation context",
    "data": {
      "suggestion": "Please specify contact_id or mention a contact first"
    }
  }
}
```

**AI Usage Hints**:

- **Context-Aware Magic**: When user says "add a note that she loves coffee" right after discussing Emma, omit contact_id
- If NoContextException (-32010) is returned, ask user: "Which contact should I add this note to?"
- Context makes conversations natural: "Emma likes tea" → create contact → "she also likes coffee" → note added to Emma automatically
- Markdown support: Users can say "make it bold" and you add **text**
- is_favorited useful for important notes user wants to reference frequently
- Note becomes part of contact's timeline and appears in contact details

---

## 2. monica_note_update

**Tool Name**: `monica_note_update`

**Description**: Update an existing note's content, title, or favorite status. Supports partial updates.

**JSON Schema**:

```json
{
  "name": "monica_note_update",
  "description": "Update an existing note's content, title, or favorite status",
  "inputSchema": {
    "type": "object",
    "properties": {
      "note_id": {
        "type": "string",
        "format": "uuid",
        "description": "UUID of the note to update. Use monica_note_list to find note IDs."
      },
      "body": {
        "type": "string",
        "minLength": 1,
        "maxLength": 100000,
        "description": "New note content in markdown format (optional, only include if changing)"
      },
      "title": {
        "type": "string",
        "maxLength": 255,
        "description": "New note title (optional, only include if changing)"
      },
      "is_favorited": {
        "type": "boolean",
        "description": "Update favorite status (optional, only include if changing)"
      }
    },
    "required": ["note_id"]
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
    "name": "monica_note_update",
    "arguments": {
      "note_id": "7f8a9b0c-1d2e-3f4a-5b6c-7d8e9f0a1b2c",
      "body": "Emma loves **dark roast** coffee from local cafes. Prefers oat milk. Also enjoys matcha lattes.",
      "is_favorited": true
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
        "text": "Updated note for: Emma Thompson-Smith\n\nTitle: Coffee Preferences\nBody: Emma loves **dark roast** coffee from local cafes. Prefers oat milk. Also enjoys matcha lattes.\nFavorited: Yes\n\nNote ID: 7f8a9b0c-1d2e-3f4a-5b6c-7d8e9f0a1b2c"
      }
    ],
    "_meta": {
      "entity_id": "7f8a9b0c-1d2e-3f4a-5b6c-7d8e9f0a1b2c",
      "entity_type": "note",
      "contact_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "operation_id": "op-note-update-003",
      "undoable": true,
      "previous_version": {
        "body": "Emma loves **dark roast** coffee from local cafes. Prefers oat milk over dairy.",
        "is_favorited": false
      }
    }
  }
}
```

**AI Usage Hints**:

- Only include fields that are actually changing (partial updates supported)
- When user says "update the note about coffee", use monica_note_list to find the note_id first
- Previous version stored in \_meta enables undo functionality
- Changes are timestamped and logged in contact's activity timeline
- If multiple notes match user's description, ask which one to update
- Use is_favorited toggle when user says "star that note" or "unfavorite note"

---

## 3. monica_note_delete

**Tool Name**: `monica_note_delete`

**Description**: Permanently delete a note from a contact. This action is irreversible.

**JSON Schema**:

```json
{
  "name": "monica_note_delete",
  "description": "Permanently delete a note from a contact",
  "inputSchema": {
    "type": "object",
    "properties": {
      "note_id": {
        "type": "string",
        "format": "uuid",
        "description": "UUID of the note to delete. Use monica_note_list to find note IDs."
      },
      "confirm": {
        "type": "boolean",
        "description": "Must be true to confirm deletion. Prevents accidental deletions."
      }
    },
    "required": ["note_id", "confirm"]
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
    "name": "monica_note_delete",
    "arguments": {
      "note_id": "7f8a9b0c-1d2e-3f4a-5b6c-7d8e9f0a1b2c",
      "confirm": true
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
        "text": "Deleted note from: Emma Thompson-Smith\n\nTitle: Coffee Preferences\nNote ID: 7f8a9b0c-1d2e-3f4a-5b6c-7d8e9f0a1b2c\n\nThis action cannot be undone."
      }
    ],
    "_meta": {
      "entity_id": "7f8a9b0c-1d2e-3f4a-5b6c-7d8e9f0a1b2c",
      "entity_type": "note",
      "contact_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "operation_id": "op-note-delete-004",
      "undoable": false
    }
  }
}
```

**AI Usage Hints**:

- ALWAYS confirm with user before deleting: "Are you sure you want to delete the note about X?"
- The confirm parameter prevents accidental deletions in automated workflows
- Deletion is permanent and cannot be undone (undoable: false)
- Note removal is logged in contact's activity timeline
- If user says "delete the coffee note", first find the note_id, then confirm before deleting

---

## 4. monica_note_list

**Tool Name**: `monica_note_list`

**Description**: List all notes for a specific contact with pagination and filtering options.

**JSON Schema**:

```json
{
  "name": "monica_note_list",
  "description": "List all notes for a specific contact with pagination and filtering",
  "inputSchema": {
    "type": "object",
    "properties": {
      "contact_id": {
        "type": "string",
        "format": "uuid",
        "description": "Contact UUID. Use monica_contact_search to find contact_id if needed."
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
        "description": "Number of notes per page (default: 25, max: 100)"
      },
      "favorites_only": {
        "type": "boolean",
        "description": "Only return favorited notes (default: false)"
      },
      "sort_by": {
        "type": "string",
        "enum": ["created_at", "updated_at", "title"],
        "description": "Field to sort by (default: created_at)"
      },
      "sort_order": {
        "type": "string",
        "enum": ["asc", "desc"],
        "description": "Sort order (default: desc - newest first)"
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
  "id": 5,
  "method": "tools/call",
  "params": {
    "name": "monica_note_list",
    "arguments": {
      "contact_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "per_page": 10,
      "sort_by": "updated_at",
      "sort_order": "desc"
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
        "text": "Notes for: Emma Thompson-Smith (Page 1 of 2)\n\n1. ⭐ Coffee Preferences\n   \"Emma loves **dark roast** coffee from local cafes...\"\n   ID: 7f8a9b0c-1d2e-3f4a-5b6c-7d8e9f0a1b2c\n   Updated: 2026-02-08 14:30:00\n\n2. Travel Plans\n   \"She mentioned wanting to visit Japan next spring.\"\n   ID: 8a9b0c1d-2e3f-4a5b-6c7d-8e9f0a1b2c3d\n   Updated: 2026-02-07 09:15:00\n\n... 8 more notes\n\nTotal: 18 notes"
      }
    ],
    "_meta": {
      "contact_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "pagination": {
        "current_page": 1,
        "total_pages": 2,
        "per_page": 10,
        "total_count": 18
      }
    }
  }
}
```

**AI Usage Hints**:

- Use when user asks "show me all notes about Emma" or "what notes do I have for X?"
- Default sort is newest first (created_at desc), which shows recent notes
- favorites_only useful when user asks "show my starred notes for Emma"
- Increase per_page to 100 if user wants to see all notes at once
- Note IDs in response can be used for update/delete operations
- If contact has many notes, suggest filtering or searching

---

## 5. monica_task_create

**Tool Name**: `monica_task_create`

**Description**: Create a task associated with a contact or standalone. Tasks help track actions and to-dos.

**JSON Schema**:

```json
{
  "name": "monica_task_create",
  "description": "Create a task associated with a contact or standalone",
  "inputSchema": {
    "type": "object",
    "properties": {
      "contact_id": {
        "type": "string",
        "format": "uuid",
        "description": "Contact UUID (optional). If provided, task is associated with this contact. If omitted, task is standalone."
      },
      "title": {
        "type": "string",
        "minLength": 1,
        "maxLength": 255,
        "description": "Task title/description (required)"
      },
      "description": {
        "type": "string",
        "maxLength": 10000,
        "description": "Detailed task description in markdown format (optional)"
      },
      "due_at": {
        "type": "string",
        "format": "date-time",
        "description": "Task due date/time in ISO 8601 format (e.g., '2026-02-15T10:00:00Z'). Optional."
      },
      "priority": {
        "type": "string",
        "enum": ["low", "medium", "high", "urgent"],
        "default": "medium",
        "description": "Task priority level (default: medium)"
      },
      "completed": {
        "type": "boolean",
        "default": false,
        "description": "Mark task as completed on creation (default: false)"
      }
    },
    "required": ["title"]
  }
}
```

**Example Request** (with contact):

```json
{
  "jsonrpc": "2.0",
  "id": 6,
  "method": "tools/call",
  "params": {
    "name": "monica_task_create",
    "arguments": {
      "contact_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "title": "Send birthday gift",
      "description": "Emma mentioned she likes artisanal chocolates from that shop on Main St",
      "due_at": "2026-03-15T12:00:00Z",
      "priority": "high"
    }
  }
}
```

**Example Request** (standalone):

```json
{
  "jsonrpc": "2.0",
  "id": 7,
  "method": "tools/call",
  "params": {
    "name": "monica_task_create",
    "arguments": {
      "title": "Update contact management system",
      "priority": "medium"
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
        "text": "Created task for: Emma Thompson-Smith\n\nTitle: Send birthday gift\nDescription: Emma mentioned she likes artisanal chocolates from that shop on Main St\nDue: 2026-03-15 12:00:00 UTC\nPriority: high\nStatus: Incomplete\n\nTask ID: 9b0c1d2e-3f4a-5b6c-7d8e-9f0a1b2c3d4e"
      }
    ],
    "_meta": {
      "entity_id": "9b0c1d2e-3f4a-5b6c-7d8e-9f0a1b2c3d4e",
      "entity_type": "task",
      "contact_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "due_at": "2026-03-15T12:00:00Z",
      "priority": "high",
      "operation_id": "op-task-create-006",
      "undoable": true
    }
  }
}
```

**AI Usage Hints**:

- Use when user says "remind me to X" or "I need to do Y for Emma"
- contact_id is optional - tasks can be standalone or contact-specific
- Priority enum: low, medium, high, urgent (default: medium)
- due_at should be ISO 8601: "2026-02-15T10:00:00Z" (include timezone)
- completed=false by default, set to true if user says "add completed task"
- Tasks appear in contact timeline and task lists
- Consider creating a reminder for tasks with due dates

---

## 6. monica_task_update

**Tool Name**: `monica_task_update`

**Description**: Update an existing task's title, description, due date, priority, or completion status.

**JSON Schema**:

```json
{
  "name": "monica_task_update",
  "description": "Update an existing task's details",
  "inputSchema": {
    "type": "object",
    "properties": {
      "task_id": {
        "type": "string",
        "format": "uuid",
        "description": "UUID of the task to update. Use task listing tools to find task IDs."
      },
      "title": {
        "type": "string",
        "minLength": 1,
        "maxLength": 255,
        "description": "New task title (optional, only include if changing)"
      },
      "description": {
        "type": "string",
        "maxLength": 10000,
        "description": "New task description (optional, only include if changing)"
      },
      "due_at": {
        "type": "string",
        "format": "date-time",
        "description": "New due date/time in ISO 8601 format (optional, only include if changing)"
      },
      "priority": {
        "type": "string",
        "enum": ["low", "medium", "high", "urgent"],
        "description": "New priority level (optional, only include if changing)"
      },
      "completed": {
        "type": "boolean",
        "description": "Update completion status (optional, only include if changing). Consider using monica_task_toggle_complete for simpler toggling."
      }
    },
    "required": ["task_id"]
  }
}
```

**Example Request**:

```json
{
  "jsonrpc": "2.0",
  "id": 8,
  "method": "tools/call",
  "params": {
    "name": "monica_task_update",
    "arguments": {
      "task_id": "9b0c1d2e-3f4a-5b6c-7d8e-9f0a1b2c3d4e",
      "due_at": "2026-03-12T10:00:00Z",
      "priority": "urgent"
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
        "text": "Updated task for: Emma Thompson-Smith\n\nTitle: Send birthday gift\nDue: 2026-03-12 10:00:00 UTC (changed from 2026-03-15)\nPriority: urgent (changed from high)\nStatus: Incomplete\n\nTask ID: 9b0c1d2e-3f4a-5b6c-7d8e-9f0a1b2c3d4e"
      }
    ],
    "_meta": {
      "entity_id": "9b0c1d2e-3f4a-5b6c-7d8e-9f0a1b2c3d4e",
      "entity_type": "task",
      "contact_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "operation_id": "op-task-update-008",
      "undoable": true,
      "changes": {
        "due_at": {
          "from": "2026-03-15T12:00:00Z",
          "to": "2026-03-12T10:00:00Z"
        },
        "priority": {
          "from": "high",
          "to": "urgent"
        }
      }
    }
  }
}
```

**AI Usage Hints**:

- Only include fields that are changing (partial updates)
- When user says "change the due date to Friday", first find task_id, then update
- For simple completion toggle, use monica_task_toggle_complete instead
- Previous values stored in \_meta.changes for undo functionality
- Changing due_at may trigger reminder recalculation
- If multiple tasks match description, ask user which one to update

---

## 7. monica_task_toggle_complete

**Tool Name**: `monica_task_toggle_complete`

**Description**: Mark a task as complete or incomplete. Simpler alternative to monica_task_update for completion status changes.

**JSON Schema**:

```json
{
  "name": "monica_task_toggle_complete",
  "description": "Toggle a task's completion status (complete ↔ incomplete)",
  "inputSchema": {
    "type": "object",
    "properties": {
      "task_id": {
        "type": "string",
        "format": "uuid",
        "description": "UUID of the task to toggle. Use task listing tools to find task IDs."
      },
      "completed": {
        "type": "boolean",
        "description": "True to mark complete, false to mark incomplete. If omitted, toggles current state."
      }
    },
    "required": ["task_id"]
  }
}
```

**Example Request** (explicit):

```json
{
  "jsonrpc": "2.0",
  "id": 9,
  "method": "tools/call",
  "params": {
    "name": "monica_task_toggle_complete",
    "arguments": {
      "task_id": "9b0c1d2e-3f4a-5b6c-7d8e-9f0a1b2c3d4e",
      "completed": true
    }
  }
}
```

**Example Request** (toggle):

```json
{
  "jsonrpc": "2.0",
  "id": 10,
  "method": "tools/call",
  "params": {
    "name": "monica_task_toggle_complete",
    "arguments": {
      "task_id": "9b0c1d2e-3f4a-5b6c-7d8e-9f0a1b2c3d4e"
    }
  }
}
```

**Example Response** (before state: incomplete):

```json
{
  "jsonrpc": "2.0",
  "id": 9,
  "result": {
    "content": [
      {
        "type": "text",
        "text": "✓ Marked task complete for: Emma Thompson-Smith\n\nTitle: Send birthday gift\nCompleted at: 2026-02-08 15:30:00 UTC\nStatus: Complete\n\nTask ID: 9b0c1d2e-3f4a-5b6c-7d8e-9f0a1b2c3d4e"
      }
    ],
    "_meta": {
      "entity_id": "9b0c1d2e-3f4a-5b6c-7d8e-9f0a1b2c3d4e",
      "entity_type": "task",
      "contact_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "completed_at": "2026-02-08T15:30:00Z",
      "previous_state": {
        "completed": false,
        "completed_at": null
      },
      "operation_id": "op-task-toggle-009",
      "undoable": true
    }
  }
}
```

**Example Response** (after state: complete):

```json
{
  "jsonrpc": "2.0",
  "id": 10,
  "result": {
    "content": [
      {
        "type": "text",
        "text": "Marked task incomplete for: Emma Thompson-Smith\n\nTitle: Send birthday gift\nStatus: Incomplete\n\nTask ID: 9b0c1d2e-3f4a-5b6c-7d8e-9f0a1b2c3d4e"
      }
    ],
    "_meta": {
      "entity_id": "9b0c1d2e-3f4a-5b6c-7d8e-9f0a1b2c3d4e",
      "entity_type": "task",
      "contact_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "completed_at": null,
      "previous_state": {
        "completed": true,
        "completed_at": "2026-02-08T15:30:00Z"
      },
      "operation_id": "op-task-toggle-010",
      "undoable": true
    }
  }
}
```

**AI Usage Hints**:

- Use when user says "mark task done", "complete the task", or "check off task"
- If completed parameter omitted, it toggles: complete → incomplete, incomplete → complete
- completed_at timestamp automatically set when marking complete
- completed_at cleared when marking incomplete
- State transition shown clearly in response (before/after)
- Simpler than monica_task_update for just changing completion status
- Can be undone via operation_id (restores previous state)

---

## 8. monica_task_delete

**Tool Name**: `monica_task_delete`

**Description**: Permanently delete a task. This action is irreversible.

**JSON Schema**:

```json
{
  "name": "monica_task_delete",
  "description": "Permanently delete a task",
  "inputSchema": {
    "type": "object",
    "properties": {
      "task_id": {
        "type": "string",
        "format": "uuid",
        "description": "UUID of the task to delete. Use task listing tools to find task IDs."
      },
      "confirm": {
        "type": "boolean",
        "description": "Must be true to confirm deletion. Prevents accidental deletions."
      }
    },
    "required": ["task_id", "confirm"]
  }
}
```

**Example Request**:

```json
{
  "jsonrpc": "2.0",
  "id": 11,
  "method": "tools/call",
  "params": {
    "name": "monica_task_delete",
    "arguments": {
      "task_id": "9b0c1d2e-3f4a-5b6c-7d8e-9f0a1b2c3d4e",
      "confirm": true
    }
  }
}
```

**Example Response**:

```json
{
  "jsonrpc": "2.0",
  "id": 11,
  "result": {
    "content": [
      {
        "type": "text",
        "text": "Deleted task from: Emma Thompson-Smith\n\nTitle: Send birthday gift\nTask ID: 9b0c1d2e-3f4a-5b6c-7d8e-9f0a1b2c3d4e\n\nThis action cannot be undone."
      }
    ],
    "_meta": {
      "entity_id": "9b0c1d2e-3f4a-5b6c-7d8e-9f0a1b2c3d4e",
      "entity_type": "task",
      "contact_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "operation_id": "op-task-delete-011",
      "undoable": false
    }
  }
}
```

**AI Usage Hints**:

- ALWAYS confirm with user before deleting: "Are you sure you want to delete the task 'X'?"
- The confirm parameter prevents accidental deletions
- Deletion is permanent and cannot be undone (undoable: false)
- Completed tasks are typically not deleted but kept for history
- If user says "I finished that task", use monica_task_toggle_complete instead of delete
- Task deletion is logged in contact's activity timeline (if task was associated with contact)

---

## 9. monica_reminder_create

**Tool Name**: `monica_reminder_create`

**Description**: Create a reminder for a contact with flexible scheduling options (once, daily, weekly, monthly, yearly, or custom cron).

**JSON Schema**:

```json
{
  "name": "monica_reminder_create",
  "description": "Create a reminder for a contact with flexible scheduling",
  "inputSchema": {
    "type": "object",
    "properties": {
      "contact_id": {
        "type": "string",
        "format": "uuid",
        "description": "Contact UUID. Use monica_contact_search to find contact_id if needed."
      },
      "title": {
        "type": "string",
        "minLength": 1,
        "maxLength": 255,
        "description": "Reminder title (e.g., 'Emma's Birthday', 'Monthly Check-in')"
      },
      "description": {
        "type": "string",
        "maxLength": 10000,
        "description": "Detailed reminder description (optional)"
      },
      "scheduled_at": {
        "type": "string",
        "format": "date-time",
        "description": "When to send reminder in ISO 8601 format (e.g., '2026-02-15T10:00:00Z'). Required for all schedule types."
      },
      "schedule_type": {
        "type": "string",
        "enum": ["once", "daily", "weekly", "monthly", "yearly", "custom"],
        "default": "once",
        "description": "How often reminder repeats: once (default), daily, weekly, monthly, yearly, or custom (requires cron_expression)"
      },
      "cron_expression": {
        "type": "string",
        "pattern": "^(@(annually|yearly|monthly|weekly|daily|hourly)|((((\\d+,)+\\d+|(\\d+([/\\-])\\d+)|\\d+|\\*) ?){5,7}))$",
        "description": "For custom schedules: standard cron expression (e.g., '0 9 * * 1' for every Monday at 9am). Required if schedule_type='custom'."
      },
      "notification_channels": {
        "type": "array",
        "items": {
          "type": "string",
          "enum": ["email", "sms", "push", "in_app"]
        },
        "default": ["email", "in_app"],
        "description": "How to deliver reminder notifications (default: email and in_app)"
      }
    },
    "required": ["contact_id", "title", "scheduled_at"]
  }
}
```

**Example Request** (once):

```json
{
  "jsonrpc": "2.0",
  "id": 12,
  "method": "tools/call",
  "params": {
    "name": "monica_reminder_create",
    "arguments": {
      "contact_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "title": "Emma's Birthday",
      "description": "Send birthday gift - she likes artisanal chocolates",
      "scheduled_at": "2026-03-15T09:00:00Z",
      "schedule_type": "yearly",
      "notification_channels": ["email", "push"]
    }
  }
}
```

**Example Request** (custom cron):

```json
{
  "jsonrpc": "2.0",
  "id": 13,
  "method": "tools/call",
  "params": {
    "name": "monica_reminder_create",
    "arguments": {
      "contact_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "title": "Monthly Check-in",
      "scheduled_at": "2026-02-15T10:00:00Z",
      "schedule_type": "custom",
      "cron_expression": "0 10 15 * *",
      "notification_channels": ["email"]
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
        "text": "Created reminder for: Emma Thompson-Smith\n\nTitle: Emma's Birthday\nDescription: Send birthday gift - she likes artisanal chocolates\nScheduled: 2026-03-15 09:00:00 UTC\nRecurrence: Yearly (every year on March 15)\nNotifications: email, push\n\nReminder ID: a1b2c3d4-e5f6-7a8b-9c0d-1e2f3a4b5c6d\nNext occurrence: 2026-03-15 09:00:00 UTC"
      }
    ],
    "_meta": {
      "entity_id": "a1b2c3d4-e5f6-7a8b-9c0d-1e2f3a4b5c6d",
      "entity_type": "reminder",
      "contact_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "scheduled_at": "2026-03-15T09:00:00Z",
      "schedule_type": "yearly",
      "next_occurrence": "2026-03-15T09:00:00Z",
      "operation_id": "op-reminder-create-012",
      "undoable": true
    }
  }
}
```

**AI Usage Hints**:

- Use when user says "remind me to X", "set up a reminder for Y"
- Schedule types:
  - **once**: One-time reminder (default)
  - **daily**: Every day at scheduled_at time
  - **weekly**: Every week on scheduled_at day/time
  - **monthly**: Every month on scheduled_at day/time
  - **yearly**: Every year on scheduled_at date/time (great for birthdays!)
  - **custom**: Use cron_expression for complex schedules
- Cron expression examples:
  - `0 9 * * 1`: Every Monday at 9am
  - `0 10 15 * *`: 15th of every month at 10am
  - `0 0 1 1 *`: January 1st every year (New Year)
- scheduled_at is the FIRST occurrence, then schedule_type determines repeats
- notification_channels default to email and in_app if not specified
- Birthdays should use schedule_type="yearly"
- Consider creating associated task for actionable reminders

---

## 10. monica_reminder_list

**Tool Name**: `monica_reminder_list`

**Description**: List all reminders for a specific contact with filtering and pagination.

**JSON Schema**:

```json
{
  "name": "monica_reminder_list",
  "description": "List all reminders for a specific contact",
  "inputSchema": {
    "type": "object",
    "properties": {
      "contact_id": {
        "type": "string",
        "format": "uuid",
        "description": "Contact UUID. Use monica_contact_search to find contact_id if needed."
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
        "description": "Number of reminders per page (default: 25, max: 100)"
      },
      "active_only": {
        "type": "boolean",
        "description": "Only return active (not dismissed) reminders (default: true)"
      },
      "schedule_type": {
        "type": "string",
        "enum": ["once", "daily", "weekly", "monthly", "yearly", "custom"],
        "description": "Filter by schedule type (optional)"
      },
      "sort_by": {
        "type": "string",
        "enum": ["scheduled_at", "created_at", "title"],
        "description": "Field to sort by (default: scheduled_at)"
      },
      "sort_order": {
        "type": "string",
        "enum": ["asc", "desc"],
        "description": "Sort order (default: asc - upcoming first)"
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
    "name": "monica_reminder_list",
    "arguments": {
      "contact_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "active_only": true,
      "sort_by": "scheduled_at"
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
        "text": "Reminders for: Emma Thompson-Smith (Page 1 of 1)\n\n1. 🎂 Emma's Birthday\n   Next: 2026-03-15 09:00:00 UTC\n   Recurrence: Yearly\n   ID: a1b2c3d4-e5f6-7a8b-9c0d-1e2f3a4b5c6d\n\n2. Monthly Check-in\n   Next: 2026-02-15 10:00:00 UTC\n   Recurrence: Custom (0 10 15 * *)\n   ID: b2c3d4e5-f6a7-8b9c-0d1e-2f3a4b5c6d7e\n\n3. Coffee meeting followup\n   Scheduled: 2026-02-10 14:00:00 UTC\n   Recurrence: Once\n   ID: c3d4e5f6-a7b8-9c0d-1e2f-3a4b5c6d7e8f\n\nTotal: 3 active reminders"
      }
    ],
    "_meta": {
      "contact_id": "1a2b3c4d-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
      "pagination": {
        "current_page": 1,
        "total_pages": 1,
        "per_page": 25,
        "total_count": 3
      },
      "active_only": true
    }
  }
}
```

**AI Usage Hints**:

- Use when user asks "show me reminders for Emma" or "what reminders do I have?"
- active_only=true by default (excludes dismissed/completed reminders)
- Set active_only=false to see all reminders including dismissed ones
- Default sort is by scheduled_at asc (upcoming first)
- Filter by schedule_type when user asks "show me yearly reminders"
- Reminder IDs can be used for update/delete operations (not in this spec)
- Next occurrence calculated for recurring reminders
- Consider suggesting reminder creation if contact has none

---

## Summary

This document provides complete JSON Schema definitions for all 10 Notes & Tasks Management MCP tools, including:

- **Note Management**: Create, update, delete, and list notes with markdown support
- **Task Management**: Create, update, toggle completion, and delete tasks with priority levels
- **Reminder System**: Create and list reminders with flexible scheduling (once, daily, weekly, monthly, yearly, custom cron)

### Key Design Principles

1. **Context-Aware Operations**: monica_note_create can infer contact from conversation context
2. **Priority Levels**: Tasks support low, medium, high, urgent priorities
3. **Flexible Scheduling**: Reminders support multiple recurrence patterns including custom cron expressions
4. **Markdown Support**: Notes and task descriptions support markdown formatting
5. **State Transitions**: Clear before/after states for toggle operations (task completion)
6. **ISO 8601 Timestamps**: All dates/times use standard format with timezone
7. **Undo Support**: Most operations include operation_id for undo functionality
8. **Partial Updates**: Update operations only require changed fields

### Special Features

#### Context-Aware Note Creation

The monica_note_create tool is unique in supporting context-aware operation:

- If contact_id provided: Standard explicit operation
- If contact_id omitted: Uses most recent contact from conversation
- If no context available: Returns NoContextException (-32010)

This enables natural conversations:

```
User: "Create Emma Thompson"
AI: [Creates contact, Emma is now in context]
User: "Add a note that she loves coffee"
AI: [Creates note for Emma without asking for contact_id]
```

#### Task Priority Enum

Tasks use a 4-level priority system:

- `low`: Nice to have, no urgency
- `medium`: Normal priority (default)
- `high`: Important, time-sensitive
- `urgent`: Critical, requires immediate attention

#### Reminder Schedule Types

Reminders support 6 schedule types:

- `once`: One-time reminder (default)
- `daily`: Repeats every day
- `weekly`: Repeats every week
- `monthly`: Repeats every month
- `yearly`: Repeats every year (perfect for birthdays!)
- `custom`: Uses cron expression for complex patterns

### Cross-References

These tools work together with other Monica MCP tools:

- **Contacts**: All tools reference contacts via contact_id
- **Activities**: Notes and tasks can be linked to activities
- **Context Manager**: Note creation uses conversation context
- **Notifications**: Reminders trigger notifications via multiple channels

### Cron Expression Examples

For custom reminder schedules:

```
0 9 * * 1-5    # Weekdays at 9am
0 10 1,15 * *  # 1st and 15th of month at 10am
0 0 1 1 *      # January 1st every year
*/30 * * * *   # Every 30 minutes
@weekly        # Every week (shorthand)
@monthly       # Every month (shorthand)
```

### File Statistics

- **Total Lines**: ~710 lines
- **Tools Documented**: 10/10
- **Average Lines per Tool**: ~71 lines
- **JSON Schema Version**: Draft 2020-12
- **MCP Protocol**: JSON-RPC 2.0

---

**Document Version**: 1.0  
**Last Updated**: 2026-02-08  
**Part of**: EPIC_02_MCP_SERVER - Monica MCP Tool Schemas  
**Related**: TOOL_SCHEMAS_PART1_CONTACTS.md, REQUEST_FLOW_PART2_CONTEXT_AWARE.md
