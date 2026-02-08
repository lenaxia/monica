# Context Management User Stories

**Category**: Context Management  
**Phase**: 1 (MVP)  
**Priority**: CRITICAL (Required for natural AI conversation)  
**Story Count**: 8 stories

---

## Overview

Context Management is the **most critical** category for the MCP server. Without it, AI cannot handle natural language like "add a note about coffee preference" (which contact?). These stories enable the AI to maintain conversation state, resolve entity references, handle ambiguity, and provide undo/redo functionality.

---

## Stories

### [CTX-001] Maintain Conversation Context

**Phase**: 1  
**Priority**: Critical  
**Effort**: L

**User Story**:
As an AI assistant  
I want to maintain conversation context across multiple interactions  
So that users don't need to repeat contact names in every request

**Acceptance Criteria**:

- [ ] Session created on first interaction
- [ ] Session stored in Redis with 60-minute TTL
- [ ] Recent entity stack (LIFO, max 5 contacts)
- [ ] Each entity has confidence score (0-100)
- [ ] Entity context tracked ('viewing', 'editing', 'mentioned')
- [ ] Session refreshed on each interaction
- [ ] Session expires after 60 minutes of inactivity
- [ ] Can handle multiple parallel sessions per user
- [ ] Session includes vault_id, account_id, author_id

**Related Tools**: `monica_context_get`, Context Manager infrastructure

**Example Flow**:

```
User: "Show me Emma Thompson's details"
  → AI creates session, adds Emma to context (viewing, confidence=100)

User: "Add a note that she likes coffee"
  → AI resolves "she" to Emma (from context)
  → Creates note for Emma
  → Updates Emma's context (editing, confidence=100)

User: "Create a reminder to call her next week"
  → AI resolves "her" to Emma
  → Creates reminder for Emma
```

**Technical Details**:

```typescript
interface ConversationContext {
  session_id: string;
  account_id: string;
  vault_id: string;
  author_id: string;
  recent_entities: RecentEntity[];
  operation_history: OperationRecord[];
  created_at: timestamp;
  last_active_at: timestamp;
  expires_at: timestamp;
}

interface RecentEntity {
  entity_type: 'contact' | 'group' | 'vault';
  entity_id: string;
  entity_name: string;
  mentioned_at: timestamp;
  context: 'viewing' | 'editing' | 'mentioned';
  confidence: number;
}
```

**Dependencies**: None (foundational)

**Notes**:

- Stored in Redis: `session:{session_id}:context`
- TTL: 3600 seconds (60 minutes)
- Size limit: 5 recent entities (LIFO)
- Automatic expiration cleanup

---

### [CTX-002] Resolve Entity References

**Phase**: 1  
**Priority**: Critical  
**Effort**: XL

**User Story**:
As an AI assistant  
I want to resolve contact names and pronouns to actual contact IDs  
So that users can speak naturally without using technical identifiers

**Acceptance Criteria**:

- [ ] Resolve explicit name ("Emma Thompson" → contact_id)
- [ ] Resolve partial name ("Emma" → contact_id if unambiguous)
- [ ] Resolve pronoun ("she" → most recent female contact)
- [ ] Resolve pronoun ("he" → most recent male contact)
- [ ] Resolve pronoun ("they" → most recent contact or group)
- [ ] Resolve relationship ("my mom" → contact with relationship=mother)
- [ ] Handle fuzzy matching for typos
- [ ] Return confidence score with resolution
- [ ] Throw AmbiguityError if multiple matches
- [ ] Throw NoContextError if no matches

**Related Tools**: `monica_context_resolve_entity`

**Resolution Logic**:

```typescript
resolveContact(identifier: string): Contact | AmbiguityError {
  // 1. Exact UUID match
  if (isUUID(identifier)) return findContact(identifier);

  // 2. Exact name match
  const exactMatch = findContactByExactName(identifier);
  if (exactMatch) return exactMatch;

  // 3. Recent context match
  const recentMatch = findInRecentEntities(identifier);
  if (recentMatch && recentMatch.confidence > 80) {
    return recentMatch.contact;
  }

  // 4. Fuzzy name match
  const fuzzyMatches = findContactsByFuzzyName(identifier);
  if (fuzzyMatches.length === 1) {
    return fuzzyMatches[0];
  }
  if (fuzzyMatches.length > 1) {
    throw new AmbiguityError(fuzzyMatches);
  }

  // 5. No match
  throw new NoContextError();
}

resolvePronoun(pronoun: string): Contact {
  if (pronoun in ['she', 'her']) {
    return getMostRecentContactWithGender('female');
  }
  if (pronoun in ['he', 'him']) {
    return getMostRecentContactWithGender('male');
  }
  if (pronoun in ['they', 'them']) {
    return getMostRecentContact();
  }
}
```

**Example Conversations**:

```
User: "Show me Emma Thompson"
  → AI: Exact name match → contact_id=uuid-123

User: "Add a note that she likes coffee"
  → AI: Resolves "she" to Emma (most recent female)

User: "Tell me about my mom"
  → AI: Queries relationships where type='mother'

User: "Show me Ema's profile" (typo)
  → AI: Fuzzy match finds "Emma Thompson"
```

**Dependencies**: CTX-001

**Notes**:

- Levenshtein distance for fuzzy matching
- Phonetic matching (soundex) as fallback
- Cache resolution results (5-min TTL)
- Log all resolutions for debugging

---

### [CTX-003] Handle Ambiguous References

**Phase**: 1  
**Priority**: Critical  
**Effort**: M

**User Story**:
As an AI assistant  
I want to detect and resolve ambiguous contact references  
So that operations are performed on the correct person

**Acceptance Criteria**:

- [ ] Detect when multiple contacts match identifier
- [ ] Present candidates with context
- [ ] Include confidence scores
- [ ] Show recent interaction info
- [ ] Allow user to select correct contact
- [ ] Update context with selected contact
- [ ] Handle "cancel" or "neither"
- [ ] Provide helpful suggestions

**Related Tools**: `monica_context_disambiguate`

**Example Conversations**:

```
User: "Add a note about coffee"
AI: "I see you were recently discussing Emma Thompson and Emily Watson.
     Which one should I add the note to?
     1. Emma Thompson (viewed 10 seconds ago)
     2. Emily Watson (mentioned 2 minutes ago)"
User: "Emma Thompson"
AI: "Added note to Emma Thompson: likes coffee"

---

User: "Show me Emma's details"
AI: "I found 2 contacts named Emma:
     1. Emma Thompson (emma@example.com) - last contacted 5 days ago
     2. Emma Watson (emma.w@company.com) - last contacted 3 months ago

     Which one did you mean?"
User: "The first one"
AI: [Shows Emma Thompson's details]
```

**Response Format**:

```json
{
  "success": false,
  "error": {
    "code": "AMBIGUOUS_ENTITY",
    "message": "Multiple contacts match 'Emma'",
    "disambiguation": {
      "query": "Emma",
      "candidates": [
        {
          "id": "uuid-1",
          "name": "Emma Thompson",
          "confidence": 75,
          "context": "Viewed 10 seconds ago",
          "email": "emma@example.com"
        },
        {
          "id": "uuid-2",
          "name": "Emma Watson",
          "confidence": 45,
          "context": "Mentioned 2 minutes ago",
          "email": "emma.w@company.com"
        }
      ],
      "suggestion": "Emma Thompson (most recent)"
    }
  },
  "actions": {
    "select_1": {
      "tool": "monica_context_resolve_entity",
      "params": { "entity_id": "uuid-1" }
    },
    "select_2": {
      "tool": "monica_context_resolve_entity",
      "params": { "entity_id": "uuid-2" }
    }
  }
}
```

**Dependencies**: CTX-001, CTX-002

**Notes**:

- Threshold: >1 match with confidence >60 = ambiguous
- Rank candidates by confidence + recency
- Allow numeric selection (1, 2, 3)
- Support "the first one", "the recent one"

---

### [CTX-004] Undo Last Operation

**Phase**: 1  
**Priority**: Critical  
**Effort**: XL

**User Story**:
As a user  
I want to undo my last action  
So that I can correct mistakes without manual cleanup

**Acceptance Criteria**:

- [ ] Undo creates (soft delete)
- [ ] Undo updates (restore snapshot)
- [ ] Undo deletes (restore from soft-delete)
- [ ] Works for contacts, notes, calls, gifts, etc.
- [ ] Confirmation message with details
- [ ] Cannot undo external syncs (CardDAV)
- [ ] Operation history preserved
- [ ] Can undo last 20 operations
- [ ] 7-day undo window

**Related Tools**: `monica_operation_undo`, `monica_operation_history`

**Example Conversations**:

```
User: "Delete Emma Thompson"
AI: "Deleted Emma Thompson"
User: "Wait, undo that!"
AI: "Undone: Restored Emma Thompson"

---

User: "Update Emma's email to wrong@email.com"
AI: "Updated Emma's email"
User: "Oops, that's wrong. Undo"
AI: "Undone: Restored Emma's email to emma@example.com"
```

**Operation Log Structure**:

```typescript
interface OperationRecord {
  id: string;
  session_id: string;
  timestamp: timestamp;
  action_type: 'CREATE' | 'UPDATE' | 'DELETE';
  tool_name: string;
  entity_type: string;
  entity_id: string;
  snapshot: object; // Before state
  changes: object; // What changed
  reversible: boolean;
  undo_complexity: 'simple' | 'complex' | 'impossible';
  natural_language: string; // User's request
}
```

**Undo Matrix**:
| Operation | Reversible | Undo Method | Complexity |
|-----------|-----------|-------------|------------|
| Create Contact | ✅ Yes | Soft delete | Simple |
| Update Contact | ✅ Yes | Restore snapshot | Simple |
| Delete Contact | ✅ Yes (30 days) | Restore from soft-delete | Simple |
| Create Note | ✅ Yes | Delete note | Simple |
| Log Call | ✅ Yes | Delete call | Simple |
| Create Relationship | ✅ Yes | Delete relationship | Simple |
| Batch Operation | ✅ Yes | Reverse all in group | Complex |
| CardDAV Sync | ❌ No | Cannot undo | N/A |

**Dependencies**: CTX-001

**Notes**:

- Store in Redis: `session:{id}:operations` (LPUSH)
- Keep last 20 operations
- Snapshots stored as JSON
- Cascade undo for related entities

---

### [CTX-005] Redo Undone Operation

**Phase**: 1  
**Priority**: High  
**Effort**: M

**User Story**:
As a user  
I want to redo an operation I just undid  
So that I can change my mind without re-typing the command

**Acceptance Criteria**:

- [ ] Redo last undone operation
- [ ] Redo stack cleared on new operation
- [ ] Confirmation message
- [ ] Works for all reversible operations
- [ ] Can redo multiple operations

**Related Tools**: `monica_operation_redo`

**Example Conversations**:

```
User: "Delete Emma"
AI: "Deleted Emma Thompson"
User: "Undo"
AI: "Undone: Restored Emma Thompson"
User: "Actually, redo that"
AI: "Redone: Deleted Emma Thompson"
```

**Redo Stack Logic**:

```
Operations: [op1, op2, op3]
Redo Stack: []

User undoes op3:
Operations: [op1, op2]
Redo Stack: [op3]

User redoes:
Operations: [op1, op2, op3]
Redo Stack: []

User performs op4:
Operations: [op1, op2, op3, op4]
Redo Stack: [] // Cleared!
```

**Dependencies**: CTX-004

**Notes**:

- Standard undo/redo stack behavior
- Redo clears on new operation
- Store in Redis alongside undo stack

---

### [CTX-006] Get Conversation Context

**Phase**: 1  
**Priority**: Medium  
**Effort**: S

**User Story**:
As an AI assistant  
I want to retrieve the current conversation context  
So that I can make informed decisions about entity resolution

**Acceptance Criteria**:

- [ ] Returns session metadata
- [ ] Returns recent entities (last 5)
- [ ] Returns operation history (last 20)
- [ ] Returns active vault
- [ ] Returns confidence scores
- [ ] Fast response (<50ms)

**Related Tools**: `monica_context_get`

**Response Example**:

```json
{
  "session_id": "sess-uuid-123",
  "active_vault": {
    "id": "vault-uuid",
    "name": "Personal"
  },
  "recent_entities": [
    {
      "type": "contact",
      "id": "contact-uuid-1",
      "name": "Emma Thompson",
      "context": "editing",
      "mentioned_at": "2026-02-08T10:30:45Z",
      "confidence": 100
    },
    {
      "type": "contact",
      "id": "contact-uuid-2",
      "name": "John Smith",
      "context": "mentioned",
      "mentioned_at": "2026-02-08T10:29:12Z",
      "confidence": 85
    }
  ],
  "operation_history": [
    {
      "id": "op-uuid-1",
      "action": "note_created",
      "entity": "Emma Thompson",
      "timestamp": "2026-02-08T10:30:50Z",
      "reversible": true
    }
  ],
  "session_age": "5 minutes",
  "expires_in": "55 minutes"
}
```

**Dependencies**: CTX-001

**Notes**:

- Debugging tool for AI agents
- Can help explain decisions to users
- Low overhead (Redis GET)

---

### [CTX-007] List Recent Contacts

**Phase**: 1  
**Priority**: Medium  
**Effort**: S

**User Story**:
As a user  
I want to see which contacts I've recently discussed  
So that I can continue conversations naturally

**Acceptance Criteria**:

- [ ] Returns last 5 contacts from context
- [ ] Ordered by recency
- [ ] Shows last interaction type
- [ ] Shows confidence scores
- [ ] User-friendly format

**Related Tools**: `monica_context_recent_contacts`

**Example Conversation**:

```
User: "Who have we been talking about?"
AI: "Recently discussed contacts:
     1. Emma Thompson (editing, just now)
     2. John Smith (mentioned, 2 minutes ago)
     3. Sarah Miller (viewing, 5 minutes ago)"

User: "Add a note about coffee to the first one"
AI: "Added note to Emma Thompson: likes coffee"
```

**Dependencies**: CTX-001

**Notes**:

- Helper for when user forgets context
- Useful after long pauses
- Can be automatic after 10+ minutes idle

---

### [CTX-008] Clear Conversation Context

**Phase**: 1  
**Priority**: Medium  
**Effort**: S

**User Story**:
As a user  
I want to clear my conversation context  
So that I can start fresh without entity resolution confusion

**Acceptance Criteria**:

- [ ] Clears recent entities
- [ ] Preserves operation history (for undo)
- [ ] Confirmation message
- [ ] Session remains active
- [ ] Vault context preserved

**Related Tools**: `monica_context_clear`

**Example Conversation**:

```
User: "Clear context"
AI: "Conversation context cleared. Starting fresh!"

User: "Add a note about coffee"
AI: "Which contact should I add this note to?"
```

**Dependencies**: CTX-001

**Notes**:

- Useful when switching topics
- Doesn't end session (just clears entities)
- Undo still available

---

## Story Summary

**Total Stories**: 8  
**Critical**: 4 (CTX-001 to CTX-004) - **Must have for MVP**  
**High**: 1 (CTX-005)  
**Medium**: 3 (CTX-006 to CTX-008)

**Estimated Effort**: 18-22 person-days  
**Timeline**: Week 2 of Phase 1 (after foundation)

---

## Implementation Notes

### Redis Schema

```
# Session context
session:{session_id}:context = JSON(ConversationContext)
TTL: 3600 seconds

# Recent entities (sorted set by timestamp)
session:{session_id}:entities = ZADD (score=timestamp)
TTL: 3600 seconds

# Operation history (list, LIFO)
session:{session_id}:operations = LPUSH
TTL: 604800 seconds (7 days)

# Redo stack (list, LIFO)
session:{session_id}:redo = LPUSH
TTL: 3600 seconds
```

### Performance Targets

- Context retrieval: <50ms (p95)
- Entity resolution: <200ms (p95)
- Undo operation: <500ms (p95)
- Session creation: <100ms (p95)

### Error Handling

```typescript
// Custom exceptions
class AmbiguityError extends Error {
  candidates: Contact[];
  suggestion: Contact | null;
}

class NoContextError extends Error {
  suggestions: string[];
}

class CannotUndoException extends Error {
  reason: string;
}
```

---

## Testing Requirements

### Unit Tests (Required)

- ✅ Context creation and expiry
- ✅ Entity resolution (all scenarios)
- ✅ Pronoun resolution
- ✅ Ambiguity detection
- ✅ Undo/redo logic
- ✅ Snapshot creation/restoration

### Integration Tests (Required)

- ✅ Multi-turn conversation flow
- ✅ Context switches between contacts
- ✅ Undo/redo workflow
- ✅ Session expiry handling

### Load Tests (Required)

- ✅ 100 concurrent sessions
- ✅ Context size limits
- ✅ Redis performance under load

---

**Critical Note**: These stories are **essential** for the MCP server. Without context management, users would need to specify contact names explicitly in every request, making the AI assistant feel robotic and frustrating to use.

**Next**: [Metadata Stories](./07_metadata.md)
