# Tool-to-Service Mapping: Notes & Tasks Tools

**Version**: 1.0  
**Date**: February 8, 2026  
**Status**: Design Reference  
**Epic**: EPIC-002 (MCP Server Implementation)

## Purpose

This document provides complete mappings from MCP tools to Monica services for all 10 Notes & Tasks tools. Each mapping includes parameter transformations, context-aware resolution, response formats, error handling, and context updates required for implementation.

## Table of Contents

1. [monica_note_create](#1-monica_note_create) (Context-Aware)
2. [monica_note_update](#2-monica_note_update)
3. [monica_note_delete](#3-monica_note_delete)
4. [monica_note_list](#4-monica_note_list)
5. [monica_task_create](#5-monica_task_create) (Context-Aware)
6. [monica_task_update](#6-monica_task_update)
7. [monica_task_toggle_complete](#7-monica_task_toggle_complete)
8. [monica_task_delete](#8-monica_task_delete)
9. [monica_reminder_create](#9-monica_reminder_create) (Context-Aware)
10. [monica_reminder_list](#10-monica_reminder_list)

---

## 1. monica_note_create

**Monica Service**: `App\Domains\Contact\ManageNotes\Services\CreateNote`

**Description**: Creates a note for a contact. This is a **context-aware tool** that can infer contact_id from recent conversation context.

**Parameter Mapping**:

| MCP Parameter | Monica Parameter | Transformation        | Required | Notes                                         |
| ------------- | ---------------- | --------------------- | -------- | --------------------------------------------- |
| contact_id    | contact_id       | Context resolution    | No\*     | \*Can be resolved from recent contact context |
| vault_id      | vault_id         | From contact context  | No\*     | \*Auto-resolved with contact_id               |
| title         | title            | Direct copy (string)  | No       | Optional note title                           |
| body          | body             | Direct copy (string)  | Yes      | Note content (max 65,535 chars)               |
| emotion_id    | emotion_id       | Direct copy (integer) | No       | Optional emotion tag                          |
| -             | account_id       | From user->account_id | Yes      | Auto-injected                                 |
| -             | author_id        | From user->id         | Yes      | Auto-injected                                 |

**Context Resolution (Special Feature)**:

This tool demonstrates the **context-aware** capability of the MCP server. When the AI client doesn't provide contact_id, the system resolves it from conversation context.

```php
// In MonicaServiceAdapter::createNote()
public function createNote(User $user, array $args, ConversationContext $context): Note
{
    // Step 1: Check if contact_id is provided
    if (!isset($args['contact_id'])) {
        // Step 2: Attempt to resolve from context
        $recentContact = $context->getMostRecentEntity('contact');

        if (!$recentContact) {
            // No context available - ask user to clarify
            throw new NoContextException(
                "Which contact should this note be for? Please specify the contact name or ID.",
                [
                    'suggestions' => [
                        "Say: 'Add a note to John Doe about coffee'",
                        "Or first: 'Show me John Doe's profile'",
                    ],
                ]
            );
        }

        // Step 3: Use context to fill in missing parameters
        $args['contact_id'] = $recentContact['id'];
        $args['vault_id'] = $recentContact['vault_id'];
    }

    // Step 4: Proceed with service call
    $serviceParams = [
        'account_id' => $user->account_id,
        'vault_id' => $args['vault_id'],
        'author_id' => $user->id,
        'contact_id' => $args['contact_id'],
        'title' => $args['title'] ?? null,
        'body' => $args['body'],
        'emotion_id' => $args['emotion_id'] ?? null,
    ];

    $service = new CreateNote();
    $note = $service->execute($serviceParams);

    return $note;
}
```

**Context Resolution Flow**:

```
User: "Add a note that she loves dark roast coffee"

MCP Server:
1. Detects missing contact_id
2. Queries context: getMostRecentEntity('contact')
3. Finds: Emma Thompson (created 2 minutes ago)
4. Resolves: contact_id → emma-uuid, vault_id → work-vault-uuid
5. Creates note: "loves dark roast coffee" for Emma
6. Returns: "Note added to Emma Thompson"
```

**Service Response**:

```php
// Returns: Note model instance
$note->id              // integer (auto-increment)
$note->contact_id      // UUID string
$note->vault_id        // UUID string
$note->author_id       // UUID string
$note->title           // string|null
$note->body            // string
$note->emotion_id      // integer|null
$note->created_at      // Carbon datetime
$note->updated_at      // Carbon datetime
```

**Response Formatting (MCP)**:

```json
{
  "content": [
    {
      "type": "text",
      "text": "Note added to Emma Thompson:\n\nLoves dark roast coffee"
    }
  ],
  "_meta": {
    "note_id": 123,
    "contact_id": "9d8f7a6b-5c4e-3d2f-1a0b-9c8e7d6f5a4b",
    "contact_name": "Emma Thompson",
    "operation": "CREATE",
    "operation_id": "op-uuid-12345",
    "undoable": true,
    "context_resolved": true,
    "resolved_params": ["contact_id", "vault_id"],
    "timestamp": "2026-02-08T15:30:00Z"
  }
}
```

**Possible Errors**:

| Monica Exception       | MCP Error Code | Scenario                     | Recovery                                           |
| ---------------------- | -------------- | ---------------------------- | -------------------------------------------------- |
| NoContextException     | -32010         | No recent contact in context | Prompt user to specify contact name                |
| AmbiguousException     | -32011         | Multiple recent contacts     | Prompt user to clarify which contact               |
| ValidationException    | -32004         | Missing body or invalid data | Validate body is present and < 65535 chars         |
| ModelNotFoundException | -32003         | Contact/vault doesn't exist  | Check IDs, refresh context                         |
| PermissionException    | -32002         | User lacks EDIT permission   | Use monica_vault_list to check permissions         |
| ServiceException       | -32005         | Invalid emotion_id           | Use monica_metadata_get to fetch valid emotion IDs |

**Context Updates**:

```php
// After successful note creation
$context->addRecentEntity(
    type: 'note',
    id: $note->id,
    name: Str::limit($note->body, 30),
    contactId: $note->contact_id,
    confidence: 100
);

$context->logOperation([
    'type' => 'CREATE',
    'entity' => 'note',
    'id' => $note->id,
    'parent_id' => $note->contact_id,
    'undoable' => true,
    'undo_service' => DestroyNote::class,
    'context_resolved' => !isset($originalArgs['contact_id']),
]);
```

**Database Queries**: ~7 queries

1. SELECT user (authentication)
2. SELECT vault (if not from context)
3. SELECT vault_user (permission check)
4. SELECT contact (permission + context)
5. SELECT emotion (if emotion_id provided)
6. INSERT note
7. UPDATE contact.last_updated_at
8. INSERT contact_feed_item

**Related Tools**:

- `monica_note_update` - Update note content
- `monica_note_delete` - Remove note
- `monica_contact_get` - View contact with all notes

---

## 2. monica_note_update

**Monica Service**: `App\Domains\Contact\ManageNotes\Services\UpdateNote`

**Description**: Updates an existing note's title, body, or emotion. Does not support moving notes between contacts.

**Parameter Mapping**:

| MCP Parameter | Monica Parameter | Transformation        | Required | Notes                                |
| ------------- | ---------------- | --------------------- | -------- | ------------------------------------ |
| note_id       | note_id          | Direct copy (integer) | Yes      | ID of note to update                 |
| contact_id    | contact_id       | Direct copy (UUID)    | Yes      | For permission checking              |
| vault_id      | vault_id         | Direct copy (UUID)    | Yes      | For permission checking              |
| title         | title            | Direct copy (string)  | No       | Updated title (pass null to clear)   |
| body          | body             | Direct copy (string)  | Yes      | Updated content                      |
| emotion_id    | emotion_id       | Direct copy (integer) | No       | Updated emotion (pass null to clear) |
| -             | account_id       | From user->account_id | Yes      | Auto-injected                        |
| -             | author_id        | From user->id         | Yes      | Auto-injected                        |

**Parameter Transformation Code**:

```php
// In MonicaServiceAdapter::updateNote()
public function updateNote(User $user, array $args): Note
{
    $serviceParams = [
        'account_id' => $user->account_id,
        'vault_id' => $args['vault_id'],
        'author_id' => $user->id,
        'contact_id' => $args['contact_id'],
        'note_id' => $args['note_id'],
        'title' => $args['title'] ?? null,
        'body' => $args['body'],
        'emotion_id' => $args['emotion_id'] ?? null,
    ];

    $service = new UpdateNote();
    $note = $service->execute($serviceParams);

    return $note;
}
```

**Service Response**:

```php
// Returns: Updated Note model
// Same structure as note_create
```

**Response Formatting (MCP)**:

```json
{
  "content": [
    {
      "type": "text",
      "text": "Note updated for Emma Thompson"
    }
  ],
  "_meta": {
    "note_id": 123,
    "contact_id": "9d8f7a6b-5c4e-3d2f-1a0b-9c8e7d6f5a4b",
    "contact_name": "Emma Thompson",
    "operation": "UPDATE",
    "operation_id": "op-uuid-67890",
    "undoable": false,
    "timestamp": "2026-02-08T15:35:00Z"
  }
}
```

**Possible Errors**:

| Monica Exception       | MCP Error Code | Scenario                   | Recovery                     |
| ---------------------- | -------------- | -------------------------- | ---------------------------- |
| ModelNotFoundException | -32003         | Note doesn't exist         | Check note_id                |
| ValidationException    | -32004         | Missing body or too long   | Validate body < 65535 chars  |
| PermissionException    | -32002         | User lacks EDIT permission | Check permissions            |
| ServiceException       | -32005         | Invalid emotion_id         | Use valid emotion_id or null |

**Context Updates**:

```php
$context->addRecentEntity('note', $note->id, Str::limit($note->body, 30));
```

**Database Queries**: ~8 queries

1. SELECT user
2. SELECT vault
3. SELECT vault_user
4. SELECT contact
5. SELECT note (existing record)
6. SELECT emotion (if emotion_id provided)
7. UPDATE note
8. UPDATE contact.last_updated_at
9. UPDATE contact_feed_item

**Related Tools**:

- `monica_note_create` - Create new note
- `monica_note_delete` - Remove note

---

## 3. monica_note_delete

**Monica Service**: `App\Domains\Contact\ManageNotes\Services\DestroyNote`

**Description**: Permanently deletes a note. This operation is not undoable.

**Parameter Mapping**:

| MCP Parameter | Monica Parameter | Transformation        | Required | Notes                   |
| ------------- | ---------------- | --------------------- | -------- | ----------------------- |
| note_id       | note_id          | Direct copy (integer) | Yes      | ID of note to delete    |
| contact_id    | contact_id       | Direct copy (UUID)    | Yes      | For permission checking |
| vault_id      | vault_id         | Direct copy (UUID)    | Yes      | For permission checking |
| -             | account_id       | From user->account_id | Yes      | Auto-injected           |
| -             | author_id        | From user->id         | Yes      | Auto-injected           |

**Parameter Transformation Code**:

```php
// In MonicaServiceAdapter::deleteNote()
public function deleteNote(User $user, array $args): void
{
    $serviceParams = [
        'account_id' => $user->account_id,
        'vault_id' => $args['vault_id'],
        'author_id' => $user->id,
        'contact_id' => $args['contact_id'],
        'note_id' => $args['note_id'],
    ];

    $service = new DestroyNote();
    $service->execute($serviceParams);
}
```

**Service Response**:

```php
// Returns: void
```

**Response Formatting (MCP)**:

```json
{
  "content": [
    {
      "type": "text",
      "text": "Note deleted from Emma Thompson"
    }
  ],
  "_meta": {
    "note_id": 123,
    "contact_id": "9d8f7a6b-5c4e-3d2f-1a0b-9c8e7d6f5a4b",
    "operation": "DELETE",
    "operation_id": "op-uuid-99999",
    "undoable": false,
    "timestamp": "2026-02-08T15:40:00Z"
  }
}
```

**Possible Errors**:

| Monica Exception       | MCP Error Code | Scenario                   | Recovery                      |
| ---------------------- | -------------- | -------------------------- | ----------------------------- |
| ModelNotFoundException | -32003         | Note doesn't exist         | Already deleted or invalid ID |
| PermissionException    | -32002         | User lacks EDIT permission | Check permissions             |

**Context Updates**:

```php
$context->removeRecentEntity('note', $args['note_id']);
$context->logOperation([
    'type' => 'DELETE',
    'entity' => 'note',
    'id' => $args['note_id'],
    'undoable' => false,
]);
```

**Database Queries**: ~7 queries

1. SELECT user
2. SELECT vault
3. SELECT vault_user
4. SELECT contact
5. SELECT note (verify exists)
6. DELETE note
7. DELETE contact_feed_item (cascade)
8. UPDATE contact.last_updated_at

**Related Tools**:

- `monica_note_create` - Create new note

---

## 4. monica_note_list

**Monica Service**: Direct query (no dedicated service)

**Description**: Lists all notes for a contact with optional pagination and filtering.

**Parameter Mapping**:

| MCP Parameter | Monica Parameter | Transformation     | Required | Notes                     |
| ------------- | ---------------- | ------------------ | -------- | ------------------------- |
| contact_id    | contact_id       | Direct copy (UUID) | Yes      | Contact to list notes for |
| vault_id      | vault_id         | Direct copy (UUID) | Yes      | For permission checking   |
| limit         | -                | Apply in query     | No       | Default: 50, Max: 200     |
| offset        | -                | Apply in query     | No       | For pagination            |

**Parameter Transformation Code**:

```php
// In MonicaServiceAdapter::listNotes()
public function listNotes(User $user, array $args): array
{
    $vault = Vault::findOrFail($args['vault_id']);
    $contact = Contact::where('id', $args['contact_id'])
        ->where('vault_id', $vault->id)
        ->firstOrFail();

    // Check permission
    $vaultUser = $user->vaults()
        ->where('vaults.id', $vault->id)
        ->firstOrFail();

    // Build query
    $limit = min($args['limit'] ?? 50, 200);
    $offset = $args['offset'] ?? 0;

    $notes = $contact->notes()
        ->with(['author', 'emotion'])
        ->orderBy('created_at', 'desc')
        ->skip($offset)
        ->take($limit)
        ->get();

    return [
        'notes' => $notes->map(fn($note) => [
            'id' => $note->id,
            'title' => $note->title,
            'body' => $note->body,
            'emotion' => $note->emotion?->name,
            'author' => $note->author->name,
            'created_at' => $note->created_at->toIso8601String(),
            'updated_at' => $note->updated_at->toIso8601String(),
        ]),
        'count' => $notes->count(),
        'has_more' => $notes->count() === $limit,
    ];
}
```

**Service Response**:

```php
// Returns: array with notes list
[
    'notes' => [
        [
            'id' => 123,
            'title' => 'Coffee Preferences',
            'body' => 'Loves dark roast coffee',
            'emotion' => 'happy',
            'author' => 'John Smith',
            'created_at' => '2026-02-08T15:30:00Z',
            'updated_at' => '2026-02-08T15:30:00Z',
        ],
    ],
    'count' => 1,
    'has_more' => false,
]
```

**Response Formatting (MCP)**:

```json
{
  "content": [
    {
      "type": "text",
      "text": "Found 3 notes for Emma Thompson:\n\n1. Coffee Preferences (2026-02-08)\n   Loves dark roast coffee\n\n2. Work Anniversary (2026-02-07)\n   Started new job at TechCorp\n\n3. Birthday Gift Idea (2026-02-06)\n   Wants a new coffee maker\n\nShowing 1-50 of 3"
    }
  ],
  "_meta": {
    "entity_type": "note_list",
    "contact_id": "9d8f7a6b-5c4e-3d2f-1a0b-9c8e7d6f5a4b",
    "contact_name": "Emma Thompson",
    "operation": "LIST",
    "count": 3,
    "limit": 50,
    "offset": 0,
    "has_more": false
  }
}
```

**Possible Errors**:

| Monica Exception       | MCP Error Code | Scenario                    | Recovery           |
| ---------------------- | -------------- | --------------------------- | ------------------ |
| ModelNotFoundException | -32003         | Contact/vault doesn't exist | Check contact_id   |
| PermissionException    | -32002         | User lacks VIEW permission  | Check vault access |

**Context Updates**:

```php
$context->setCurrentContact($args['contact_id']);
```

**Database Queries**: ~5 queries

1. SELECT user
2. SELECT vault
3. SELECT vault_user
4. SELECT contact
5. SELECT notes (with author, emotion eager loading)

**Related Tools**:

- `monica_note_create` - Create new note
- `monica_contact_get` - Get contact details with notes

---

## 5. monica_task_create

**Monica Service**: `App\Domains\Contact\ManageTasks\Services\CreateContactTask`

**Description**: Creates a task for a contact. This is a **context-aware tool** that can infer contact_id from recent conversation context.

**Parameter Mapping**:

| MCP Parameter | Monica Parameter | Transformation        | Required | Notes                                         |
| ------------- | ---------------- | --------------------- | -------- | --------------------------------------------- |
| contact_id    | contact_id       | Context resolution    | No\*     | \*Can be resolved from recent contact context |
| vault_id      | vault_id         | From contact context  | No\*     | \*Auto-resolved with contact_id               |
| label         | label            | Direct copy (string)  | Yes      | Task title/label (max 255 chars)              |
| description   | description      | Direct copy (string)  | No       | Detailed description (max 65,535 chars)       |
| due_at        | due_at           | Parse date string     | No       | Due date (ISO 8601 format)                    |
| -             | account_id       | From user->account_id | Yes      | Auto-injected                                 |
| -             | author_id        | From user->id         | Yes      | Auto-injected                                 |

**Context Resolution (Same as Note Create)**:

```php
// In MonicaServiceAdapter::createTask()
public function createTask(User $user, array $args, ConversationContext $context): ContactTask
{
    // Resolve contact_id from context if not provided
    if (!isset($args['contact_id'])) {
        $recentContact = $context->getMostRecentEntity('contact');
        if (!$recentContact) {
            throw new NoContextException(
                "Which contact should this task be for?",
                ['suggestions' => ["Say: 'Add a task to John Doe to call back'"]]
            );
        }
        $args['contact_id'] = $recentContact['id'];
        $args['vault_id'] = $recentContact['vault_id'];
    }

    $serviceParams = [
        'account_id' => $user->account_id,
        'vault_id' => $args['vault_id'],
        'author_id' => $user->id,
        'contact_id' => $args['contact_id'],
        'label' => $args['label'],
        'description' => $args['description'] ?? null,
        'due_at' => $args['due_at'] ?? null,
    ];

    $service = new CreateContactTask();
    $task = $service->execute($serviceParams);

    return $task;
}
```

**Service Response**:

```php
// Returns: ContactTask model instance
$task->id              // UUID string
$task->contact_id      // UUID string
$task->author_id       // UUID string
$task->author_name     // string (cached author name)
$task->label           // string
$task->description     // string|null
$task->completed       // boolean (false)
$task->completed_at    // Carbon|null
$task->due_at          // Carbon|null
$task->created_at      // Carbon datetime
$task->updated_at      // Carbon datetime
```

**Response Formatting (MCP)**:

```json
{
  "content": [
    {
      "type": "text",
      "text": "Task added to Emma Thompson:\n\n✓ Call to discuss coffee order\nDue: 2026-02-15"
    }
  ],
  "_meta": {
    "task_id": "task-uuid-abc",
    "contact_id": "9d8f7a6b-5c4e-3d2f-1a0b-9c8e7d6f5a4b",
    "contact_name": "Emma Thompson",
    "operation": "CREATE",
    "operation_id": "op-uuid-12345",
    "undoable": true,
    "context_resolved": true,
    "resolved_params": ["contact_id", "vault_id"],
    "timestamp": "2026-02-08T15:30:00Z"
  }
}
```

**Possible Errors**:

| Monica Exception       | MCP Error Code | Scenario                      | Recovery                            |
| ---------------------- | -------------- | ----------------------------- | ----------------------------------- |
| NoContextException     | -32010         | No recent contact in context  | Prompt user to specify contact name |
| ValidationException    | -32004         | Missing label or invalid date | Validate label present, date format |
| ModelNotFoundException | -32003         | Contact/vault doesn't exist   | Check IDs                           |
| PermissionException    | -32002         | User lacks EDIT permission    | Check permissions                   |

**Context Updates**:

```php
$context->addRecentEntity(
    type: 'task',
    id: $task->id,
    name: $task->label,
    contactId: $task->contact_id,
    confidence: 100
);
```

**Database Queries**: ~6 queries

1. SELECT user
2. SELECT vault
3. SELECT vault_user
4. SELECT contact
5. INSERT contact_task
6. UPDATE contact.last_updated_at

**Related Tools**:

- `monica_task_update` - Update task details
- `monica_task_toggle_complete` - Mark complete/incomplete
- `monica_task_delete` - Remove task

---

## 6. monica_task_update

**Monica Service**: `App\Domains\Contact\ManageTasks\Services\UpdateContactTask`

**Description**: Updates an existing task's label, description, or due date.

**Parameter Mapping**:

| MCP Parameter | Monica Parameter | Transformation        | Required | Notes                               |
| ------------- | ---------------- | --------------------- | -------- | ----------------------------------- |
| task_id       | contact_task_id  | Direct copy (UUID)    | Yes      | ID of task to update                |
| contact_id    | contact_id       | Direct copy (UUID)    | Yes      | For permission checking             |
| vault_id      | vault_id         | Direct copy (UUID)    | Yes      | For permission checking             |
| label         | label            | Direct copy (string)  | Yes      | Updated title                       |
| description   | description      | Direct copy (string)  | No       | Updated description (null to clear) |
| due_at        | due_at           | Parse date string     | No       | Updated due date (null to clear)    |
| -             | account_id       | From user->account_id | Yes      | Auto-injected                       |
| -             | author_id        | From user->id         | Yes      | Auto-injected                       |

**Parameter Transformation Code**:

```php
// In MonicaServiceAdapter::updateTask()
public function updateTask(User $user, array $args): ContactTask
{
    $serviceParams = [
        'account_id' => $user->account_id,
        'vault_id' => $args['vault_id'],
        'author_id' => $user->id,
        'contact_id' => $args['contact_id'],
        'contact_task_id' => $args['task_id'],
        'label' => $args['label'],
        'description' => $args['description'] ?? null,
        'due_at' => $args['due_at'] ?? null,
    ];

    $service = new UpdateContactTask();
    $task = $service->execute($serviceParams);

    return $task;
}
```

**Service Response**:

```php
// Returns: Updated ContactTask model
// Same structure as task_create
```

**Response Formatting (MCP)**:

```json
{
  "content": [
    {
      "type": "text",
      "text": "Task updated for Emma Thompson:\n\n✓ Call to discuss coffee order (updated)"
    }
  ],
  "_meta": {
    "task_id": "task-uuid-abc",
    "contact_id": "9d8f7a6b-5c4e-3d2f-1a0b-9c8e7d6f5a4b",
    "contact_name": "Emma Thompson",
    "operation": "UPDATE",
    "undoable": false
  }
}
```

**Possible Errors**:

| Monica Exception       | MCP Error Code | Scenario                   | Recovery          |
| ---------------------- | -------------- | -------------------------- | ----------------- |
| ModelNotFoundException | -32003         | Task doesn't exist         | Check task_id     |
| ValidationException    | -32004         | Missing label or bad date  | Validate inputs   |
| PermissionException    | -32002         | User lacks EDIT permission | Check permissions |

**Context Updates**:

```php
$context->addRecentEntity('task', $task->id, $task->label);
```

**Database Queries**: ~7 queries

1. SELECT user
2. SELECT vault
3. SELECT vault_user
4. SELECT contact
5. SELECT contact_task (existing)
6. UPDATE contact_task
7. UPDATE contact.last_updated_at

**Related Tools**:

- `monica_task_create` - Create new task
- `monica_task_toggle_complete` - Change completion status

---

## 7. monica_task_toggle_complete

**Monica Service**: `App\Domains\Contact\ManageTasks\Services\ToggleContactTask`

**Description**: Toggles a task between completed and incomplete states. Sets completed_at timestamp when marking complete.

**Parameter Mapping**:

| MCP Parameter | Monica Parameter | Transformation        | Required | Notes                   |
| ------------- | ---------------- | --------------------- | -------- | ----------------------- |
| task_id       | contact_task_id  | Direct copy (UUID)    | Yes      | ID of task to toggle    |
| contact_id    | contact_id       | Direct copy (UUID)    | Yes      | For permission checking |
| vault_id      | vault_id         | Direct copy (UUID)    | Yes      | For permission checking |
| -             | account_id       | From user->account_id | Yes      | Auto-injected           |
| -             | author_id        | From user->id         | Yes      | Auto-injected           |

**Parameter Transformation Code**:

```php
// In MonicaServiceAdapter::toggleTaskComplete()
public function toggleTaskComplete(User $user, array $args): ContactTask
{
    $serviceParams = [
        'account_id' => $user->account_id,
        'vault_id' => $args['vault_id'],
        'author_id' => $user->id,
        'contact_id' => $args['contact_id'],
        'contact_task_id' => $args['task_id'],
    ];

    $service = new ToggleContactTask();
    $task = $service->execute($serviceParams);

    return $task;
}
```

**Service Response**:

```php
// Returns: ContactTask with toggled state
$task->completed       // boolean (toggled value)
$task->completed_at    // Carbon (set to now() if completed, else null)
```

**Response Formatting (MCP)**:

```json
{
  "content": [
    {
      "type": "text",
      "text": "✓ Task completed: Call to discuss coffee order"
    }
  ],
  "_meta": {
    "task_id": "task-uuid-abc",
    "contact_id": "9d8f7a6b-5c4e-3d2f-1a0b-9c8e7d6f5a4b",
    "contact_name": "Emma Thompson",
    "operation": "UPDATE",
    "completed": true,
    "completed_at": "2026-02-08T15:45:00Z",
    "undoable": true
  }
}
```

**Possible Errors**:

| Monica Exception       | MCP Error Code | Scenario                   | Recovery          |
| ---------------------- | -------------- | -------------------------- | ----------------- |
| ModelNotFoundException | -32003         | Task doesn't exist         | Check task_id     |
| PermissionException    | -32002         | User lacks EDIT permission | Check permissions |

**Context Updates**:

```php
$context->addRecentEntity('task', $task->id, $task->label);
$context->logOperation([
    'type' => 'TOGGLE_COMPLETE',
    'entity' => 'task',
    'id' => $task->id,
    'undoable' => true,
    'undo_service' => ToggleContactTask::class,
]);
```

**Database Queries**: ~6 queries

1. SELECT user
2. SELECT vault
3. SELECT vault_user
4. SELECT contact
5. SELECT contact_task
6. UPDATE contact_task (completed, completed_at)
7. UPDATE contact.last_updated_at

**Related Tools**:

- `monica_task_update` - Update other task fields
- `monica_task_delete` - Remove task

---

## 8. monica_task_delete

**Monica Service**: `App\Domains\Contact\ManageTasks\Services\DestroyContactTask`

**Description**: Soft-deletes a task. Tasks use soft deletes, so they can be recovered from the database if needed.

**Parameter Mapping**:

| MCP Parameter | Monica Parameter | Transformation        | Required | Notes                   |
| ------------- | ---------------- | --------------------- | -------- | ----------------------- |
| task_id       | contact_task_id  | Direct copy (UUID)    | Yes      | ID of task to delete    |
| contact_id    | contact_id       | Direct copy (UUID)    | Yes      | For permission checking |
| vault_id      | vault_id         | Direct copy (UUID)    | Yes      | For permission checking |
| -             | account_id       | From user->account_id | Yes      | Auto-injected           |
| -             | author_id        | From user->id         | Yes      | Auto-injected           |

**Parameter Transformation Code**:

```php
// In MonicaServiceAdapter::deleteTask()
public function deleteTask(User $user, array $args): void
{
    $serviceParams = [
        'account_id' => $user->account_id,
        'vault_id' => $args['vault_id'],
        'author_id' => $user->id,
        'contact_id' => $args['contact_id'],
        'contact_task_id' => $args['task_id'],
    ];

    $service = new DestroyContactTask();
    $service->execute($serviceParams);
}
```

**Service Response**:

```php
// Returns: void
```

**Response Formatting (MCP)**:

```json
{
  "content": [
    {
      "type": "text",
      "text": "Task deleted: Call to discuss coffee order"
    }
  ],
  "_meta": {
    "task_id": "task-uuid-abc",
    "contact_id": "9d8f7a6b-5c4e-3d2f-1a0b-9c8e7d6f5a4b",
    "operation": "DELETE",
    "undoable": false,
    "soft_delete": true
  }
}
```

**Possible Errors**:

| Monica Exception       | MCP Error Code | Scenario                   | Recovery                      |
| ---------------------- | -------------- | -------------------------- | ----------------------------- |
| ModelNotFoundException | -32003         | Task doesn't exist         | Already deleted or invalid ID |
| PermissionException    | -32002         | User lacks EDIT permission | Check permissions             |

**Context Updates**:

```php
$context->removeRecentEntity('task', $args['task_id']);
```

**Database Queries**: ~6 queries

1. SELECT user
2. SELECT vault
3. SELECT vault_user
4. SELECT contact
5. SELECT contact_task
6. UPDATE contact_task (soft delete: set deleted_at)
7. UPDATE contact.last_updated_at

**Related Tools**:

- `monica_task_create` - Create new task

---

## 9. monica_reminder_create

**Monica Service**: `App\Domains\Contact\ManageReminders\Services\CreateContactReminder`

**Description**: Creates a reminder for a contact. This is a **context-aware tool** with complex scheduling options (one-time, recurring).

**Parameter Mapping**:

| MCP Parameter    | Monica Parameter | Transformation        | Required | Notes                                         |
| ---------------- | ---------------- | --------------------- | -------- | --------------------------------------------- |
| contact_id       | contact_id       | Context resolution    | No\*     | \*Can be resolved from recent contact context |
| vault_id         | vault_id         | From contact context  | No\*     | \*Auto-resolved with contact_id               |
| label            | label            | Direct copy (string)  | Yes      | Reminder description                          |
| type             | type             | Direct copy (string)  | Yes      | 'one_time' or 'recurring'                     |
| day              | day              | Direct copy (integer) | No\*     | \*Required for specific dates (1-31)          |
| month            | month            | Direct copy (integer) | No\*     | \*Required for specific dates (1-12)          |
| year             | year             | Direct copy (integer) | No\*     | \*Optional for one_time (YYYY)                |
| frequency_number | frequency_number | Direct copy (integer) | No\*     | \*Required for recurring (days interval)      |
| -                | account_id       | From user->account_id | Yes      | Auto-injected                                 |
| -                | author_id        | From user->id         | Yes      | Auto-injected                                 |

**Reminder Type Mapping**:

| MCP Type  | Monica Type | Parameters Required               | Example                             |
| --------- | ----------- | --------------------------------- | ----------------------------------- |
| one_time  | one_time    | day, month, year (optional)       | Remind me on Feb 15, 2026           |
| recurring | recurring   | day, month, frequency_number      | Remind me every 30 days on the 15th |
| yearly    | recurring   | day, month, frequency_number: 365 | Birthday reminder (every year)      |

**Context Resolution & Scheduling Logic**:

```php
// In MonicaServiceAdapter::createReminder()
public function createReminder(User $user, array $args, ConversationContext $context): ContactReminder
{
    // Resolve contact_id from context if not provided
    if (!isset($args['contact_id'])) {
        $recentContact = $context->getMostRecentEntity('contact');
        if (!$recentContact) {
            throw new NoContextException(
                "Which contact should this reminder be for?",
                ['suggestions' => ["Say: 'Remind me to call John Doe in 30 days'"]]
            );
        }
        $args['contact_id'] = $recentContact['id'];
        $args['vault_id'] = $recentContact['vault_id'];
    }

    // Validate scheduling parameters based on type
    if ($args['type'] === 'one_time') {
        if (!isset($args['day']) || !isset($args['month'])) {
            throw new ValidationException([
                'day' => 'Day and month are required for one-time reminders',
            ]);
        }
    } elseif ($args['type'] === 'recurring') {
        if (!isset($args['day']) || !isset($args['month']) || !isset($args['frequency_number'])) {
            throw new ValidationException([
                'frequency_number' => 'Frequency is required for recurring reminders',
            ]);
        }
    }

    $serviceParams = [
        'account_id' => $user->account_id,
        'vault_id' => $args['vault_id'],
        'author_id' => $user->id,
        'contact_id' => $args['contact_id'],
        'label' => $args['label'],
        'type' => $args['type'],
        'day' => $args['day'] ?? null,
        'month' => $args['month'] ?? null,
        'year' => $args['year'] ?? null,
        'frequency_number' => $args['frequency_number'] ?? null,
    ];

    $service = new CreateContactReminder();
    $reminder = $service->execute($serviceParams);

    // Service automatically schedules reminder for all users in vault

    return $reminder;
}
```

**Service Response**:

```php
// Returns: ContactReminder model
$reminder->id                // integer
$reminder->contact_id        // UUID string
$reminder->label             // string
$reminder->type              // 'one_time' or 'recurring'
$reminder->day               // integer|null (1-31)
$reminder->month             // integer|null (1-12)
$reminder->year              // integer|null
$reminder->frequency_number  // integer|null (days between reminders)
$reminder->created_at        // Carbon datetime
$reminder->updated_at        // Carbon datetime
```

**Response Formatting (MCP)**:

```json
{
  "content": [
    {
      "type": "text",
      "text": "Reminder set for Emma Thompson:\n\n🔔 Call to check in\nScheduled: February 15, 2026\nType: One-time"
    }
  ],
  "_meta": {
    "reminder_id": 789,
    "contact_id": "9d8f7a6b-5c4e-3d2f-1a0b-9c8e7d6f5a4b",
    "contact_name": "Emma Thompson",
    "operation": "CREATE",
    "operation_id": "op-uuid-12345",
    "undoable": true,
    "context_resolved": true,
    "resolved_params": ["contact_id", "vault_id"],
    "reminder_type": "one_time",
    "scheduled_date": "2026-02-15",
    "timestamp": "2026-02-08T15:30:00Z"
  }
}
```

**Possible Errors**:

| Monica Exception       | MCP Error Code | Scenario                               | Recovery                       |
| ---------------------- | -------------- | -------------------------------------- | ------------------------------ |
| NoContextException     | -32010         | No recent contact in context           | Prompt user to specify contact |
| ValidationException    | -32004         | Missing day/month or invalid frequency | Validate scheduling parameters |
| ModelNotFoundException | -32003         | Contact/vault doesn't exist            | Check IDs                      |
| PermissionException    | -32002         | User lacks EDIT permission             | Check permissions              |

**Context Updates**:

```php
$context->addRecentEntity(
    type: 'reminder',
    id: $reminder->id,
    name: $reminder->label,
    contactId: $reminder->contact_id,
    confidence: 100
);
```

**Database Queries**: ~8+ queries (variable based on vault users)

1. SELECT user
2. SELECT vault
3. SELECT vault_user
4. SELECT contact
5. INSERT contact_reminder
6. UPDATE contact.last_updated_at
   7-N. SELECT vault users + INSERT user_notification_channel entries (one per user)

**Related Tools**:

- `monica_reminder_list` - List reminders for contact

---

## 10. monica_reminder_list

**Monica Service**: Direct query (no dedicated service)

**Description**: Lists all reminders for a contact with scheduling details.

**Parameter Mapping**:

| MCP Parameter | Monica Parameter | Transformation     | Required | Notes                         |
| ------------- | ---------------- | ------------------ | -------- | ----------------------------- |
| contact_id    | contact_id       | Direct copy (UUID) | Yes      | Contact to list reminders for |
| vault_id      | vault_id         | Direct copy (UUID) | Yes      | For permission checking       |
| limit         | -                | Apply in query     | No       | Default: 50, Max: 200         |
| offset        | -                | Apply in query     | No       | For pagination                |

**Parameter Transformation Code**:

```php
// In MonicaServiceAdapter::listReminders()
public function listReminders(User $user, array $args): array
{
    $vault = Vault::findOrFail($args['vault_id']);
    $contact = Contact::where('id', $args['contact_id'])
        ->where('vault_id', $vault->id)
        ->firstOrFail();

    // Check permission
    $vaultUser = $user->vaults()
        ->where('vaults.id', $vault->id)
        ->firstOrFail();

    $limit = min($args['limit'] ?? 50, 200);
    $offset = $args['offset'] ?? 0;

    $reminders = $contact->reminders()
        ->orderBy('month', 'asc')
        ->orderBy('day', 'asc')
        ->skip($offset)
        ->take($limit)
        ->get();

    return [
        'reminders' => $reminders->map(fn($reminder) => [
            'id' => $reminder->id,
            'label' => $reminder->label,
            'type' => $reminder->type,
            'day' => $reminder->day,
            'month' => $reminder->month,
            'year' => $reminder->year,
            'frequency_number' => $reminder->frequency_number,
            'next_scheduled_date' => $this->calculateNextDate($reminder),
            'created_at' => $reminder->created_at->toIso8601String(),
        ]),
        'count' => $reminders->count(),
        'has_more' => $reminders->count() === $limit,
    ];
}

private function calculateNextDate(ContactReminder $reminder): ?string
{
    // Calculate next occurrence based on type and frequency
    // Implementation depends on Monica's reminder scheduling logic
    return null; // Simplified for example
}
```

**Service Response**:

```php
// Returns: array with reminders list
[
    'reminders' => [
        [
            'id' => 789,
            'label' => 'Birthday',
            'type' => 'recurring',
            'day' => 15,
            'month' => 2,
            'year' => null,
            'frequency_number' => 365,
            'next_scheduled_date' => '2027-02-15',
            'created_at' => '2026-02-08T15:30:00Z',
        ],
    ],
    'count' => 1,
    'has_more' => false,
]
```

**Response Formatting (MCP)**:

```json
{
  "content": [
    {
      "type": "text",
      "text": "Found 2 reminders for Emma Thompson:\n\n1. 🔔 Birthday (Recurring)\n   Every year on February 15\n   Next: Feb 15, 2027\n\n2. 🔔 Anniversary check-in (One-time)\n   Scheduled: March 10, 2026\n\nShowing 1-50 of 2"
    }
  ],
  "_meta": {
    "entity_type": "reminder_list",
    "contact_id": "9d8f7a6b-5c4e-3d2f-1a0b-9c8e7d6f5a4b",
    "contact_name": "Emma Thompson",
    "operation": "LIST",
    "count": 2,
    "limit": 50,
    "offset": 0,
    "has_more": false
  }
}
```

**Possible Errors**:

| Monica Exception       | MCP Error Code | Scenario                    | Recovery           |
| ---------------------- | -------------- | --------------------------- | ------------------ |
| ModelNotFoundException | -32003         | Contact/vault doesn't exist | Check contact_id   |
| PermissionException    | -32002         | User lacks VIEW permission  | Check vault access |

**Context Updates**:

```php
$context->setCurrentContact($args['contact_id']);
```

**Database Queries**: ~5 queries

1. SELECT user
2. SELECT vault
3. SELECT vault_user
4. SELECT contact
5. SELECT contact_reminders

**Related Tools**:

- `monica_reminder_create` - Create new reminder

---

## Summary

### Coverage

All 10 Notes & Tasks tools are now fully mapped with:

- ✅ Complete parameter transformations
- ✅ Context-aware resolution examples (3 tools)
- ✅ Service integration code
- ✅ Response formatting specifications
- ✅ Error mappings and recovery strategies
- ✅ Context update requirements
- ✅ Database query estimates
- ✅ Related tool references

### Context-Aware Tools (3/10)

These tools demonstrate the MCP server's intelligent parameter resolution:

1. **monica_note_create** - Resolves contact_id from recent context
2. **monica_task_create** - Resolves contact_id from recent context
3. **monica_reminder_create** - Resolves contact_id from recent context

**Context Resolution Pattern**:

```php
if (!isset($args['contact_id'])) {
    $recentContact = $context->getMostRecentEntity('contact');
    if (!$recentContact) {
        throw new NoContextException("Which contact?", $suggestions);
    }
    $args['contact_id'] = $recentContact['id'];
    $args['vault_id'] = $recentContact['vault_id'];
}
```

### Key Patterns

1. **Permission Checking**: All tools verify user has appropriate permissions via vault_user relationship
2. **Context Updates**: All mutations update conversation context with recent entities and operation logs
3. **Audit Trail**: Note and Task creation update contact.last_updated_at for activity tracking
4. **Error Handling**: Consistent error codes across all tools (-32002 to -32011)
5. **Response Format**: Standardized MCP response with content + \_meta sections
6. **Soft Deletes**: Tasks use soft deletes (deleted_at), notes use hard deletes

### Implementation Priority

**Phase 1A (Critical - Context-Aware)**:

- monica_note_create
- monica_task_create
- monica_reminder_create

**Phase 1B (High - CRUD)**:

- monica_note_update
- monica_note_delete
- monica_task_update
- monica_task_toggle_complete
- monica_task_delete

**Phase 1C (Medium - List)**:

- monica_note_list
- monica_reminder_list

### Database Impact

**Total Queries Across All Tools**: ~65 queries

**Query Distribution**:

- CREATE operations: 6-8 queries each (with context updates)
- UPDATE operations: 6-7 queries each
- DELETE operations: 6-7 queries each
- LIST operations: 4-5 queries each

**Performance Considerations**:

- Context resolution adds ~10ms overhead
- Reminder creation scales with vault user count
- List operations should implement cursor-based pagination for large datasets

### Next Steps

1. Implement context resolution algorithm in ContextManager
2. Create ToolRegistry entries with JSON schemas for all 10 tools
3. Write MonicaServiceAdapter methods with context support
4. Implement error handling for NoContextException and AmbiguousException
5. Add Redis-based context storage with 60-min TTL
6. Write integration tests for context-aware parameter resolution
7. Document reminder scheduling algorithm details

---

**Document Stats**:

- Lines: ~595
- Tools Covered: 10/10 (100%)
- Context-Aware Tools: 3/10 (30%)
- Code Examples: 30
- Total Queries Estimated: ~65 across all tools
- Status: ✅ Complete
