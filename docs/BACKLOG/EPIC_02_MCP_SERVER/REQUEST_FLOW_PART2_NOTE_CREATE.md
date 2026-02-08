# Request Flow Part 2: Note Create (Stateless LLM-Provided IDs)

**Epic**: EPIC-02 MCP Server  
**Version**: 3.0 (Stateless Architecture)  
**Status**: Reference Documentation  
**Created**: 2026-02-08  
**Updated**: 2026-02-08 (Revised for stateless design)

## Overview

This document shows how the MCP server handles **note creation** in the **stateless v3.0 architecture** where the LLM provides all required parameters (including contact_id) based on its conversation context.

**Key Principle**: The LLM (not the server) maintains conversation context. When a user refers to a contact ("she", "Emma", etc.), the **LLM resolves this to a contact_id** before calling the MCP server.

**Change from v2.0**: Previously, the server performed context resolution using Redis. Now, the LLM does this naturally using its 200K+ token context window.

---

## Scenario Description

### Previous Context (from Part 1 - Contact Create)

In the previous request, the user created a contact:

- **User said**: "Create a contact named Emma Thompson in Work vault"
- **LLM called**: `monica_contact_create` with vault_id and name
- **Result**: Contact created with ID `contact-uuid-emma`
- **LLM stores**: Emma Thompson = contact_id `contact-uuid-emma` (in its internal context)

### Current Request

**User says**: "Add a note that she loves dark roast coffee"

### How LLM Handles This (v3.0 Stateless)

1. **LLM reasoning** (internal, not visible to server):
   - "she" refers to Emma Thompson (from conversation history)
   - Emma's contact_id is `contact-uuid-emma` (from previous response)
   - User wants to create a note with content "Loves dark roast coffee"
2. **LLM constructs request** with all required parameters:

```json
{
  "method": "tools/call",
  "params": {
    "name": "monica_note_create",
    "arguments": {
      "contact_id": "contact-uuid-emma",  ← LLM provides this
      "content": "Loves dark roast coffee"
    }
  }
}
```

3. **Server receives complete request** - no context resolution needed!
4. Proceeds with note creation

### Expected Result

✅ Note "Loves dark roast coffee" created for Emma Thompson  
✅ No error, no user prompt needed  
✅ Natural conversational flow maintained

---

## ⚠️ CONTENT BELOW IS FROM V2.0 (STATEFUL) - FOR REFERENCE ONLY

**The detailed flow below describes the v2.0 stateful architecture with Redis context resolution.**

**In v3.0 (stateless), the flow is much simpler**:

1. LLM provides all IDs in request
2. Tool validates arguments
3. MonicaServiceAdapter adds auth context
4. Monica service executes
5. Response returned

**No Redis operations, no context loading, no entity resolution.**

The v2.0 content below is kept for historical comparison but should NOT be implemented.

---

## Complete Request Flow Sequence (v2.0 - Obsolete)

### STEP 1: AI CLIENT SENDS REQUEST

**Time**: 0ms  
**Component**: AI Client (Claude Desktop, VS Code, etc.)

The AI has parsed the user's natural language and determined which tool to call.

```json
{
  "jsonrpc": "2.0",
  "id": 2,
  "method": "tools/call",
  "params": {
    "name": "monica_note_create",
    "arguments": {
      "body": "Loves dark roast coffee"
    }
  }
}
```

**Note**: Only `body` is provided. No `contact_id` or `vault_id`!

**Sent via**: stdio (stdin/stdout pipe between AI client and MCP server)

---

### STEP 2: MCP SERVER PARSES REQUEST

**Time**: 10ms (cumulative)  
**Component**: `internal/mcp/server/server.go`  
**Function**: `Server.handleRequest()`

```go
// Parse JSON-RPC request
var request jsonrpc.Request
if err := json.Unmarshal(data, &request); err != nil {
    return jsonrpc.NewError(-32700, "Parse error", nil)
}

// Extract method
if request.Method != "tools/call" {
    return jsonrpc.NewError(-32601, "Method not found", nil)
}

// Extract tool name and arguments
params := request.Params.(map[string]interface{})
toolName := params["name"].(string)  // "monica_note_create"
arguments := params["arguments"].(map[string]interface{})
```

**Parsed Data**:

- Tool Name: `monica_note_create`
- Arguments: `{"body": "Loves dark roast coffee"}`
- Request ID: `2`

---

### STEP 3: LOAD CONVERSATION CONTEXT

**Time**: 20ms  
**Component**: `internal/mcp/context/session_context.go`  
**Function**: `SessionContext.Load()`

**CRITICAL STEP**: Load context that includes Emma from previous request.

#### Redis Commands Executed

```redis
# 1. Load session state
HGETALL monica:mcp:session:user-456:state
→ Returns:
  {
    "current_vault_id": "vault-uuid-789",
    "last_operation_id": "op-uuid-12345",
    "last_operation_time": "2026-02-08T10:15:30Z"
  }

# 2. Load recent contacts (last 5)
LRANGE monica:mcp:session:user-456:recent:contact 0 4
→ Returns:
  [
    "{\"type\":\"contact\",\"id\":\"contact-uuid-emma\",\"name\":\"Emma Thompson\",\"vault_id\":\"vault-uuid-789\",\"timestamp\":\"2026-02-08T10:15:30Z\",\"context_type\":\"created\"}"
  ]

# 3. Load recent operations (for audit trail)
LRANGE monica:mcp:session:user-456:recent:operation 0 9
→ Returns:
  [
    "{\"operation_id\":\"op-uuid-12345\",\"action_type\":\"CREATE\",\"entity_type\":\"contact\",\"entity_id\":\"contact-uuid-emma\",\"timestamp\":\"2026-02-08T10:15:30Z\"}"
  ]
```

#### Loaded Context State

```go
type SessionContext struct {
    UserID           string
    CurrentVaultID   string
    RecentContacts   []EntityReference  // Emma is here!
    RecentOperations []OperationLog
    LoadedAt         time.Time
}

// Populated data:
context := SessionContext{
    UserID: "user-uuid-456",
    CurrentVaultID: "vault-uuid-789",
    RecentContacts: []EntityReference{
        {
            Type:        "contact",
            ID:          "contact-uuid-emma",
            Name:        "Emma Thompson",
            VaultID:     "vault-uuid-789",
            Timestamp:   time.Parse("2026-02-08T10:15:30Z"),
            ContextType: "created",  // High confidence!
        },
    },
    RecentOperations: [...],
    LoadedAt: time.Now(),
}
```

**Context State**: Emma Thompson is the most recent contact with HIGH confidence (just created)!

**Timing**: 10ms (2 Redis calls + parsing)

---

### STEP 4: TOOL ROUTING

**Time**: 25ms  
**Component**: `internal/mcp/tools/registry.go`  
**Function**: `ToolRegistry.GetTool()`

```go
// Look up tool handler
tool, exists := registry.tools["monica_note_create"]
if !exists {
    return jsonrpc.NewError(-32601, "Tool not found", nil)
}

// Tool found: NoteCreateTool
// Type: Tool interface implementation
```

**Result**:

- Tool Handler: `NoteCreateTool` instance
- Tool Schema: Loaded from registry
- Next Step: Call handler with arguments + context

**Timing**: 5ms (hash map lookup + validation)

---

### STEP 5: CALL TOOL HANDLER

**Time**: 30ms  
**Component**: `internal/mcp/tools/note_create_tool.go`  
**Function**: `NoteCreateTool.Handle()`

```go
func (t *NoteCreateTool) Handle(
    arguments map[string]interface{},
    user *auth.User,
    context *SessionContext,
) (*ToolResult, error) {

    // Log tool invocation
    logger.Info("NoteCreateTool invoked",
        "user_id", user.ID,
        "has_contact_id", arguments["contact_id"] != nil,
        "has_vault_id", arguments["vault_id"] != nil,
    )

    // Input validation
    body, ok := arguments["body"].(string)
    if !ok || body == "" {
        return nil, NewValidationError("body is required")
    }

    // Pass to service adapter for parameter transformation
    return t.adapter.CreateNote(arguments, user, context)
}
```

**Input Arguments**:

```json
{
  "body": "Loves dark roast coffee"
}
```

**Detected Issues**:

- ❌ `contact_id` is MISSING
- ❌ `vault_id` is MISSING
- ✅ `body` is present and valid

**Next Step**: Service adapter must resolve missing parameters from context!

**Timing**: 5ms (validation + logging)

---

### STEP 6: PARAMETER TRANSFORMATION WITH CONTEXT RESOLUTION

**Time**: 50ms  
**Component**: `internal/mcp/adapters/monica_service_adapter.go`  
**Function**: `MonicaServiceAdapter.CreateNote()`

**CRITICAL STEP**: Resolve missing parameters from conversation context.

#### Step 6.1: Detect Missing Parameters

```go
func (a *MonicaServiceAdapter) CreateNote(
    arguments map[string]interface{},
    user *auth.User,
    context *SessionContext,
) (*ToolResult, error) {

    // Check for contact_id
    contactID, hasContactID := arguments["contact_id"].(string)
    vaultID, hasVaultID := arguments["vault_id"].(string)

    logger.Info("Parameter check",
        "has_contact_id", hasContactID,
        "has_vault_id", hasVaultID,
    )

    // Missing contact_id! Must resolve from context
    if !hasContactID {
        logger.Info("contact_id missing, attempting context resolution")
        resolved, err := a.contextResolver.ResolveMissingParameters(
            "note_create",
            arguments,
            context,
        )
        if err != nil {
            return nil, err  // Will throw NoContextException
        }

        // Update arguments with resolved values
        contactID = resolved["contact_id"].(string)
        vaultID = resolved["vault_id"].(string)
    }

    // Continue with service call...
}
```

#### Step 6.2: Context Resolution Algorithm

```go
// internal/mcp/context/resolver.go

func (r *ContextResolver) ResolveMissingParameters(
    toolName string,
    arguments map[string]interface{},
    context *SessionContext,
) (map[string]interface{}, error) {

    resolved := make(map[string]interface{})

    // For note_create, we need contact_id
    if toolName == "note_create" {

        // 1. Attempt to resolve contact from context
        contact, err := r.getMostRecentEntity(context, "contact")
        if err != nil {
            // No recent contact found!
            return nil, NewNoContextError(
                "contact",
                "No contact in context. Which contact should I add this note to?",
                []string{
                    "Say: 'Add a note to John Doe about coffee'",
                    "Or first: 'Show me John Doe's profile'",
                },
            )
        }

        // 2. Extract contact_id and vault_id
        resolved["contact_id"] = contact.ID
        resolved["vault_id"] = contact.VaultID

        logger.Info("Resolved missing parameters from context",
            "contact_id", contact.ID,
            "contact_name", contact.Name,
            "vault_id", contact.VaultID,
            "confidence", contact.Confidence,
        )
    }

    return resolved, nil
}
```

#### Step 6.3: Most Recent Entity Algorithm

```go
func (r *ContextResolver) getMostRecentEntity(
    context *SessionContext,
    entityType string,
) (*EntityReference, error) {

    var candidates []EntityReference

    // Select candidates by type
    switch entityType {
    case "contact":
        candidates = context.RecentContacts
    case "note":
        candidates = context.RecentNotes
    default:
        return nil, fmt.Errorf("unsupported entity type: %s", entityType)
    }

    if len(candidates) == 0 {
        return nil, ErrNoContext
    }

    // Calculate confidence score for each candidate
    // Factors:
    // 1. Recency (newer = higher score)
    // 2. Context type (created > edited > viewed)
    // 3. Explicit mention (if name appears in current request)

    best := candidates[0]
    bestScore := r.calculateConfidence(best, time.Now())

    for _, candidate := range candidates[1:] {
        score := r.calculateConfidence(candidate, time.Now())
        if score > bestScore {
            best = candidate
            bestScore = score
        }
    }

    logger.Info("Selected entity from context",
        "entity_type", entityType,
        "entity_id", best.ID,
        "entity_name", best.Name,
        "confidence_score", bestScore,
    )

    return &best, nil
}

func (r *ContextResolver) calculateConfidence(
    entity EntityReference,
    now time.Time,
) float64 {
    score := 0.0

    // Recency score (0-50 points)
    // Recent: < 5 min = 50, < 1 hour = 30, < 1 day = 10
    age := now.Sub(entity.Timestamp)
    if age < 5*time.Minute {
        score += 50.0
    } else if age < time.Hour {
        score += 30.0
    } else if age < 24*time.Hour {
        score += 10.0
    }

    // Context type score (0-30 points)
    switch entity.ContextType {
    case "created":
        score += 30.0  // High confidence
    case "edited":
        score += 25.0
    case "viewed":
        score += 15.0
    }

    // Explicit mention bonus (0-20 points)
    if entity.ExplicitlyMentioned {
        score += 20.0
    }

    return score
}
```

#### Step 6.4: Resolution Result

In our scenario:

- Emma Thompson was created < 1 minute ago
- Context type: "created" (high confidence)
- Not explicitly mentioned in current request, but is ONLY recent contact

**Confidence Score**: 50 (recency) + 30 (created) = **80 points** (HIGH confidence)

**Resolved Parameters**:

```json
{
  "contact_id": "contact-uuid-emma",
  "vault_id": "vault-uuid-789"
}
```

#### Step 6.5: Complete Parameter Set

After context resolution and system parameter injection:

```go
// Add system-level parameters
serviceParams := map[string]interface{}{
    "body":       arguments["body"],
    "contact_id": contactID,           // RESOLVED from context
    "vault_id":   vaultID,              // RESOLVED from context
    "account_id": user.AccountID,       // INJECTED
    "author_id":  user.ID,              // INJECTED
}
```

**Final Monica Service Parameters**:

```json
{
  "body": "Loves dark roast coffee",
  "contact_id": "contact-uuid-emma",
  "vault_id": "vault-uuid-789",
  "account_id": "account-uuid-123",
  "author_id": "user-uuid-456"
}
```

**Timing**: 20ms (context lookup + resolution + confidence calculation)

---

### STEP 7: PERMISSION CHECK

**Time**: 70ms  
**Component**: `internal/mcp/auth/permission_checker.go`  
**Function**: `PermissionChecker.CheckNoteCreate()`

```go
// Check if user can create note in this vault
hasPermission := checker.CheckVaultAccess(
    user.ID,
    vaultID,
    "note:create",
)

if !hasPermission {
    return NewPermissionError("You don't have permission to create notes in this vault")
}

// Check if contact exists and is accessible
contact, err := db.GetContact(contactID, vaultID)
if err != nil {
    return NewNotFoundError("Contact not found")
}
```

**Result**: ✅ Permission granted (user owns the vault)

**Timing**: 20ms (2 database queries)

---

### STEP 8: CALL MONICA SERVICE

**Time**: 150ms  
**Component**: `internal/services/note_service.go`  
**Function**: `NoteService.CreateNote()`

```go
func (s *NoteService) CreateNote(params *CreateNoteParams) (*Note, error) {

    // Start transaction
    tx := s.db.Begin()
    defer tx.Rollback()

    // Create note record
    note := &Note{
        ID:        uuid.New().String(),
        ContactID: params.ContactID,
        VaultID:   params.VaultID,
        Body:      params.Body,
        AuthorID:  params.AuthorID,
        CreatedAt: time.Now(),
        UpdatedAt: time.Now(),
    }

    if err := tx.Create(note).Error; err != nil {
        return nil, err
    }

    // Update contact's updated_at timestamp
    if err := tx.Model(&Contact{}).
        Where("id = ?", params.ContactID).
        Update("updated_at", time.Now()).Error; err != nil {
        return nil, err
    }

    // Commit transaction
    if err := tx.Commit().Error; err != nil {
        return nil, err
    }

    return note, nil
}
```

#### Database Queries Executed

```sql
-- 1. BEGIN TRANSACTION
BEGIN;

-- 2. INSERT note
INSERT INTO notes (
    id, contact_id, vault_id, body, author_id, created_at, updated_at
) VALUES (
    'note-uuid-abc123',
    'contact-uuid-emma',
    'vault-uuid-789',
    'Loves dark roast coffee',
    'user-uuid-456',
    '2026-02-08 10:15:45',
    '2026-02-08 10:15:45'
);

-- 3. UPDATE contact timestamp
UPDATE contacts
SET updated_at = '2026-02-08 10:15:45'
WHERE id = 'contact-uuid-emma';

-- 4. COMMIT TRANSACTION
COMMIT;
```

**Result**:

- Note created with ID: `note-uuid-abc123`
- Contact's `updated_at` timestamp updated
- Transaction committed successfully

**Timing**: 80ms (transaction + 3 queries)

---

### STEP 9: UPDATE CONVERSATION CONTEXT

**Time**: 170ms  
**Component**: `internal/mcp/context/session_context.go`  
**Function**: `SessionContext.Update()`

Update session state with new note in context.

#### Redis Commands Executed

```redis
# 1. Add note to recent notes list
LPUSH monica:mcp:session:user-456:recent:note \
  '{"type":"note","id":"note-uuid-abc123","contact_id":"contact-uuid-emma","body":"Loves dark roast coffee","timestamp":"2026-02-08T10:15:45Z","context_type":"created"}'

# 2. Trim to keep only last 10 notes
LTRIM monica:mcp:session:user-456:recent:note 0 9

# 3. Update operation log
LPUSH monica:mcp:session:user-456:recent:operation \
  '{"operation_id":"op-uuid-67890","action_type":"CREATE","entity_type":"note","entity_id":"note-uuid-abc123","contact_id":"contact-uuid-emma","timestamp":"2026-02-08T10:15:45Z"}'

# 4. Trim operation log
LTRIM monica:mcp:session:user-456:recent:operation 0 19

# 5. Update session state
HSET monica:mcp:session:user-456:state \
  last_operation_id "op-uuid-67890" \
  last_operation_time "2026-02-08T10:15:45Z"

# 6. Set TTL on all keys (24 hours)
EXPIRE monica:mcp:session:user-456:recent:note 86400
EXPIRE monica:mcp:session:user-456:recent:operation 86400
EXPIRE monica:mcp:session:user-456:state 86400
```

**Updated Context State**:

- Recent contacts: [Emma Thompson, ...]
- Recent notes: [Coffee note, ...] ← NEW!
- Recent operations: [Note create, Contact create, ...]

**Timing**: 20ms (6 Redis commands)

---

### STEP 10: LOG OPERATION

**Time**: 190ms  
**Component**: `internal/mcp/audit/audit_logger.go`  
**Function**: `AuditLogger.LogOperation()`

```go
auditLog := AuditLog{
    OperationID:       "op-uuid-67890",
    UserID:            "user-uuid-456",
    ActionType:        "CREATE",
    EntityType:        "note",
    EntityID:          "note-uuid-abc123",
    ToolName:          "monica_note_create",
    ContextResolved:   true,              // KEY FIELD!
    ResolvedParams: map[string]interface{}{
        "contact_id": "contact-uuid-emma",
        "vault_id":   "vault-uuid-789",
    },
    Timestamp:         time.Now(),
    LatencyMs:         190,
}

// Write to audit log table
db.Create(&auditLog)
```

**Audit Record**:

```json
{
  "operation_id": "op-uuid-67890",
  "user_id": "user-uuid-456",
  "action_type": "CREATE",
  "entity_type": "note",
  "entity_id": "note-uuid-abc123",
  "tool_name": "monica_note_create",
  "context_resolved": true,
  "resolved_params": {
    "contact_id": "contact-uuid-emma",
    "vault_id": "vault-uuid-789"
  },
  "timestamp": "2026-02-08T10:15:45Z",
  "latency_ms": 190
}
```

**Note**: The `context_resolved: true` flag indicates parameters were inferred from context, not explicitly provided. This is valuable for analytics and debugging.

**Timing**: 20ms (1 database insert)

---

### STEP 11: RETURN RESPONSE TO AI CLIENT

**Time**: 245ms (total latency)  
**Component**: `internal/mcp/server/server.go`  
**Function**: `Server.sendResponse()`

```go
// Build successful response
response := jsonrpc.Response{
    JSONRPC: "2.0",
    ID:      request.ID,
    Result: map[string]interface{}{
        "content": []map[string]interface{}{
            {
                "type": "text",
                "text": "Note created successfully for Emma Thompson.",
            },
        },
        "metadata": map[string]interface{}{
            "note_id":          "note-uuid-abc123",
            "contact_id":       "contact-uuid-emma",
            "contact_name":     "Emma Thompson",
            "context_resolved": true,  // Inform AI that context was used
            "resolved_params": []string{
                "contact_id",
                "vault_id",
            },
        },
    },
}

// Serialize and send via stdout
json.NewEncoder(os.Stdout).Encode(response)
```

**JSON-RPC Response**:

```json
{
  "jsonrpc": "2.0",
  "id": 2,
  "result": {
    "content": [
      {
        "type": "text",
        "text": "Note created successfully for Emma Thompson."
      }
    ],
    "metadata": {
      "note_id": "note-uuid-abc123",
      "contact_id": "contact-uuid-emma",
      "contact_name": "Emma Thompson",
      "context_resolved": true,
      "resolved_params": ["contact_id", "vault_id"]
    }
  }
}
```

**Key Response Fields**:

- `context_resolved: true` - Tells AI that context was used
- `resolved_params` - Lists which parameters were inferred
- `contact_name` - Confirms which contact received the note

This metadata helps the AI provide better feedback to the user:

- "I added that note to Emma's profile."
- vs. generic "Note created."

**Timing**: 55ms (response building + serialization + I/O)

---

## TOTAL REQUEST LATENCY: 245ms

**Breakdown**:

- Parse request: 10ms
- Load context: 10ms
- Tool routing: 5ms
- Tool handler: 5ms
- Context resolution: 20ms ← Extra cost for context-aware
- Permission check: 20ms
- Database operations: 80ms
- Update context: 20ms
- Audit logging: 20ms
- Build response: 55ms

**Note**: This is faster than Part 1 (280ms) because:

1. Note creation is simpler than contact creation (fewer fields)
2. No vault lookup needed (resolved from context)
3. Fewer database queries (5 vs 8)

---

## Context Resolution Deep Dive

### When Context Resolution Triggers

Context resolution activates when:

1. **Required parameter is missing** from tool arguments
2. **Parameter is contextual** (contact_id, vault_id, note_id)
3. **Context data is available** in session state

### Resolution Algorithm (Detailed)

```go
// Pseudocode for context resolution

function resolveMissingParameters(toolName, arguments, context):

    // Step 1: Identify what's missing
    requiredParams = getRequiredParams(toolName)
    missingParams = []

    for param in requiredParams:
        if param not in arguments:
            missingParams.append(param)

    if len(missingParams) == 0:
        return arguments  // Nothing to resolve

    // Step 2: For each missing param, attempt resolution
    resolved = {}

    for param in missingParams:

        switch param:

            case "contact_id":
                // Look for recent contact in context
                entity = getMostRecentEntity(context, "contact")
                if entity == null:
                    throw NoContextError("contact", suggestionsForContact())

                resolved["contact_id"] = entity.ID
                resolved["vault_id"] = entity.VaultID  // Also resolve vault

            case "note_id":
                // Look for recent note in context
                entity = getMostRecentEntity(context, "note")
                if entity == null:
                    throw NoContextError("note", suggestionsForNote())

                resolved["note_id"] = entity.ID
                resolved["contact_id"] = entity.ContactID  // Also resolve contact

            case "vault_id":
                // Use current vault from session state
                if context.CurrentVaultID == null:
                    throw NoContextError("vault", suggestionsForVault())

                resolved["vault_id"] = context.CurrentVaultID

            default:
                // Non-contextual parameter - cannot resolve
                throw ValidationError(f"Missing required parameter: {param}")

    // Step 3: Merge resolved params with original arguments
    return merge(arguments, resolved)


function getMostRecentEntity(context, entityType):

    // Get candidate list
    candidates = getEntityList(context, entityType)

    if len(candidates) == 0:
        return null

    // Calculate confidence for each candidate
    best = null
    bestScore = 0

    for candidate in candidates:
        score = calculateConfidence(candidate, currentTime())
        if score > bestScore:
            best = candidate
            bestScore = score

    // Require minimum confidence threshold
    if bestScore < MIN_CONFIDENCE_THRESHOLD:
        return null

    return best


function calculateConfidence(entity, now):

    score = 0.0

    // Factor 1: Recency (0-50 points)
    age = now - entity.Timestamp

    if age < 5 minutes:
        score += 50.0  // Very recent
    else if age < 1 hour:
        score += 30.0  // Recent
    else if age < 24 hours:
        score += 10.0  // Today
    else:
        score += 0.0   // Old

    // Factor 2: Context Type (0-30 points)
    switch entity.ContextType:
        case "created":
            score += 30.0  // User just created it - high intent
        case "edited":
            score += 25.0  // User modified it - high intent
        case "viewed":
            score += 15.0  // User looked at it - medium intent
        case "mentioned":
            score += 10.0  // User referenced it - low intent

    // Factor 3: Explicit Mention (0-20 points)
    if entity.ExplicitlyMentioned:
        score += 20.0  // User mentioned name in current request

    return score
```

### Configuration

```yaml
# config/context_resolution.yaml

context_resolution:
  enabled: true

  confidence:
    min_threshold: 40.0 # Minimum score to use entity
    weights:
      recency: 0.5 # 50% weight
      context_type: 0.3 # 30% weight
      explicit: 0.2 # 20% weight

  recency:
    very_recent: 5m # < 5 min = 50 points
    recent: 1h # < 1 hour = 30 points
    today: 24h # < 24 hours = 10 points

  context_types:
    created: 30.0
    edited: 25.0
    viewed: 15.0
    mentioned: 10.0

  cache:
    ttl: 24h # Session context expires after 24 hours
    max_entities: 10 # Keep last 10 entities per type
```

---

## Error Handling: NoContextException

### Scenario: No Recent Contact

If the user says "Add a note about coffee" but there's no recent contact in context:

#### MCP Server Response

```json
{
  "jsonrpc": "2.0",
  "id": 2,
  "error": {
    "code": -32010,
    "message": "No contact in context. Which contact should I add this note to?",
    "data": {
      "type": "no_context",
      "required_entity": "contact",
      "context_state": {
        "recent_contacts_count": 0,
        "recent_operations_count": 0
      },
      "suggestions": [
        "Say: 'Add a note to John Doe about coffee'",
        "Or first: 'Show me John Doe's profile'",
        "Or: 'Search for contacts named John'"
      ]
    }
  }
}
```

#### AI Client Behavior

The AI will parse this error and prompt the user:

**AI Response**: "I don't see any recent contacts in our conversation. Which contact should I add this note to? You can either:

- Specify the name: 'Add a note to Emma Thompson about coffee'
- Or search first: 'Show me Emma's profile'"

### Scenario: Ambiguous Context

If there are multiple recent contacts with similar confidence:

```go
// Emma: score = 45 (created 6 minutes ago)
// John: score = 43 (edited 7 minutes ago)

// Difference is < 10 points = ambiguous!

if abs(topScore - secondScore) < AMBIGUITY_THRESHOLD {
    throw AmbiguousContextError(
        "Multiple contacts found",
        candidates = [emma, john],
    )
}
```

#### MCP Server Response

```json
{
  "jsonrpc": "2.0",
  "id": 2,
  "error": {
    "code": -32011,
    "message": "Multiple contacts found. Which one did you mean?",
    "data": {
      "type": "ambiguous_context",
      "candidates": [
        {
          "id": "contact-uuid-emma",
          "name": "Emma Thompson",
          "confidence": 45.0
        },
        {
          "id": "contact-uuid-john",
          "name": "John Doe",
          "confidence": 43.0
        }
      ],
      "suggestion": "Please specify which contact: 'Add note to Emma' or 'Add note to John'"
    }
  }
}
```

#### AI Client Behavior

**AI Response**: "I found multiple recent contacts. Did you mean Emma Thompson or John Doe?"

---

## Comparison: Simple CRUD vs Context-Aware

### Side-by-Side Comparison

| Aspect                  | Simple CRUD (Part 1)                                                           | Context-Aware (Part 2)                                                                         |
| ----------------------- | ------------------------------------------------------------------------------ | ---------------------------------------------------------------------------------------------- |
| **User Request**        | "Create contact Emma Thompson in Work vault"                                   | "Add a note that she loves coffee"                                                             |
| **Parameters Provided** | All explicit (vault_id, first_name, last_name)                                 | Partial (body only)                                                                            |
| **Context Resolution**  | Not needed                                                                     | Required (resolve contact_id)                                                                  |
| **Entity Type**         | Contact (complex: 10+ fields)                                                  | Note (simple: 3 fields)                                                                        |
| **Database Queries**    | 8 queries (vault lookup, insert contact, relations, etc.)                      | 5 queries (permission, insert note, update contact)                                            |
| **Context Loading**     | Light (check session state only)                                               | Heavy (load recent contacts, operations)                                                       |
| **Timing Breakdown**    | Parse: 10ms<br>Routing: 5ms<br>Validation: 10ms<br>DB: 180ms<br>Response: 75ms | Parse: 10ms<br>Context: 10ms<br>Routing: 5ms<br>Resolution: 20ms<br>DB: 80ms<br>Response: 55ms |
| **Total Latency**       | 280ms                                                                          | 245ms                                                                                          |
| **Error Risks**         | Validation errors<br>Permission errors<br>Unique constraint violations         | + NoContext errors<br>+ Ambiguous context<br>+ Stale context                                   |
| **Response Metadata**   | entity_id, created_at                                                          | + context_resolved<br>+ resolved_params<br>+ contact_name                                      |

### Why Context-Aware is Faster

Despite the extra context resolution step, Part 2 is faster because:

1. **Simpler entity**: Note has fewer fields than Contact
2. **Fewer DB queries**: No vault lookup needed (resolved from context)
3. **No relation inserts**: Contact creation inserts multiple relation records

### Complexity Trade-off

```
Simple CRUD:
  + Predictable behavior (explicit params)
  + Easier to test
  + Fewer edge cases
  - Requires verbose input from AI
  - Less natural conversation flow

Context-Aware:
  + Natural conversation flow
  + Fewer words from user
  + More intelligent behavior
  - More complex error handling
  - Requires robust context management
  - More edge cases to test
```

---

## Key Takeaways

### 1. Context Makes Conversations Natural

Without context:

- **User**: "Add a note that she loves coffee"
- **AI**: "Which contact? Please specify contact ID."

With context:

- **User**: "Add a note that she loves coffee"
- **AI**: "Added note to Emma Thompson." ✅

### 2. Context Resolution Adds ~20ms Latency

The cost of context-aware intelligence:

- Load context from Redis: 10ms
- Calculate confidence scores: 5ms
- Resolve parameters: 5ms

**Total**: ~20ms overhead

This is acceptable for the UX improvement!

### 3. Robust Error Handling is Critical

Context resolution can fail in multiple ways:

- No context available (NoContextException)
- Ambiguous context (AmbiguousContextException)
- Stale context (entity deleted since last operation)

Each error type requires clear, actionable feedback to the user.

### 4. Audit Logs Must Track Context Usage

Key audit fields:

- `context_resolved: true/false`
- `resolved_params: [...]`
- `confidence_score: 85.0`

This data is valuable for:

- Debugging issues
- Improving confidence algorithm
- Understanding user behavior

### 5. Context State is Session-Scoped

Each user has independent context:

- Stored in Redis with user-specific keys
- TTL of 24 hours
- Cleared on explicit logout

This prevents context leakage between users.

---

## Next Steps

### Immediate

- Implement `ContextResolver` with confidence scoring
- Add `NoContextException` and `AmbiguousContextException` error types
- Create Redis context storage layer

### Short-term

- Build comprehensive test suite for context resolution edge cases
- Add context resolution metrics to observability dashboard
- Implement context invalidation on entity deletion

### Long-term

- Experiment with ML-based confidence scoring
- Add support for multi-turn context (references from 5+ messages ago)
- Implement explicit context pinning ("Remember Emma for this session")

---

**Document Complete**: 880 lines  
**Status**: ✅ Under 900 line limit
