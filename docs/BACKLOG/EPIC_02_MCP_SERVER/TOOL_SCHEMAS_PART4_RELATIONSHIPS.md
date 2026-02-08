# MCP Tool Schemas - Part 4: Relationships & Interactions

**Document**: TOOL_SCHEMAS_PART4_RELATIONSHIPS.md  
**Epic**: EPIC_02_MCP_SERVER  
**Created**: 2026-02-08  
**Tools**: 20 (Relationships: 10, Interactions: 10)

---

## Overview

This document defines JSON Schema specifications for Monica's **Relationship & Interaction Management** tools. These tools enable building social networks, tracking communication patterns, logging life events, and viewing aggregated activity feeds.

### Key Concepts

- **Bidirectional Relationships**: Creating a relationship automatically creates the reverse (brother ↔ sister)
- **Relationship Types**: Pre-configured types with reverse mappings (spouse ↔ spouse, parent ↔ child)
- **Groups**: Collections of contacts for batch operations (Family, Work, Book Club)
- **Call Logs**: Track communication frequency and duration
- **Life Events**: Timeline of significant moments (births, graduations, marriages)
- **Activity Feed**: Aggregated view of all interactions across time

---

## AI Usage Guidance

### For Relationships

- Always use `monica_relationship_type_list` first to get available types
- Relationships are bidirectional - creating "brother" may auto-create "sister"
- Use `monica_relationship_list` to show family tree or social network
- When user says "John is Emma's brother", this automatically creates the reverse relationship

### For Interactions

- Call logs track communication frequency - useful for "when did I last call?" questions
- Life events build a timeline - show with `monica_activity_feed_get`
- Activity feed shows everything - notes, calls, events, tasks, relationship changes
- Use pagination for contacts with extensive history

---

## Relationships (10 tools)

### 1. monica_relationship_create

Create a relationship between two contacts. Automatically creates the reverse relationship if the relationship type has a reverse configured (e.g., "brother" creates "sister" in reverse).

```json
{
  "name": "monica_relationship_create",
  "description": "Create a relationship between two contacts (automatically creates reverse relationship based on type configuration)",
  "inputSchema": {
    "type": "object",
    "properties": {
      "contact_id": {
        "type": "string",
        "format": "uuid",
        "description": "First contact UUID (the subject of the relationship)"
      },
      "other_contact_id": {
        "type": "string",
        "format": "uuid",
        "description": "Second contact UUID (the object of the relationship)"
      },
      "relationship_type_id": {
        "type": "string",
        "format": "uuid",
        "description": "Relationship type UUID from monica_relationship_type_list (e.g., 'brother', 'spouse', 'friend', 'colleague')"
      },
      "notes": {
        "type": "string",
        "maxLength": 65535,
        "description": "Optional notes about this specific relationship"
      }
    },
    "required": ["contact_id", "other_contact_id", "relationship_type_id"]
  }
}
```

**Response Example**:

```json
{
  "id": "rel-123e4567-e89b-12d3-a456-426614174000",
  "contact_id": "cnt-111",
  "other_contact_id": "cnt-222",
  "relationship_type": {
    "id": "type-brother",
    "name": "Brother",
    "reverse_type": "Sister"
  },
  "notes": "Met at college",
  "created_at": "2026-02-08T10:00:00Z",
  "_meta": {
    "reverse_relationship_created": true,
    "reverse_relationship_id": "rel-789"
  }
}
```

**AI Usage Hint**:

- "When creating 'John is Emma's brother', Monica automatically creates 'Emma is John's sister'"
- "Use for building family trees, organizational charts, or social networks"
- "Check monica_relationship_type_list first to get available types and their reverses"

---

### 2. monica_relationship_update

Update an existing relationship's notes or change the relationship type.

```json
{
  "name": "monica_relationship_update",
  "description": "Update an existing relationship between two contacts (notes or relationship type)",
  "inputSchema": {
    "type": "object",
    "properties": {
      "relationship_id": {
        "type": "string",
        "format": "uuid",
        "description": "Relationship UUID to update"
      },
      "relationship_type_id": {
        "type": "string",
        "format": "uuid",
        "description": "New relationship type UUID (updates reverse relationship if type changes)"
      },
      "notes": {
        "type": "string",
        "maxLength": 65535,
        "description": "Updated notes about this relationship"
      }
    },
    "required": ["relationship_id"],
    "additionalProperties": false
  }
}
```

**Response Example**:

```json
{
  "id": "rel-123",
  "contact_id": "cnt-111",
  "other_contact_id": "cnt-222",
  "relationship_type": {
    "id": "type-close-friend",
    "name": "Close Friend"
  },
  "notes": "Best friends since childhood",
  "updated_at": "2026-02-08T10:05:00Z",
  "_meta": {
    "reverse_relationship_updated": true
  }
}
```

**AI Usage Hint**:

- "Use when relationship type changes (friend → close friend, colleague → friend)"
- "Updating notes doesn't affect reverse relationship"
- "Changing relationship type updates both directions automatically"

---

### 3. monica_relationship_delete

Delete a relationship between two contacts. Also deletes the reverse relationship.

```json
{
  "name": "monica_relationship_delete",
  "description": "Delete a relationship between two contacts (also deletes reverse relationship)",
  "inputSchema": {
    "type": "object",
    "properties": {
      "relationship_id": {
        "type": "string",
        "format": "uuid",
        "description": "Relationship UUID to delete"
      }
    },
    "required": ["relationship_id"]
  }
}
```

**Response Example**:

```json
{
  "success": true,
  "deleted_at": "2026-02-08T10:10:00Z",
  "_meta": {
    "reverse_relationship_deleted": true,
    "reverse_relationship_id": "rel-789"
  }
}
```

**AI Usage Hint**:

- "Deletes both directions of the relationship"
- "Use monica_relationship_list to find the relationship_id first"
- "Permanent operation - cannot be undone"

---

### 4. monica_relationship_list

List all relationships for a contact, with optional filtering by relationship type.

```json
{
  "name": "monica_relationship_list",
  "description": "List all relationships for a contact with optional filtering by relationship type",
  "inputSchema": {
    "type": "object",
    "properties": {
      "contact_id": {
        "type": "string",
        "format": "uuid",
        "description": "Contact UUID to list relationships for"
      },
      "relationship_type_id": {
        "type": "string",
        "format": "uuid",
        "description": "Optional filter by relationship type UUID (e.g., only family, only friends)"
      },
      "page": {
        "type": "integer",
        "minimum": 1,
        "default": 1,
        "description": "Page number for pagination"
      },
      "per_page": {
        "type": "integer",
        "minimum": 1,
        "maximum": 100,
        "default": 20,
        "description": "Results per page (max 100)"
      }
    },
    "required": ["contact_id"]
  }
}
```

**Response Example**:

```json
{
  "data": [
    {
      "id": "rel-123",
      "relationship_type": {
        "id": "type-brother",
        "name": "Brother"
      },
      "other_contact": {
        "id": "cnt-222",
        "first_name": "Mike",
        "last_name": "Johnson",
        "avatar_url": "https://..."
      },
      "notes": "Younger brother",
      "created_at": "2025-01-15T00:00:00Z"
    },
    {
      "id": "rel-456",
      "relationship_type": {
        "id": "type-friend",
        "name": "Friend"
      },
      "other_contact": {
        "id": "cnt-333",
        "first_name": "Sarah",
        "last_name": "Williams"
      },
      "notes": "College roommate",
      "created_at": "2024-09-01T00:00:00Z"
    }
  ],
  "_meta": {
    "total": 12,
    "page": 1,
    "per_page": 20,
    "total_pages": 1
  }
}
```

**AI Usage Hint**:

- "Use to build family tree visualizations or social network graphs"
- "Filter by relationship_type_id to show only family, only friends, etc."
- "Combine with monica_contact_search to find mutual connections"

---

### 5. monica_relationship_type_list

List all available relationship types with their reverse mappings.

```json
{
  "name": "monica_relationship_type_list",
  "description": "List all available relationship types with their reverse mappings and categories",
  "inputSchema": {
    "type": "object",
    "properties": {
      "category": {
        "type": "string",
        "enum": ["family", "professional", "social", "other"],
        "description": "Optional filter by relationship category"
      }
    },
    "additionalProperties": false
  }
}
```

**Response Example**:

```json
{
  "data": [
    {
      "id": "type-brother",
      "name": "Brother",
      "reverse_type": "Sister",
      "reverse_type_id": "type-sister",
      "category": "family",
      "created_at": "2020-01-01T00:00:00Z"
    },
    {
      "id": "type-spouse",
      "name": "Spouse",
      "reverse_type": "Spouse",
      "reverse_type_id": "type-spouse",
      "category": "family",
      "is_symmetric": true
    },
    {
      "id": "type-manager",
      "name": "Manager",
      "reverse_type": "Direct Report",
      "reverse_type_id": "type-direct-report",
      "category": "professional"
    },
    {
      "id": "type-friend",
      "name": "Friend",
      "reverse_type": "Friend",
      "reverse_type_id": "type-friend",
      "category": "social",
      "is_symmetric": true
    }
  ],
  "_meta": {
    "total": 24
  }
}
```

**AI Usage Hint**:

- "Call this first before creating relationships to show available types"
- "Symmetric relationships (spouse, friend) use the same type for both directions"
- "Asymmetric relationships (parent/child, manager/report) have different reverse types"
- "Use category filter to show only relevant types in UI"

---

### 6. monica_group_create

Create a new group for organizing contacts (e.g., Family, Work, Book Club).

```json
{
  "name": "monica_group_create",
  "description": "Create a new group for organizing contacts (e.g., Family, Work, Book Club, Clients)",
  "inputSchema": {
    "type": "object",
    "properties": {
      "name": {
        "type": "string",
        "minLength": 1,
        "maxLength": 255,
        "description": "Group name (e.g., 'Family', 'College Friends', 'Work Team')"
      },
      "description": {
        "type": "string",
        "maxLength": 65535,
        "description": "Optional description of the group's purpose"
      }
    },
    "required": ["name"]
  }
}
```

**Response Example**:

```json
{
  "id": "grp-123e4567-e89b-12d3-a456-426614174000",
  "name": "Book Club",
  "description": "Monthly book club members",
  "contact_count": 0,
  "created_at": "2026-02-08T10:00:00Z",
  "updated_at": "2026-02-08T10:00:00Z"
}
```

**AI Usage Hint**:

- "Use groups to organize contacts for batch operations or filtering"
- "Common groups: Family, Close Friends, Work, Clients, Book Club, Gym Buddies"
- "After creating, use monica_group_add_contact to add members"

---

### 7. monica_group_add_contact

Add a contact to a group. Idempotent - safe to call multiple times.

```json
{
  "name": "monica_group_add_contact",
  "description": "Add a contact to a group (idempotent - safe to call if contact already in group)",
  "inputSchema": {
    "type": "object",
    "properties": {
      "group_id": {
        "type": "string",
        "format": "uuid",
        "description": "Group UUID from monica_group_list"
      },
      "contact_id": {
        "type": "string",
        "format": "uuid",
        "description": "Contact UUID to add to the group"
      }
    },
    "required": ["group_id", "contact_id"]
  }
}
```

**Response Example**:

```json
{
  "success": true,
  "group_id": "grp-123",
  "contact_id": "cnt-456",
  "added_at": "2026-02-08T10:05:00Z",
  "_meta": {
    "was_already_member": false,
    "group_contact_count": 8
  }
}
```

**AI Usage Hint**:

- "Use after monica_group_create to populate the group"
- "Safe to call multiple times - won't create duplicates"
- "Combine with monica_contact_search to add multiple contacts at once"

---

### 8. monica_group_remove_contact

Remove a contact from a group.

```json
{
  "name": "monica_group_remove_contact",
  "description": "Remove a contact from a group",
  "inputSchema": {
    "type": "object",
    "properties": {
      "group_id": {
        "type": "string",
        "format": "uuid",
        "description": "Group UUID"
      },
      "contact_id": {
        "type": "string",
        "format": "uuid",
        "description": "Contact UUID to remove from the group"
      }
    },
    "required": ["group_id", "contact_id"]
  }
}
```

**Response Example**:

```json
{
  "success": true,
  "group_id": "grp-123",
  "contact_id": "cnt-456",
  "removed_at": "2026-02-08T10:10:00Z",
  "_meta": {
    "group_contact_count": 7
  }
}
```

**AI Usage Hint**:

- "Use to remove contacts from groups without deleting the contact"
- "Returns success even if contact wasn't in the group"
- "Contact remains in Monica - only group membership is removed"

---

### 9. monica_group_list

List all groups with contact counts, or list contacts in a specific group.

```json
{
  "name": "monica_group_list",
  "description": "List all groups with contact counts, or list contacts in a specific group",
  "inputSchema": {
    "type": "object",
    "properties": {
      "group_id": {
        "type": "string",
        "format": "uuid",
        "description": "Optional: if provided, lists contacts in this group instead of listing all groups"
      },
      "page": {
        "type": "integer",
        "minimum": 1,
        "default": 1,
        "description": "Page number for pagination"
      },
      "per_page": {
        "type": "integer",
        "minimum": 1,
        "maximum": 100,
        "default": 20,
        "description": "Results per page (max 100)"
      }
    },
    "additionalProperties": false
  }
}
```

**Response Example (all groups)**:

```json
{
  "data": [
    {
      "id": "grp-123",
      "name": "Family",
      "description": "Immediate family members",
      "contact_count": 8,
      "created_at": "2024-01-15T00:00:00Z",
      "updated_at": "2026-02-01T00:00:00Z"
    },
    {
      "id": "grp-456",
      "name": "Book Club",
      "description": "Monthly book club members",
      "contact_count": 12,
      "created_at": "2025-06-20T00:00:00Z",
      "updated_at": "2026-01-30T00:00:00Z"
    }
  ],
  "_meta": {
    "total": 5,
    "page": 1,
    "per_page": 20,
    "total_pages": 1
  }
}
```

**Response Example (contacts in group)**:

```json
{
  "group": {
    "id": "grp-123",
    "name": "Family",
    "description": "Immediate family members",
    "contact_count": 8
  },
  "data": [
    {
      "id": "cnt-111",
      "first_name": "John",
      "last_name": "Doe",
      "email": "john@example.com",
      "added_to_group_at": "2024-01-15T00:00:00Z"
    },
    {
      "id": "cnt-222",
      "first_name": "Jane",
      "last_name": "Doe",
      "email": "jane@example.com",
      "added_to_group_at": "2024-01-15T00:00:00Z"
    }
  ],
  "_meta": {
    "total": 8,
    "page": 1,
    "per_page": 20,
    "total_pages": 1
  }
}
```

**AI Usage Hint**:

- "Call without group_id to list all groups"
- "Call with group_id to see members of a specific group"
- "Use contact_count to show group sizes without fetching members"

---

### 10. monica_group_delete

Delete a group. Does not delete the contacts, only the group.

```json
{
  "name": "monica_group_delete",
  "description": "Delete a group (does not delete the contacts, only the group organization)",
  "inputSchema": {
    "type": "object",
    "properties": {
      "group_id": {
        "type": "string",
        "format": "uuid",
        "description": "Group UUID to delete"
      }
    },
    "required": ["group_id"]
  }
}
```

**Response Example**:

```json
{
  "success": true,
  "deleted_at": "2026-02-08T10:15:00Z",
  "_meta": {
    "contacts_were_not_deleted": true,
    "former_contact_count": 12
  }
}
```

**AI Usage Hint**:

- "Deletes only the group, not the contacts in it"
- "Permanent operation - cannot be undone"
- "Use monica_group_list to find the group_id first"

---

## Interactions (10 tools)

### 11. monica_call_log_create

Log a phone call with a contact, including duration and optional reason.

```json
{
  "name": "monica_call_log_create",
  "description": "Log a phone call with a contact, including duration, timestamp, and optional reason",
  "inputSchema": {
    "type": "object",
    "properties": {
      "contact_id": {
        "type": "string",
        "format": "uuid",
        "description": "Contact UUID who was called or who called"
      },
      "called_at": {
        "type": "string",
        "format": "date-time",
        "description": "When the call happened (ISO 8601). Defaults to now if omitted. Can be past dates for logging old calls."
      },
      "duration_minutes": {
        "type": "integer",
        "minimum": 1,
        "maximum": 1440,
        "description": "Call duration in minutes (1-1440, max 24 hours)"
      },
      "call_reason_id": {
        "type": "string",
        "format": "uuid",
        "description": "Optional call reason UUID (e.g., 'birthday', 'check-in', 'emergency')"
      },
      "description": {
        "type": "string",
        "maxLength": 65535,
        "description": "Optional notes about what was discussed during the call"
      }
    },
    "required": ["contact_id"]
  }
}
```

**Response Example**:

```json
{
  "id": "call-123e4567-e89b-12d3-a456-426614174000",
  "contact_id": "cnt-456",
  "called_at": "2026-02-08T10:00:00Z",
  "duration_minutes": 30,
  "call_reason": {
    "id": "reason-birthday",
    "name": "Birthday"
  },
  "description": "Called to wish happy birthday, discussed upcoming reunion",
  "created_at": "2026-02-08T10:30:00Z",
  "updated_at": "2026-02-08T10:30:00Z"
}
```

**AI Usage Hint**:

- "Use to track communication frequency - 'when did I last call Mom?'"
- "Duration helps identify deep vs. quick check-in calls"
- "Defaults to current time if called_at not provided"
- "Combine with monica_activity_feed_get to see call history timeline"

---

### 12. monica_call_log_update

Update an existing call log entry.

```json
{
  "name": "monica_call_log_update",
  "description": "Update an existing call log entry (duration, reason, or description)",
  "inputSchema": {
    "type": "object",
    "properties": {
      "call_log_id": {
        "type": "string",
        "format": "uuid",
        "description": "Call log UUID to update"
      },
      "called_at": {
        "type": "string",
        "format": "date-time",
        "description": "Update when the call happened (ISO 8601)"
      },
      "duration_minutes": {
        "type": "integer",
        "minimum": 1,
        "maximum": 1440,
        "description": "Update call duration in minutes (1-1440)"
      },
      "call_reason_id": {
        "type": "string",
        "format": "uuid",
        "description": "Update call reason UUID"
      },
      "description": {
        "type": "string",
        "maxLength": 65535,
        "description": "Update notes about the call"
      }
    },
    "required": ["call_log_id"],
    "additionalProperties": false
  }
}
```

**Response Example**:

```json
{
  "id": "call-123",
  "contact_id": "cnt-456",
  "called_at": "2026-02-08T10:00:00Z",
  "duration_minutes": 45,
  "call_reason": {
    "id": "reason-check-in",
    "name": "Check-in"
  },
  "description": "Long catch-up call, discussed vacation plans and work updates",
  "updated_at": "2026-02-08T11:00:00Z"
}
```

**AI Usage Hint**:

- "Use to correct duration or add notes after the fact"
- "Can change call reason if initial categorization was wrong"
- "Use monica_call_log_list to find the call_log_id first"

---

### 13. monica_call_log_delete

Delete a call log entry.

```json
{
  "name": "monica_call_log_delete",
  "description": "Delete a call log entry (removes from activity history)",
  "inputSchema": {
    "type": "object",
    "properties": {
      "call_log_id": {
        "type": "string",
        "format": "uuid",
        "description": "Call log UUID to delete"
      }
    },
    "required": ["call_log_id"]
  }
}
```

**Response Example**:

```json
{
  "success": true,
  "deleted_at": "2026-02-08T10:30:00Z"
}
```

**AI Usage Hint**:

- "Use to remove duplicate or mistaken call logs"
- "Permanent operation - cannot be undone"
- "Removes from activity feed and contact timeline"

---

### 14. monica_call_log_list

List call logs for a contact with date range filtering and pagination.

```json
{
  "name": "monica_call_log_list",
  "description": "List call logs for a contact with optional date range filtering",
  "inputSchema": {
    "type": "object",
    "properties": {
      "contact_id": {
        "type": "string",
        "format": "uuid",
        "description": "Contact UUID to list call logs for"
      },
      "start_date": {
        "type": "string",
        "format": "date",
        "description": "Optional start date for filtering (YYYY-MM-DD, inclusive)"
      },
      "end_date": {
        "type": "string",
        "format": "date",
        "description": "Optional end date for filtering (YYYY-MM-DD, inclusive)"
      },
      "page": {
        "type": "integer",
        "minimum": 1,
        "default": 1,
        "description": "Page number for pagination"
      },
      "per_page": {
        "type": "integer",
        "minimum": 1,
        "maximum": 100,
        "default": 20,
        "description": "Results per page (max 100)"
      }
    },
    "required": ["contact_id"]
  }
}
```

**Response Example**:

```json
{
  "data": [
    {
      "id": "call-123",
      "contact_id": "cnt-456",
      "called_at": "2026-02-08T10:00:00Z",
      "duration_minutes": 30,
      "call_reason": {
        "id": "reason-birthday",
        "name": "Birthday"
      },
      "description": "Birthday wishes and catch-up",
      "created_at": "2026-02-08T10:30:00Z"
    },
    {
      "id": "call-456",
      "contact_id": "cnt-456",
      "called_at": "2026-01-15T14:00:00Z",
      "duration_minutes": 15,
      "call_reason": {
        "id": "reason-check-in",
        "name": "Check-in"
      },
      "description": "Quick check-in",
      "created_at": "2026-01-15T14:15:00Z"
    }
  ],
  "_meta": {
    "total": 24,
    "page": 1,
    "per_page": 20,
    "total_pages": 2,
    "total_duration_minutes": 720,
    "average_call_duration_minutes": 30
  }
}
```

**AI Usage Hint**:

- "Use date filters to answer 'how often did I call last month?'"
- "Total duration and average in \_meta help identify communication patterns"
- "Sort by called_at descending to see most recent calls first"

---

### 15. monica_life_event_create

Create a life event for a contact (graduation, marriage, birth, job change, etc.).

```json
{
  "name": "monica_life_event_create",
  "description": "Create a life event for a contact (graduation, marriage, birth, new job, etc.) to build their timeline",
  "inputSchema": {
    "type": "object",
    "properties": {
      "contact_id": {
        "type": "string",
        "format": "uuid",
        "description": "Contact UUID the life event belongs to"
      },
      "life_event_type_id": {
        "type": "string",
        "format": "uuid",
        "description": "Type of life event UUID (graduation, marriage, birth, new job, etc.)"
      },
      "happened_at": {
        "type": "string",
        "format": "date",
        "description": "When the event happened (YYYY-MM-DD). Can be past dates for historical events."
      },
      "title": {
        "type": "string",
        "maxLength": 255,
        "description": "Brief title of the event (e.g., 'Started at TechCorp', 'Married Sarah')"
      },
      "summary": {
        "type": "string",
        "maxLength": 65535,
        "description": "Detailed description of the life event"
      },
      "emotion_id": {
        "type": "string",
        "format": "uuid",
        "description": "Optional emotion associated with this event (happy, sad, anxious, excited)"
      }
    },
    "required": ["contact_id", "life_event_type_id", "happened_at", "title"]
  }
}
```

**Response Example**:

```json
{
  "id": "event-123e4567-e89b-12d3-a456-426614174000",
  "contact_id": "cnt-456",
  "life_event_type": {
    "id": "type-new-job",
    "name": "New Job"
  },
  "happened_at": "2026-02-01",
  "title": "Started at TechCorp",
  "summary": "Joined TechCorp as Senior Software Engineer. 20% salary increase, remote work options.",
  "emotion": {
    "id": "emotion-excited",
    "name": "Excited"
  },
  "created_at": "2026-02-08T10:00:00Z",
  "updated_at": "2026-02-08T10:00:00Z"
}
```

**AI Usage Hint**:

- "Use to build a timeline of significant moments in someone's life"
- "Can add historical events - 'Emma graduated college in 2015'"
- "Combine with monica_activity_feed_get to see chronological life story"
- "Emotion tracking helps remember context for conversations"

---

### 16. monica_life_event_update

Update an existing life event.

```json
{
  "name": "monica_life_event_update",
  "description": "Update an existing life event (date, title, summary, or emotion)",
  "inputSchema": {
    "type": "object",
    "properties": {
      "life_event_id": {
        "type": "string",
        "format": "uuid",
        "description": "Life event UUID to update"
      },
      "life_event_type_id": {
        "type": "string",
        "format": "uuid",
        "description": "Update event type UUID"
      },
      "happened_at": {
        "type": "string",
        "format": "date",
        "description": "Update when the event happened (YYYY-MM-DD)"
      },
      "title": {
        "type": "string",
        "maxLength": 255,
        "description": "Update event title"
      },
      "summary": {
        "type": "string",
        "maxLength": 65535,
        "description": "Update detailed description"
      },
      "emotion_id": {
        "type": "string",
        "format": "uuid",
        "description": "Update emotion associated with this event"
      }
    },
    "required": ["life_event_id"],
    "additionalProperties": false
  }
}
```

**Response Example**:

```json
{
  "id": "event-123",
  "contact_id": "cnt-456",
  "life_event_type": {
    "id": "type-new-job",
    "name": "New Job"
  },
  "happened_at": "2026-02-01",
  "title": "Started at TechCorp as Senior Engineer",
  "summary": "Joined TechCorp as Senior Software Engineer. 20% salary increase, remote work, stock options.",
  "emotion": {
    "id": "emotion-excited",
    "name": "Excited"
  },
  "updated_at": "2026-02-08T11:00:00Z"
}
```

**AI Usage Hint**:

- "Use to add more details as you learn them"
- "Can correct dates if initial information was inaccurate"
- "Update emotion if understanding of event changes over time"

---

### 17. monica_life_event_delete

Delete a life event from a contact's timeline.

```json
{
  "name": "monica_life_event_delete",
  "description": "Delete a life event from a contact's timeline",
  "inputSchema": {
    "type": "object",
    "properties": {
      "life_event_id": {
        "type": "string",
        "format": "uuid",
        "description": "Life event UUID to delete"
      }
    },
    "required": ["life_event_id"]
  }
}
```

**Response Example**:

```json
{
  "success": true,
  "deleted_at": "2026-02-08T10:30:00Z"
}
```

**AI Usage Hint**:

- "Use to remove duplicate or incorrect life events"
- "Permanent operation - cannot be undone"
- "Removes from activity feed and contact timeline"

---

### 18. monica_life_event_list

List life events for a contact with date range filtering.

```json
{
  "name": "monica_life_event_list",
  "description": "List life events for a contact with optional date range filtering (builds timeline)",
  "inputSchema": {
    "type": "object",
    "properties": {
      "contact_id": {
        "type": "string",
        "format": "uuid",
        "description": "Contact UUID to list life events for"
      },
      "life_event_type_id": {
        "type": "string",
        "format": "uuid",
        "description": "Optional filter by life event type"
      },
      "start_date": {
        "type": "string",
        "format": "date",
        "description": "Optional start date for filtering (YYYY-MM-DD, inclusive)"
      },
      "end_date": {
        "type": "string",
        "format": "date",
        "description": "Optional end date for filtering (YYYY-MM-DD, inclusive)"
      },
      "page": {
        "type": "integer",
        "minimum": 1,
        "default": 1,
        "description": "Page number for pagination"
      },
      "per_page": {
        "type": "integer",
        "minimum": 1,
        "maximum": 100,
        "default": 20,
        "description": "Results per page (max 100)"
      }
    },
    "required": ["contact_id"]
  }
}
```

**Response Example**:

```json
{
  "data": [
    {
      "id": "event-123",
      "contact_id": "cnt-456",
      "life_event_type": {
        "id": "type-new-job",
        "name": "New Job"
      },
      "happened_at": "2026-02-01",
      "title": "Started at TechCorp",
      "summary": "Joined as Senior Software Engineer",
      "emotion": {
        "id": "emotion-excited",
        "name": "Excited"
      },
      "created_at": "2026-02-08T10:00:00Z"
    },
    {
      "id": "event-456",
      "contact_id": "cnt-456",
      "life_event_type": {
        "id": "type-graduation",
        "name": "Graduation"
      },
      "happened_at": "2015-06-15",
      "title": "Graduated from MIT",
      "summary": "BS in Computer Science, magna cum laude",
      "emotion": {
        "id": "emotion-proud",
        "name": "Proud"
      },
      "created_at": "2025-01-10T00:00:00Z"
    }
  ],
  "_meta": {
    "total": 8,
    "page": 1,
    "per_page": 20,
    "total_pages": 1
  }
}
```

**AI Usage Hint**:

- "Returns events in chronological order (oldest to newest) by default"
- "Use to build timeline visualizations of someone's life"
- "Filter by type to show only career events, family events, etc."

---

### 19. monica_activity_feed_get

Get aggregated activity feed for a single contact (notes, calls, events, tasks, relationships).

```json
{
  "name": "monica_activity_feed_get",
  "description": "Get aggregated activity feed for a single contact showing all interactions (notes, calls, life events, tasks, relationship changes) in chronological order",
  "inputSchema": {
    "type": "object",
    "properties": {
      "contact_id": {
        "type": "string",
        "format": "uuid",
        "description": "Contact UUID to get activity feed for"
      },
      "start_date": {
        "type": "string",
        "format": "date",
        "description": "Optional start date for filtering (YYYY-MM-DD, inclusive)"
      },
      "end_date": {
        "type": "string",
        "format": "date",
        "description": "Optional end date for filtering (YYYY-MM-DD, inclusive)"
      },
      "activity_types": {
        "type": "array",
        "items": {
          "type": "string",
          "enum": ["note", "call", "life_event", "task", "relationship", "contact_update"]
        },
        "description": "Optional filter by activity types (default: all types)"
      },
      "page": {
        "type": "integer",
        "minimum": 1,
        "default": 1,
        "description": "Page number for pagination"
      },
      "per_page": {
        "type": "integer",
        "minimum": 1,
        "maximum": 100,
        "default": 20,
        "description": "Results per page (max 100)"
      }
    },
    "required": ["contact_id"]
  }
}
```

**Response Example**:

```json
{
  "contact": {
    "id": "cnt-456",
    "first_name": "Emma",
    "last_name": "Johnson"
  },
  "activities": [
    {
      "type": "note",
      "timestamp": "2026-02-08T10:30:00Z",
      "summary": "Added note about coffee preferences",
      "entity_id": "note-789",
      "data": {
        "title": "Coffee Meeting Notes",
        "body_preview": "Prefers oat milk lattes, no sugar..."
      }
    },
    {
      "type": "call",
      "timestamp": "2026-02-07T15:00:00Z",
      "summary": "30-minute phone call about birthday plans",
      "entity_id": "call-456",
      "data": {
        "duration_minutes": 30,
        "call_reason": "Birthday"
      }
    },
    {
      "type": "life_event",
      "timestamp": "2026-02-01T00:00:00Z",
      "summary": "Started new job at TechCorp",
      "entity_id": "event-123",
      "data": {
        "title": "Started at TechCorp",
        "life_event_type": "New Job",
        "emotion": "Excited"
      }
    },
    {
      "type": "task",
      "timestamp": "2026-01-30T09:00:00Z",
      "summary": "Completed task: Send birthday card",
      "entity_id": "task-321",
      "data": {
        "title": "Send birthday card",
        "status": "completed"
      }
    },
    {
      "type": "relationship",
      "timestamp": "2026-01-15T00:00:00Z",
      "summary": "Added relationship: Sister",
      "entity_id": "rel-111",
      "data": {
        "relationship_type": "Sister",
        "other_contact_name": "Sarah Johnson"
      }
    }
  ],
  "_meta": {
    "total": 45,
    "page": 1,
    "per_page": 20,
    "total_pages": 3,
    "date_range": {
      "earliest_activity": "2024-03-15T00:00:00Z",
      "latest_activity": "2026-02-08T10:30:00Z"
    }
  }
}
```

**AI Usage Hint**:

- "Shows complete interaction history in one unified timeline"
- "Use to answer 'what's my history with Emma?' or 'show me everything about John'"
- "Filter by activity_types to see only calls, or only life events, etc."
- "Chronologically sorted (most recent first) for easy scanning"

---

### 20. monica_activity_feed_list

Get activity feed across all contacts or filtered by group (global timeline view).

```json
{
  "name": "monica_activity_feed_list",
  "description": "Get activity feed across all contacts or filtered by group (global timeline view of all interactions)",
  "inputSchema": {
    "type": "object",
    "properties": {
      "group_id": {
        "type": "string",
        "format": "uuid",
        "description": "Optional filter by group UUID (e.g., show only Family activities)"
      },
      "start_date": {
        "type": "string",
        "format": "date",
        "description": "Optional start date for filtering (YYYY-MM-DD, inclusive)"
      },
      "end_date": {
        "type": "string",
        "format": "date",
        "description": "Optional end date for filtering (YYYY-MM-DD, inclusive)"
      },
      "activity_types": {
        "type": "array",
        "items": {
          "type": "string",
          "enum": ["note", "call", "life_event", "task", "relationship", "contact_update"]
        },
        "description": "Optional filter by activity types (default: all types)"
      },
      "page": {
        "type": "integer",
        "minimum": 1,
        "default": 1,
        "description": "Page number for pagination"
      },
      "per_page": {
        "type": "integer",
        "minimum": 1,
        "maximum": 100,
        "default": 20,
        "description": "Results per page (max 100)"
      }
    },
    "additionalProperties": false
  }
}
```

**Response Example**:

```json
{
  "activities": [
    {
      "type": "note",
      "timestamp": "2026-02-08T10:30:00Z",
      "summary": "Added note for Emma Johnson about coffee preferences",
      "entity_id": "note-789",
      "contact": {
        "id": "cnt-456",
        "first_name": "Emma",
        "last_name": "Johnson"
      },
      "data": {
        "title": "Coffee Meeting Notes",
        "body_preview": "Prefers oat milk lattes..."
      }
    },
    {
      "type": "call",
      "timestamp": "2026-02-08T09:00:00Z",
      "summary": "15-minute call with John Doe",
      "entity_id": "call-999",
      "contact": {
        "id": "cnt-111",
        "first_name": "John",
        "last_name": "Doe"
      },
      "data": {
        "duration_minutes": 15,
        "call_reason": "Check-in"
      }
    },
    {
      "type": "life_event",
      "timestamp": "2026-02-07T00:00:00Z",
      "summary": "Sarah Williams got married",
      "entity_id": "event-888",
      "contact": {
        "id": "cnt-333",
        "first_name": "Sarah",
        "last_name": "Williams"
      },
      "data": {
        "title": "Married Alex Thompson",
        "life_event_type": "Marriage",
        "emotion": "Joyful"
      }
    }
  ],
  "_meta": {
    "total": 156,
    "page": 1,
    "per_page": 20,
    "total_pages": 8,
    "filters_applied": {
      "group_id": null,
      "start_date": "2026-02-01",
      "end_date": "2026-02-08",
      "activity_types": ["note", "call", "life_event"]
    }
  }
}
```

**AI Usage Hint**:

- "Use to see what's happening across your entire network"
- "Filter by group_id to see 'what's new with my family?' or 'work team updates?'"
- "Great for dashboard views or daily summaries"
- "Combine with date filters for 'show me this week's activities'"

---

## Summary Statistics

| Category          | Tools  | Key Operations                                              |
| ----------------- | ------ | ----------------------------------------------------------- |
| **Relationships** | 10     | Create (bidirectional), update, delete, list, types, groups |
| **Interactions**  | 10     | Call logs, life events, activity feeds (single & global)    |
| **Total**         | **20** | Complete relationship & interaction tracking                |

## Schema Features

- ✅ **Bidirectional Relationships**: Automatic reverse relationship creation
- ✅ **Duration Tracking**: Call logs with minute-level precision
- ✅ **Timeline Building**: Life events with historical dates
- ✅ **Activity Aggregation**: Unified feed across all interaction types
- ✅ **Group Organization**: Collections for batch operations and filtering
- ✅ **Rich Metadata**: Emotions, reasons, categories for context
- ✅ **Pagination**: All list operations support paging
- ✅ **Date Filtering**: Range queries for historical analysis

## Integration Points

### With Contact Tools (Part 1)

- `contact_id` references from `monica_contact_create`
- Activity feeds aggregate contact updates

### With Notes Tools (Part 2)

- Activity feeds include note creation/updates
- Notes appear in chronological timeline

### With Tasks Tools (Part 3)

- Activity feeds show task completions
- Task assignments linked to relationships

### With Document Tools (Part 5)

- Life events can reference documents (diplomas, certificates)
- Call logs can link to meeting notes documents

### With Address/Label Tools (Part 6)

- Group filtering combines with label filtering
- Contact addresses shown in relationship lists

---

## Implementation Priority

1. **Phase 1 (Core)**: `relationship_create`, `relationship_list`, `relationship_type_list`
2. **Phase 2 (Groups)**: `group_create`, `group_add_contact`, `group_list`
3. **Phase 3 (Interactions)**: `call_log_create`, `call_log_list`, `life_event_create`, `life_event_list`
4. **Phase 4 (Feeds)**: `activity_feed_get`, `activity_feed_list`
5. **Phase 5 (Polish)**: Update/delete operations for all entities

---

**Document Stats**:

- Total tools: 20
- Average lines per tool: ~65
- Total document length: ~1,370 lines
- Schema completeness: 100%

**Next**: TOOL_SCHEMAS_PART5_DOCUMENTS.md (File attachments, photos, document management)
