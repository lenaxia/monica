# Tool-to-Service Mapping: Relationships & Interactions

**Version**: 1.0  
**Date**: February 8, 2026  
**Status**: Design Reference  
**Epic**: EPIC-002 (MCP Server Implementation)

## Purpose

This document provides complete mappings from MCP tools to Monica services for all 20 Relationship & Interaction tools. These tools enable managing connections between contacts, organizing contacts into groups, logging communications, tracking life events, and viewing activity feeds.

**Key Features**:

- **Bidirectional Relationships**: Creating relationships automatically generates reverse relationships
- **Group Pivot Tables**: Contact-to-group associations with optional roles
- **Call Tracking**: Log phone calls with duration, reason, and emotional state
- **Life Events**: Timeline entries with participants and rich metadata
- **Activity Feeds**: Aggregated view of all contact interactions

## Table of Contents

### Relationships (10 tools)

1. [monica_relationship_create](#1-monica_relationship_create)
2. [monica_relationship_update](#2-monica_relationship_update)
3. [monica_relationship_delete](#3-monica_relationship_delete)
4. [monica_relationship_list](#4-monica_relationship_list)
5. [monica_relationship_type_list](#5-monica_relationship_type_list)

### Groups (5 tools)

6. [monica_group_create](#6-monica_group_create)
7. [monica_group_add_contact](#7-monica_group_add_contact)
8. [monica_group_remove_contact](#8-monica_group_remove_contact)
9. [monica_group_list](#9-monica_group_list)
10. [monica_group_delete](#10-monica_group_delete)

### Call Logs (4 tools)

11. [monica_call_log_create](#11-monica_call_log_create)
12. [monica_call_log_update](#12-monica_call_log_update)
13. [monica_call_log_delete](#13-monica_call_log_delete)
14. [monica_call_log_list](#14-monica_call_log_list)

### Life Events (4 tools)

15. [monica_life_event_create](#15-monica_life_event_create)
16. [monica_life_event_update](#16-monica_life_event_update)
17. [monica_life_event_delete](#17-monica_life_event_delete)
18. [monica_life_event_list](#18-monica_life_event_list)

### Activity Feed (2 tools)

19. [monica_activity_feed_get](#19-monica_activity_feed_get)
20. [monica_activity_feed_list](#20-monica_activity_feed_list)

---

## SECTION 1: RELATIONSHIPS

### 1. monica_relationship_create

**Monica Service**: `App\Domains\Contact\ManageRelationships\Services\SetRelationship`

**Description**: Creates a bidirectional relationship between two contacts. When you specify "John is Emma's brother", Monica automatically creates the reverse relationship "Emma is John's sister" using the relationship type's reverse mapping.

**Parameter Mapping**:

| MCP Parameter        | Monica Parameter     | Transformation         | Required | Notes                                    |
| -------------------- | -------------------- | ---------------------- | -------- | ---------------------------------------- |
| contact_id           | contact_id           | Direct copy (UUID)     | Yes      | Source contact                           |
| other_contact_id     | other_contact_id     | Direct copy (UUID)     | Yes      | Target contact                           |
| relationship_type_id | relationship_type_id | Direct copy (integer)  | Yes      | Must exist in account relationship types |
| -                    | account_id           | From user->account_id  | Yes      | Auto-injected                            |
| -                    | vault_id             | From contact->vault_id | Yes      | Auto-injected                            |
| -                    | author_id            | From user->id          | Yes      | Auto-injected                            |

**Service Call**:

```php
use App\Domains\Contact\ManageRelationships\Services\SetRelationship;

$data = [
    'account_id' => $user->account_id,
    'vault_id' => $contact->vault_id,
    'author_id' => $user->id,
    'contact_id' => $request->contact_id,  // John
    'other_contact_id' => $request->other_contact_id,  // Emma
    'relationship_type_id' => $request->relationship_type_id,  // "brother"
];

(new SetRelationship())->execute($data);
```

**Internal Mechanism** (Understanding Bidirectional Creation):

```php
// SetRelationship::execute() internally calls setRelationship()
private function setRelationship(Contact $contact, Contact $otherContact, RelationshipType $relationshipType): void
{
    // Creates entry in contact_contact pivot table
    $contact->relationships()->syncWithoutDetaching([
        $otherContact->id => [
            'relationship_type_id' => $relationshipType->id,
        ],
    ]);
}

// Note: The RelationshipType model has both forward and reverse names:
// - name: "brother"
// - name_reverse_relationship: "sister"
// The reverse relationship is created by UI/API layer, not automatically by this service
```

**Response Format**:

```json
{
  "success": true,
  "message": "Relationship created successfully"
}
```

**Error Scenarios**:

- Contact not found → 404
- Other contact not found → 404
- Relationship type not found → 404
- Relationship type doesn't belong to account → 404
- Contacts in different vaults → Validation error
- User lacks vault editor permission → 403

**Context Updates**:

- Updates contact's `last_updated_at` timestamp
- **No automatic reverse relationship**: The MCP server must call SetRelationship TWICE:
  1. Once for contact_id → other_contact_id with forward type
  2. Once for other_contact_id → contact_id with reverse type

**Example: Complete Bidirectional Setup**:

```php
// Step 1: John is Emma's brother
$forwardData = [
    'account_id' => $user->account_id,
    'vault_id' => $john->vault_id,
    'author_id' => $user->id,
    'contact_id' => $john->id,
    'other_contact_id' => $emma->id,
    'relationship_type_id' => $brotherType->id,  // "brother"
];
(new SetRelationship())->execute($forwardData);

// Step 2: Emma is John's sister
$reverseData = [
    'account_id' => $user->account_id,
    'vault_id' => $emma->vault_id,
    'author_id' => $user->id,
    'contact_id' => $emma->id,
    'other_contact_id' => $john->id,
    'relationship_type_id' => $sisterType->id,  // "sister"
];
(new SetRelationship())->execute($reverseData);
```

---

### 2. monica_relationship_update

**Monica Service**: `App\Domains\Contact\ManageRelationships\Services\SetRelationship`

**Description**: Updates an existing relationship by changing the relationship type. Uses the same service as create since `syncWithoutDetaching` handles both create and update.

**Parameter Mapping**:

| MCP Parameter        | Monica Parameter     | Transformation         | Required | Notes                 |
| -------------------- | -------------------- | ---------------------- | -------- | --------------------- |
| contact_id           | contact_id           | Direct copy (UUID)     | Yes      | Source contact        |
| other_contact_id     | other_contact_id     | Direct copy (UUID)     | Yes      | Target contact        |
| relationship_type_id | relationship_type_id | Direct copy (integer)  | Yes      | New relationship type |
| -                    | account_id           | From user->account_id  | Yes      | Auto-injected         |
| -                    | vault_id             | From contact->vault_id | Yes      | Auto-injected         |
| -                    | author_id            | From user->id          | Yes      | Auto-injected         |

**Service Call**:

```php
use App\Domains\Contact\ManageRelationships\Services\SetRelationship;

// Same service as create - syncWithoutDetaching updates if exists
$data = [
    'account_id' => $user->account_id,
    'vault_id' => $contact->vault_id,
    'author_id' => $user->id,
    'contact_id' => $request->contact_id,
    'other_contact_id' => $request->other_contact_id,
    'relationship_type_id' => $request->new_relationship_type_id,
];

(new SetRelationship())->execute($data);
```

**Response Format**:

```json
{
  "success": true,
  "message": "Relationship updated successfully"
}
```

**Context Updates**:

- Updates contact's `last_updated_at` timestamp
- Remember to update BOTH directions if relationship semantics change

---

### 3. monica_relationship_delete

**Monica Service**: `App\Domains\Contact\ManageRelationships\Services\UnsetRelationship`

**Description**: Removes a relationship between two contacts. Handles bidirectional deletion automatically.

**Parameter Mapping**:

| MCP Parameter        | Monica Parameter     | Transformation         | Required | Notes          |
| -------------------- | -------------------- | ---------------------- | -------- | -------------- |
| contact_id           | contact_id           | Direct copy (UUID)     | Yes      | Source contact |
| other_contact_id     | other_contact_id     | Direct copy (UUID)     | Yes      | Target contact |
| relationship_type_id | relationship_type_id | Direct copy (integer)  | Yes      | Type to remove |
| -                    | account_id           | From user->account_id  | Yes      | Auto-injected  |
| -                    | vault_id             | From contact->vault_id | Yes      | Auto-injected  |
| -                    | author_id            | From user->id          | Yes      | Auto-injected  |

**Service Call**:

```php
use App\Domains\Contact\ManageRelationships\Services\UnsetRelationship;

$data = [
    'account_id' => $user->account_id,
    'vault_id' => $contact->vault_id,
    'author_id' => $user->id,
    'contact_id' => $request->contact_id,
    'other_contact_id' => $request->other_contact_id,
    'relationship_type_id' => $request->relationship_type_id,
];

(new UnsetRelationship())->execute($data);
```

**Internal Mechanism**:

```php
// UnsetRelationship automatically handles both directions
public function execute(array $data): void
{
    $this->validateRules($data);

    $otherContact = $this->vault->contacts()->findOrFail($data['other_contact_id']);

    // Remove both directions
    $this->unsetRelationship($this->contact, $otherContact);
    $this->unsetRelationship($otherContact, $this->contact);

    // Auto-delete unlisted contacts (contacts without names)
    if (!$this->contact->listed) {
        $this->contact->delete();
    }
    if (!$otherContact->listed) {
        $otherContact->delete();
    }

    $this->updateLastEditedDate();
}
```

**Response Format**:

```json
{
  "success": true,
  "message": "Relationship deleted successfully",
  "contacts_deleted": ["uuid1", "uuid2"] // If unlisted contacts were auto-deleted
}
```

**Context Updates**:

- Removes pivot table entries for both directions
- May delete contacts if they were unlisted (no name, created only for relationship)
- Updates remaining contact's `last_updated_at`

---

### 4. monica_relationship_list

**Monica Service**: Eloquent query on `Contact` relationships

**Description**: Lists all relationships for a specific contact.

**Parameter Mapping**:

| MCP Parameter | Monica Parameter | Transformation     | Required | Notes          |
| ------------- | ---------------- | ------------------ | -------- | -------------- |
| contact_id    | contact_id       | Direct copy (UUID) | Yes      | Contact to get |

**Service Call**:

```php
$contact = Contact::with([
    'relationships' => function ($query) {
        $query->with('relationshipType');
    }
])->findOrFail($request->contact_id);

$relationships = $contact->relationships->map(function ($relatedContact) {
    return [
        'id' => $relatedContact->pivot->id,
        'contact_id' => $contact->id,
        'other_contact_id' => $relatedContact->id,
        'other_contact_name' => $relatedContact->name,
        'relationship_type_id' => $relatedContact->pivot->relationship_type_id,
        'relationship_type_name' => $relatedContact->relationshipType->name,
    ];
});
```

**Response Format**:

```json
{
  "relationships": [
    {
      "id": 1,
      "contact_id": "uuid-john",
      "other_contact_id": "uuid-emma",
      "other_contact_name": "Emma Smith",
      "relationship_type_id": 5,
      "relationship_type_name": "sister"
    }
  ]
}
```

---

### 5. monica_relationship_type_list

**Monica Service**: Eloquent query on `RelationshipType`

**Description**: Lists all available relationship types in the account, organized by group type (family, friend, work, etc.).

**Parameter Mapping**:

| MCP Parameter | Monica Parameter | Transformation | Required | Notes         |
| ------------- | ---------------- | -------------- | -------- | ------------- |
| -             | account_id       | From user      | Yes      | Auto-injected |

**Service Call**:

```php
use App\Models\RelationshipGroupType;

$groupTypes = RelationshipGroupType::where('account_id', $user->account_id)
    ->with('relationshipTypes')
    ->get();

$types = $groupTypes->flatMap(function ($groupType) {
    return $groupType->relationshipTypes->map(function ($type) use ($groupType) {
        return [
            'id' => $type->id,
            'name' => $type->name,
            'name_reverse_relationship' => $type->name_reverse_relationship,
            'group_type' => $groupType->name,
            'can_be_deleted' => $type->can_be_deleted,
        ];
    });
});
```

**Response Format**:

```json
{
  "relationship_types": [
    {
      "id": 1,
      "name": "brother",
      "name_reverse_relationship": "sister",
      "group_type": "family",
      "can_be_deleted": false
    },
    {
      "id": 2,
      "name": "father",
      "name_reverse_relationship": "son",
      "group_type": "family",
      "can_be_deleted": false
    }
  ]
}
```

**Notes**:

- System-provided types have `can_be_deleted: false`
- Custom types can be deleted by users
- Always list both forward and reverse relationship names

---

## SECTION 2: GROUPS

### 6. monica_group_create

**Monica Service**: `App\Domains\Contact\ManageGroups\Services\CreateGroup`

**Description**: Creates a new group for organizing contacts. Groups can optionally have a type (e.g., "Family", "Work", "Friends").

**Parameter Mapping**:

| MCP Parameter | Monica Parameter | Transformation        | Required | Notes                    |
| ------------- | ---------------- | --------------------- | -------- | ------------------------ |
| vault_id      | vault_id         | Direct copy (UUID)    | Yes      | Vault to create group in |
| name          | name             | Direct copy (string)  | No       | Optional group name      |
| group_type_id | group_type_id    | Direct copy (integer) | No       | Optional categorization  |
| -             | account_id       | From user->account_id | Yes      | Auto-injected            |
| -             | author_id        | From user->id         | Yes      | Auto-injected            |

**Service Call**:

```php
use App\Domains\Contact\ManageGroups\Services\CreateGroup;

$data = [
    'account_id' => $user->account_id,
    'vault_id' => $request->vault_id,
    'author_id' => $user->id,
    'name' => $request->name ?? null,
    'group_type_id' => $request->group_type_id ?? null,
];

$group = (new CreateGroup())->execute($data);
```

**Response Format**:

```json
{
  "id": "uuid-group",
  "vault_id": "uuid-vault",
  "name": "Work Colleagues",
  "group_type_id": 3,
  "group_type_name": "Professional",
  "created_at": "2026-02-08T12:00:00Z",
  "updated_at": "2026-02-08T12:00:00Z"
}
```

**Context Updates**:

- Creates new Group record in database
- Group starts with zero contacts

---

### 7. monica_group_add_contact

**Monica Service**: `App\Domains\Contact\ManageGroups\Services\AddContactToGroup`

**Description**: Adds a contact to a group with an optional role. Creates a feed item to track this action.

**Parameter Mapping**:

| MCP Parameter      | Monica Parameter   | Transformation        | Required | Notes                          |
| ------------------ | ------------------ | --------------------- | -------- | ------------------------------ |
| group_id           | group_id           | Direct copy (integer) | Yes      | Group to add to                |
| contact_id         | contact_id         | Direct copy (UUID)    | Yes      | Contact to add                 |
| group_type_role_id | group_type_role_id | Direct copy (integer) | No       | Optional role (e.g., "Leader") |
| -                  | account_id         | From user->account_id | Yes      | Auto-injected                  |
| -                  | vault_id           | From group->vault_id  | Yes      | Auto-injected                  |
| -                  | author_id          | From user->id         | Yes      | Auto-injected                  |

**Service Call**:

```php
use App\Domains\Contact\ManageGroups\Services\AddContactToGroup;

$data = [
    'account_id' => $user->account_id,
    'vault_id' => $group->vault_id,
    'author_id' => $user->id,
    'group_id' => $request->group_id,
    'contact_id' => $request->contact_id,
    'group_type_role_id' => $request->group_type_role_id ?? null,
];

(new AddContactToGroup())->execute($data);
```

**Internal Mechanism**:

```php
// Uses pivot table with optional role
public function execute(array $data): void
{
    $this->data = $data;
    $this->validate();

    // Sync to contact_group pivot table
    $this->group->contacts()->syncWithoutDetaching([
        $this->contact->id => ['group_type_role_id' => optional($this->role)->id],
    ]);

    $this->group->touch();
    $this->updateLastEditedDate();
    $this->createFeedItem();  // Creates activity feed entry
}
```

**Response Format**:

```json
{
  "success": true,
  "message": "Contact added to group successfully",
  "feed_item_id": 123
}
```

**Context Updates**:

- Creates entry in `contact_group` pivot table
- Updates contact's `last_updated_at`
- Updates group's `updated_at`
- Creates ContactFeedItem with action `ACTION_ADDED_TO_GROUP`

---

### 8. monica_group_remove_contact

**Monica Service**: `App\Domains\Contact\ManageGroups\Services\RemoveContactFromGroup`

**Description**: Removes a contact from a group. Creates a feed item to track this action.

**Parameter Mapping**:

| MCP Parameter | Monica Parameter | Transformation        | Required | Notes                |
| ------------- | ---------------- | --------------------- | -------- | -------------------- |
| group_id      | group_id         | Direct copy (integer) | Yes      | Group to remove from |
| contact_id    | contact_id       | Direct copy (UUID)    | Yes      | Contact to remove    |
| -             | account_id       | From user->account_id | Yes      | Auto-injected        |
| -             | vault_id         | From group->vault_id  | Yes      | Auto-injected        |
| -             | author_id        | From user->id         | Yes      | Auto-injected        |

**Service Call**:

```php
use App\Domains\Contact\ManageGroups\Services\RemoveContactFromGroup;

$data = [
    'account_id' => $user->account_id,
    'vault_id' => $group->vault_id,
    'author_id' => $user->id,
    'group_id' => $request->group_id,
    'contact_id' => $request->contact_id,
];

(new RemoveContactFromGroup())->execute($data);
```

**Internal Mechanism**:

```php
public function execute(array $data): void
{
    $this->validateRules($data);

    // Remove from pivot table
    $this->group->contacts()->detach([
        $this->contact->id,
    ]);

    $this->group->touch();
    $this->updateLastEditedDate();
    $this->createFeedItem();  // ACTION_REMOVED_FROM_GROUP
}
```

**Response Format**:

```json
{
  "success": true,
  "message": "Contact removed from group successfully"
}
```

**Context Updates**:

- Removes entry from `contact_group` pivot table
- Updates contact's `last_updated_at`
- Updates group's `updated_at`
- Creates ContactFeedItem with action `ACTION_REMOVED_FROM_GROUP`

---

### 9. monica_group_list

**Monica Service**: Eloquent query on `Group`

**Description**: Lists all groups in a vault with contact counts.

**Parameter Mapping**:

| MCP Parameter | Monica Parameter | Transformation     | Required | Notes         |
| ------------- | ---------------- | ------------------ | -------- | ------------- |
| vault_id      | vault_id         | Direct copy (UUID) | Yes      | Vault to list |

**Service Call**:

```php
use App\Models\Group;

$groups = Group::where('vault_id', $request->vault_id)
    ->withCount('contacts')
    ->with('groupType')
    ->orderBy('name')
    ->get()
    ->map(function ($group) {
        return [
            'id' => $group->id,
            'name' => $group->name,
            'group_type_id' => $group->group_type_id,
            'group_type_name' => $group->groupType?->name,
            'contacts_count' => $group->contacts_count,
            'created_at' => $group->created_at->toIso8601String(),
            'updated_at' => $group->updated_at->toIso8601String(),
        ];
    });
```

**Response Format**:

```json
{
  "groups": [
    {
      "id": "uuid-1",
      "name": "Work Colleagues",
      "group_type_id": 3,
      "group_type_name": "Professional",
      "contacts_count": 12,
      "created_at": "2026-01-15T10:00:00Z",
      "updated_at": "2026-02-08T12:00:00Z"
    }
  ]
}
```

---

### 10. monica_group_delete

**Monica Service**: `App\Domains\Contact\ManageGroups\Services\DestroyGroup`

**Description**: Deletes a group and all contact associations. Contacts themselves are not deleted.

**Parameter Mapping**:

| MCP Parameter | Monica Parameter | Transformation        | Required | Notes           |
| ------------- | ---------------- | --------------------- | -------- | --------------- |
| group_id      | group_id         | Direct copy (integer) | Yes      | Group to delete |
| -             | account_id       | From user->account_id | Yes      | Auto-injected   |
| -             | vault_id         | From group->vault_id  | Yes      | Auto-injected   |
| -             | author_id        | From user->id         | Yes      | Auto-injected   |

**Service Call**:

```php
use App\Domains\Contact\ManageGroups\Services\DestroyGroup;

$data = [
    'account_id' => $user->account_id,
    'vault_id' => $group->vault_id,
    'author_id' => $user->id,
    'group_id' => $request->group_id,
];

(new DestroyGroup())->execute($data);
```

**Response Format**:

```json
{
  "success": true,
  "message": "Group deleted successfully"
}
```

**Context Updates**:

- Soft deletes Group record
- Automatically removes all pivot table entries (cascade)
- Contacts remain in vault

---

## SECTION 3: CALL LOGS

### 11. monica_call_log_create

**Monica Service**: `App\Domains\Contact\ManageCalls\Services\CreateCall`

**Description**: Logs a phone call with a contact, including date, duration, reason, and emotional state.

**Parameter Mapping**:

| MCP Parameter  | Monica Parameter | Transformation         | Required | Notes                                         |
| -------------- | ---------------- | ---------------------- | -------- | --------------------------------------------- |
| contact_id     | contact_id       | Direct copy (UUID)     | Yes      | Contact who was called                        |
| called_at      | called_at        | Date (Y-m-d)           | Yes      | Date of call                                  |
| type           | type             | String                 | Yes      | "audio" or "video"                            |
| who_initiated  | who_initiated    | String                 | Yes      | "me" or "contact"                             |
| answered       | answered         | Boolean                | No       | Default true                                  |
| duration       | duration         | Integer (minutes)      | No       | Call duration                                 |
| call_reason_id | call_reason_id   | Direct copy (integer)  | No       | Predefined reason (catch up, emergency, etc.) |
| emotion_id     | emotion_id       | Direct copy (integer)  | No       | How you felt during/after call                |
| description    | description      | Direct copy (string)   | No       | Free-text notes                               |
| -              | account_id       | From user->account_id  | Yes      | Auto-injected                                 |
| -              | vault_id         | From contact->vault_id | Yes      | Auto-injected                                 |
| -              | author_id        | From user->id          | Yes      | Auto-injected                                 |

**Service Call**:

```php
use App\Domains\Contact\ManageCalls\Services\CreateCall;

$data = [
    'account_id' => $user->account_id,
    'vault_id' => $contact->vault_id,
    'author_id' => $user->id,
    'contact_id' => $request->contact_id,
    'called_at' => $request->called_at,
    'type' => $request->type,  // 'audio' or 'video'
    'who_initiated' => $request->who_initiated,  // 'me' or 'contact'
    'answered' => $request->answered ?? true,
    'duration' => $request->duration ?? null,
    'call_reason_id' => $request->call_reason_id ?? null,
    'emotion_id' => $request->emotion_id ?? null,
    'description' => $request->description ?? null,
];

$call = (new CreateCall())->execute($data);
```

**Internal Mechanism**:

```php
private function createCall(): void
{
    $this->call = Call::create([
        'contact_id' => $this->data['contact_id'],
        'author_id' => $this->author->id,
        'author_name' => $this->author->name,  // Snapshot of author name
        'called_at' => $this->data['called_at'],
        'duration' => $this->valueOrNull($this->data, 'duration'),
        'call_reason_id' => $this->valueOrNull($this->data, 'call_reason_id'),
        'emotion_id' => $this->valueOrNull($this->data, 'emotion_id'),
        'description' => $this->valueOrNull($this->data, 'description'),
        'type' => $this->data['type'],
        'answered' => $this->valueOrTrue($this->data, 'answered'),
        'who_initiated' => $this->data['who_initiated'],
    ]);
}
```

**Response Format**:

```json
{
  "id": 456,
  "contact_id": "uuid-contact",
  "called_at": "2026-02-08",
  "type": "audio",
  "who_initiated": "me",
  "answered": true,
  "duration": 25,
  "call_reason_id": 2,
  "call_reason_name": "Catch up",
  "emotion_id": 5,
  "emotion_name": "Happy",
  "description": "Discussed upcoming birthday plans",
  "author_name": "John Doe",
  "created_at": "2026-02-08T12:30:00Z"
}
```

**Context Updates**:

- Creates Call record
- Updates contact's `last_updated_at`
- Stores snapshot of author's name for historical record

---

### 12. monica_call_log_update

**Monica Service**: `App\Domains\Contact\ManageCalls\Services\UpdateCall`

**Description**: Updates an existing call log entry.

**Parameter Mapping**:

| MCP Parameter  | Monica Parameter | Transformation         | Required | Notes                     |
| -------------- | ---------------- | ---------------------- | -------- | ------------------------- |
| call_id        | call_id          | Direct copy (integer)  | Yes      | Call to update            |
| contact_id     | contact_id       | Direct copy (UUID)     | Yes      | Must match call's contact |
| called_at      | called_at        | Date (Y-m-d)           | Yes      | New date                  |
| type           | type             | String                 | Yes      | "audio" or "video"        |
| who_initiated  | who_initiated    | String                 | Yes      | "me" or "contact"         |
| answered       | answered         | Boolean                | No       | Default true              |
| duration       | duration         | Integer                | No       | New duration              |
| call_reason_id | call_reason_id   | Direct copy (integer)  | No       | New reason                |
| emotion_id     | emotion_id       | Direct copy (integer)  | No       | New emotion               |
| -              | account_id       | From user->account_id  | Yes      | Auto-injected             |
| -              | vault_id         | From contact->vault_id | Yes      | Auto-injected             |
| -              | author_id        | From user->id          | Yes      | Auto-injected             |

**Service Call**:

```php
use App\Domains\Contact\ManageCalls\Services\UpdateCall;

$data = [
    'account_id' => $user->account_id,
    'vault_id' => $contact->vault_id,
    'author_id' => $user->id,
    'contact_id' => $request->contact_id,
    'call_id' => $request->call_id,
    'called_at' => $request->called_at,
    'type' => $request->type,
    'who_initiated' => $request->who_initiated,
    'answered' => $request->answered ?? true,
    'duration' => $request->duration ?? null,
    'call_reason_id' => $request->call_reason_id ?? null,
    'emotion_id' => $request->emotion_id ?? null,
];

$call = (new UpdateCall())->execute($data);
```

**Response Format**:

```json
{
  "id": 456,
  "contact_id": "uuid-contact",
  "called_at": "2026-02-08",
  "duration": 30,
  "updated_at": "2026-02-08T13:00:00Z"
}
```

**Context Updates**:

- Updates Call record fields
- Updates contact's `last_updated_at`

---

### 13. monica_call_log_delete

**Monica Service**: `App\Domains\Contact\ManageCalls\Services\DestroyCall`

**Description**: Deletes a call log entry.

**Parameter Mapping**:

| MCP Parameter | Monica Parameter | Transformation         | Required | Notes          |
| ------------- | ---------------- | ---------------------- | -------- | -------------- |
| call_id       | call_id          | Direct copy (integer)  | Yes      | Call to delete |
| contact_id    | contact_id       | Direct copy (UUID)     | Yes      | For validation |
| -             | account_id       | From user->account_id  | Yes      | Auto-injected  |
| -             | vault_id         | From contact->vault_id | Yes      | Auto-injected  |
| -             | author_id        | From user->id          | Yes      | Auto-injected  |

**Service Call**:

```php
use App\Domains\Contact\ManageCalls\Services\DestroyCall;

$data = [
    'account_id' => $user->account_id,
    'vault_id' => $contact->vault_id,
    'author_id' => $user->id,
    'contact_id' => $request->contact_id,
    'call_id' => $request->call_id,
];

(new DestroyCall())->execute($data);
```

**Response Format**:

```json
{
  "success": true,
  "message": "Call deleted successfully"
}
```

**Context Updates**:

- Deletes Call record
- Updates contact's `last_updated_at`

---

### 14. monica_call_log_list

**Monica Service**: Eloquent query on `Call`

**Description**: Lists all call logs for a contact, ordered by date.

**Parameter Mapping**:

| MCP Parameter | Monica Parameter | Transformation     | Required | Notes                    |
| ------------- | ---------------- | ------------------ | -------- | ------------------------ |
| contact_id    | contact_id       | Direct copy (UUID) | Yes      | Contact to get calls for |

**Service Call**:

```php
use App\Models\Call;

$calls = Call::where('contact_id', $request->contact_id)
    ->with(['callReason', 'emotion'])
    ->orderByDesc('called_at')
    ->get()
    ->map(function ($call) {
        return [
            'id' => $call->id,
            'called_at' => $call->called_at,
            'type' => $call->type,
            'who_initiated' => $call->who_initiated,
            'answered' => $call->answered,
            'duration' => $call->duration,
            'call_reason_id' => $call->call_reason_id,
            'call_reason_name' => $call->callReason?->label,
            'emotion_id' => $call->emotion_id,
            'emotion_name' => $call->emotion?->name,
            'description' => $call->description,
            'author_name' => $call->author_name,
            'created_at' => $call->created_at->toIso8601String(),
        ];
    });
```

**Response Format**:

```json
{
  "calls": [
    {
      "id": 456,
      "called_at": "2026-02-08",
      "type": "audio",
      "who_initiated": "me",
      "answered": true,
      "duration": 25,
      "call_reason_name": "Catch up",
      "emotion_name": "Happy",
      "description": "Birthday plans",
      "author_name": "John Doe",
      "created_at": "2026-02-08T12:30:00Z"
    }
  ]
}
```

---

## SECTION 4: LIFE EVENTS

### 15. monica_life_event_create

**Monica Service**: `App\Domains\Contact\ManageLifeEvents\Services\CreateLifeEvent`

**Description**: Creates a life event with multiple participants. Life events are grouped under timeline events and can include rich metadata like location, cost, and duration.

**Parameter Mapping**:

| MCP Parameter       | Monica Parameter    | Transformation          | Required | Notes                            |
| ------------------- | ------------------- | ----------------------- | -------- | -------------------------------- |
| timeline_event_id   | timeline_event_id   | Direct copy (integer)   | Yes      | Parent timeline event            |
| life_event_type_id  | life_event_type_id  | Direct copy (integer)   | Yes      | Type (wedding, graduation, etc.) |
| participant_ids     | participant_ids     | Array of UUIDs          | Yes      | Contacts involved in event       |
| happened_at         | happened_at         | Date (Y-m-d)            | Yes      | When event occurred              |
| summary             | summary             | Direct copy (string)    | No       | Brief description                |
| description         | description         | Direct copy (string)    | No       | Detailed notes                   |
| place               | place               | Direct copy (string)    | No       | Location                         |
| from_place          | from_place          | Direct copy (string)    | No       | For travel events                |
| to_place            | to_place            | Direct copy (string)    | No       | For travel events                |
| duration_in_minutes | duration_in_minutes | Integer                 | No       | Event duration                   |
| distance            | distance            | Integer                 | No       | For travel events                |
| distance_unit       | distance_unit       | String                  | No       | "km" or "miles"                  |
| costs               | costs               | Integer (cents)         | No       | Event cost                       |
| currency_id         | currency_id         | Direct copy (integer)   | No       | Currency for costs               |
| paid_by_contact_id  | paid_by_contact_id  | Direct copy (UUID)      | No       | Who paid                         |
| -                   | account_id          | From user->account_id   | Yes      | Auto-injected                    |
| -                   | vault_id            | From timeline->vault_id | Yes      | Auto-injected                    |
| -                   | author_id           | From user->id           | Yes      | Auto-injected                    |

**Service Call**:

```php
use App\Domains\Contact\ManageLifeEvents\Services\CreateLifeEvent;

$data = [
    'account_id' => $user->account_id,
    'vault_id' => $timelineEvent->vault_id,
    'author_id' => $user->id,
    'timeline_event_id' => $request->timeline_event_id,
    'life_event_type_id' => $request->life_event_type_id,
    'participant_ids' => $request->participant_ids,  // Array of contact UUIDs
    'happened_at' => $request->happened_at,
    'summary' => $request->summary ?? null,
    'description' => $request->description ?? null,
    'place' => $request->place ?? null,
    'from_place' => $request->from_place ?? null,
    'to_place' => $request->to_place ?? null,
    'duration_in_minutes' => $request->duration_in_minutes ?? null,
    'distance' => $request->distance ?? null,
    'distance_unit' => $request->distance_unit ?? null,
    'costs' => $request->costs ?? null,
    'currency_id' => $request->currency_id ?? null,
    'paid_by_contact_id' => $request->paid_by_contact_id ?? null,
];

$lifeEvent = (new CreateLifeEvent())->execute($data);
```

**Internal Mechanism**:

```php
private function associateParticipants(): void
{
    foreach ($this->partipantsCollection as $participant) {
        // Link participant to life event
        $participant->lifeEvents()->attach($this->lifeEvent->id);

        // Also link participant to timeline event
        $participant->timelineEvents()->syncWithoutDetaching($this->timelineEvent->id);
    }
}
```

**Response Format**:

```json
{
  "id": 789,
  "timeline_event_id": 12,
  "life_event_type_id": 5,
  "life_event_type_name": "Wedding",
  "happened_at": "2026-02-08",
  "summary": "Sarah's Wedding",
  "description": "Beautiful ceremony in the garden",
  "place": "Rose Garden, Portland",
  "duration_in_minutes": 240,
  "costs": 15000,
  "currency_code": "USD",
  "participants": [
    {
      "id": "uuid-1",
      "name": "Sarah Johnson"
    },
    {
      "id": "uuid-2",
      "name": "Mike Chen"
    }
  ],
  "created_at": "2026-02-08T14:00:00Z"
}
```

**Context Updates**:

- Creates LifeEvent record
- Creates entries in `contact_life_event` pivot table for each participant
- Creates entries in `contact_timeline_event` pivot table
- Updates `last_updated_at` for ALL participant contacts

---

### 16. monica_life_event_update

**Monica Service**: `App\Domains\Contact\ManageLifeEvents\Services\UpdateLifeEvent`

**Description**: Updates an existing life event and its participants.

**Parameter Mapping**:

| MCP Parameter      | Monica Parameter   | Transformation          | Required | Notes                       |
| ------------------ | ------------------ | ----------------------- | -------- | --------------------------- |
| life_event_id      | life_event_id      | Direct copy (integer)   | Yes      | Event to update             |
| timeline_event_id  | timeline_event_id  | Direct copy (integer)   | Yes      | Can change parent           |
| life_event_type_id | life_event_type_id | Direct copy (integer)   | Yes      | Can change type             |
| participant_ids    | participant_ids    | Array of UUIDs          | Yes      | New participant list        |
| happened_at        | happened_at        | Date (Y-m-d)            | Yes      | New date                    |
| summary            | summary            | Direct copy (string)    | No       | New summary                 |
| description        | description        | Direct copy (string)    | No       | New description             |
| (other fields)     | (same as create)   | (same as create)        | No       | All other fields updateable |
| -                  | account_id         | From user->account_id   | Yes      | Auto-injected               |
| -                  | vault_id           | From timeline->vault_id | Yes      | Auto-injected               |
| -                  | author_id          | From user->id           | Yes      | Auto-injected               |

**Service Call**:

```php
use App\Domains\Contact\ManageLifeEvents\Services\UpdateLifeEvent;

$data = [
    'account_id' => $user->account_id,
    'vault_id' => $timelineEvent->vault_id,
    'author_id' => $user->id,
    'life_event_id' => $request->life_event_id,
    'timeline_event_id' => $request->timeline_event_id,
    'life_event_type_id' => $request->life_event_type_id,
    'participant_ids' => $request->participant_ids,
    'happened_at' => $request->happened_at,
    // ... all other fields from create
];

$lifeEvent = (new UpdateLifeEvent())->execute($data);
```

**Internal Mechanism**:

```php
public function execute(array $data): LifeEvent
{
    $this->data = $data;
    $this->validate();
    $this->update();

    // Replace all participants
    $this->dissociateParticipants();  // Remove old
    $this->associateParticipants();    // Add new

    $this->updateLastEditedDate();
    return $this->lifeEvent;
}
```

**Response Format**:

```json
{
  "id": 789,
  "timeline_event_id": 12,
  "happened_at": "2026-02-08",
  "updated_at": "2026-02-08T15:00:00Z"
}
```

**Context Updates**:

- Updates LifeEvent record
- Replaces all participant associations
- Updates `last_updated_at` for ALL new participants

---

### 17. monica_life_event_delete

**Monica Service**: `App\Domains\Contact\ManageLifeEvents\Services\DestroyLifeEvent`

**Description**: Deletes a life event and all participant associations.

**Parameter Mapping**:

| MCP Parameter     | Monica Parameter  | Transformation          | Required | Notes           |
| ----------------- | ----------------- | ----------------------- | -------- | --------------- |
| life_event_id     | life_event_id     | Direct copy (integer)   | Yes      | Event to delete |
| timeline_event_id | timeline_event_id | Direct copy (integer)   | Yes      | For validation  |
| -                 | account_id        | From user->account_id   | Yes      | Auto-injected   |
| -                 | vault_id          | From timeline->vault_id | Yes      | Auto-injected   |
| -                 | author_id         | From user->id           | Yes      | Auto-injected   |

**Service Call**:

```php
use App\Domains\Contact\ManageLifeEvents\Services\DestroyLifeEvent;

$data = [
    'account_id' => $user->account_id,
    'vault_id' => $timelineEvent->vault_id,
    'author_id' => $user->id,
    'timeline_event_id' => $request->timeline_event_id,
    'life_event_id' => $request->life_event_id,
];

(new DestroyLifeEvent())->execute($data);
```

**Response Format**:

```json
{
  "success": true,
  "message": "Life event deleted successfully"
}
```

**Context Updates**:

- Deletes LifeEvent record
- Automatically removes pivot table entries (cascade)
- Updates `last_updated_at` for associated contacts

---

### 18. monica_life_event_list

**Monica Service**: Eloquent query on `LifeEvent`

**Description**: Lists all life events for a contact or timeline event.

**Parameter Mapping**:

| MCP Parameter     | Monica Parameter  | Transformation        | Required | Notes            |
| ----------------- | ----------------- | --------------------- | -------- | ---------------- |
| contact_id        | contact_id        | Direct copy (UUID)    | No       | List by contact  |
| timeline_event_id | timeline_event_id | Direct copy (integer) | No       | List by timeline |

**Service Call**:

```php
use App\Models\LifeEvent;

// Option 1: By contact
$query = LifeEvent::whereHas('participants', function ($q) use ($contactId) {
    $q->where('contact_id', $contactId);
});

// Option 2: By timeline event
$query = LifeEvent::where('timeline_event_id', $timelineEventId);

$lifeEvents = $query
    ->with(['lifeEventType', 'participants', 'currency'])
    ->orderByDesc('happened_at')
    ->get()
    ->map(function ($event) {
        return [
            'id' => $event->id,
            'timeline_event_id' => $event->timeline_event_id,
            'life_event_type_name' => $event->lifeEventType->name,
            'happened_at' => $event->happened_at,
            'summary' => $event->summary,
            'place' => $event->place,
            'participants_count' => $event->participants->count(),
            'created_at' => $event->created_at->toIso8601String(),
        ];
    });
```

**Response Format**:

```json
{
  "life_events": [
    {
      "id": 789,
      "timeline_event_id": 12,
      "life_event_type_name": "Wedding",
      "happened_at": "2026-02-08",
      "summary": "Sarah's Wedding",
      "place": "Rose Garden, Portland",
      "participants_count": 2,
      "created_at": "2026-02-08T14:00:00Z"
    }
  ]
}
```

---

## SECTION 5: ACTIVITY FEED

### 19. monica_activity_feed_get

**Monica Service**: `App\Domains\Contact\ManageContactFeed\Web\ViewHelpers\ModuleFeedViewHelper`

**Description**: Gets the activity feed for a specific contact, showing all actions taken on that contact (notes created, groups joined, calls made, etc.).

**Parameter Mapping**:

| MCP Parameter | Monica Parameter | Transformation     | Required | Notes                   |
| ------------- | ---------------- | ------------------ | -------- | ----------------------- |
| contact_id    | contact_id       | Direct copy (UUID) | Yes      | Contact to get feed for |
| limit         | limit            | Integer            | No       | Default 50, max 100     |
| offset        | offset           | Integer            | No       | For pagination          |

**Service Call**:

```php
use App\Models\ContactFeedItem;
use App\Domains\Contact\ManageContactFeed\Web\ViewHelpers\ModuleFeedViewHelper;

$feedItems = ContactFeedItem::where('contact_id', $request->contact_id)
    ->with(['author', 'feedable'])
    ->orderByDesc('created_at')
    ->limit($request->limit ?? 50)
    ->offset($request->offset ?? 0)
    ->get();

$formattedFeed = ModuleFeedViewHelper::data($feedItems, $user, $vault);
```

**Response Format**:

```json
{
  "items": [
    {
      "id": 123,
      "action": "note_created",
      "author": {
        "name": "John Doe",
        "avatar": "https://...",
        "url": "/vaults/uuid/contacts/uuid"
      },
      "sentence": "wrote a note",
      "data": {
        "title": "Birthday Planning",
        "body": "Need to organize surprise party"
      },
      "created_at": "February 8, 2026"
    },
    {
      "id": 124,
      "action": "added_to_group",
      "author": {
        "name": "John Doe"
      },
      "sentence": "added the contact to a group",
      "data": {
        "group_name": "Work Colleagues"
      },
      "created_at": "February 7, 2026"
    }
  ]
}
```

**Supported Actions** (from ContactFeedItem constants):

- `contact_created`
- `information_updated`
- `note_created`, `note_updated`, `note_destroyed`
- `address_created`, `address_updated`, `address_destroyed`
- `pet_created`, `pet_updated`, `pet_destroyed`
- `contact_information_created`, `contact_information_updated`, `contact_information_destroyed`
- `label_assigned`, `label_removed`
- `goal_created`, `goal_updated`, `goal_destroyed`
- `added_to_group`, `removed_from_group`
- `archived`, `unarchived`
- `favorited`, `unfavorited`
- `changed_avatar`
- `mood_tracking_event_added`, `mood_tracking_event_updated`, `mood_tracking_event_deleted`

**Context Notes**:

- Feed items are polymorphic - `feedable_type` and `feedable_id` link to the related entity
- ViewHelper transforms raw data into human-readable sentences
- Author can be deleted (null) - displays "Deleted author" placeholder

---

### 20. monica_activity_feed_list

**Monica Service**: Eloquent query on `ContactFeedItem` (vault-wide)

**Description**: Gets the activity feed for an entire vault, showing all recent actions across all contacts.

**Parameter Mapping**:

| MCP Parameter | Monica Parameter | Transformation     | Required | Notes                 |
| ------------- | ---------------- | ------------------ | -------- | --------------------- |
| vault_id      | vault_id         | Direct copy (UUID) | Yes      | Vault to get feed for |
| limit         | limit            | Integer            | No       | Default 50, max 100   |
| offset        | offset           | Integer            | No       | For pagination        |

**Service Call**:

```php
use App\Models\ContactFeedItem;
use App\Domains\Contact\ManageContactFeed\Web\ViewHelpers\ModuleFeedViewHelper;

$feedItems = ContactFeedItem::whereHas('contact', function ($query) use ($vaultId) {
    $query->where('vault_id', $vaultId);
})
    ->with(['author', 'contact', 'feedable'])
    ->orderByDesc('created_at')
    ->limit($request->limit ?? 50)
    ->offset($request->offset ?? 0)
    ->get();

$formattedFeed = ModuleFeedViewHelper::data($feedItems, $user, $vault);
```

**Response Format**:

```json
{
  "items": [
    {
      "id": 125,
      "contact_id": "uuid-sarah",
      "contact_name": "Sarah Johnson",
      "action": "note_created",
      "author": {
        "name": "John Doe"
      },
      "sentence": "wrote a note",
      "data": {
        "title": "Birthday Planning"
      },
      "created_at": "February 8, 2026"
    },
    {
      "id": 126,
      "contact_id": "uuid-mike",
      "contact_name": "Mike Chen",
      "action": "added_to_group",
      "author": {
        "name": "Jane Smith"
      },
      "sentence": "added the contact to a group",
      "data": {
        "group_name": "Family"
      },
      "created_at": "February 8, 2026"
    }
  ]
}
```

**Use Cases**:

- Dashboard showing recent vault activity
- Audit log of changes
- Collaboration awareness for team vaults

---

## Implementation Patterns

### Pattern 1: Bidirectional Relationships

When creating relationships, always create BOTH directions:

```php
// User says: "John is Emma's brother"
// You must create TWO entries:

// 1. John → Emma (brother)
(new SetRelationship())->execute([
    'account_id' => $user->account_id,
    'vault_id' => $john->vault_id,
    'author_id' => $user->id,
    'contact_id' => $john->id,
    'other_contact_id' => $emma->id,
    'relationship_type_id' => $brotherTypeId,
]);

// 2. Emma → John (sister)
(new SetRelationship())->execute([
    'account_id' => $user->account_id,
    'vault_id' => $emma->vault_id,
    'author_id' => $user->id,
    'contact_id' => $emma->id,
    'other_contact_id' => $john->id,
    'relationship_type_id' => $sisterTypeId,  // Reverse type!
]);
```

### Pattern 2: Group Pivot Tables

Groups use pivot tables with optional roles:

```php
// contact_group pivot table structure:
// - contact_id (UUID)
// - group_id (integer)
// - group_type_role_id (integer, nullable)

// Add contact to group with role
$group->contacts()->syncWithoutDetaching([
    $contact->id => ['group_type_role_id' => $roleId],
]);

// Remove contact from group
$group->contacts()->detach([$contact->id]);
```

### Pattern 3: Life Event Participants

Life events support multiple participants with two-level associations:

```php
// For each participant:
// 1. Link to life event
$participant->lifeEvents()->attach($lifeEvent->id);

// 2. Link to parent timeline event
$participant->timelineEvents()->syncWithoutDetaching($timelineEvent->id);

// This creates entries in:
// - contact_life_event pivot table
// - contact_timeline_event pivot table
```

### Pattern 4: Activity Feed Creation

Many services automatically create feed items:

```php
// After significant action, create feed item
$feedItem = ContactFeedItem::create([
    'author_id' => $user->id,
    'contact_id' => $contact->id,
    'action' => ContactFeedItem::ACTION_ADDED_TO_GROUP,
    'description' => $group->name,
]);

// Link to related entity via polymorphic relationship
$group->feedItem()->save($feedItem);
```

### Pattern 5: Call Logs with Metadata

Calls capture comprehensive metadata:

```php
Call::create([
    'contact_id' => $contactId,
    'author_id' => $userId,
    'author_name' => $user->name,  // Snapshot
    'called_at' => '2026-02-08',
    'type' => 'audio',  // or 'video'
    'who_initiated' => 'me',  // or 'contact'
    'answered' => true,
    'duration' => 25,  // minutes
    'call_reason_id' => 2,  // Optional
    'emotion_id' => 5,  // Optional
    'description' => 'Free text notes',
]);
```

---

## Summary

**Total Tools**: 20

**Relationships (5)**:

- 1 service for create/update (`SetRelationship`)
- 1 service for delete (`UnsetRelationship`)
- Must handle bidirectional creation manually
- Uses pivot table: `contact_contact`

**Groups (5)**:

- 5 dedicated services (Create, Add, Remove, Destroy, Update)
- Uses pivot table: `contact_group` with optional `group_type_role_id`
- Automatically creates feed items

**Call Logs (4)**:

- 3 dedicated services (Create, Update, Destroy)
- Rich metadata: duration, reason, emotion, type, initiator
- Snapshots author name for historical record

**Life Events (4)**:

- 3 dedicated services (Create, Update, Destroy)
- Multi-participant with two-level associations
- Rich metadata: location, cost, duration, distance

**Activity Feed (2)**:

- Contact-specific and vault-wide views
- Aggregates 20+ action types
- ViewHelper transforms to human-readable format

**Key Characteristics**:

- Bidirectional relationships require two service calls
- Extensive use of pivot tables for many-to-many
- Automatic feed item creation for audit trail
- Rich metadata support across all entity types
- Participant tracking for events
- Historical snapshots (author names)
