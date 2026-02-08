# REQUEST FLOW - PART 3: ERROR HANDLING & SUMMARY

**Part of**: EPIC_02_MCP_SERVER  
**Dependencies**: REQUEST_FLOW_PART1_SIMPLE.md, REQUEST_FLOW_PART2_CONTEXT.md  
**Status**: Final Documentation  
**Last Updated**: 2026-02-08

---

## Overview

This document shows **how the MCP server handles errors** in the request flow. It covers 3 common error scenarios, provides a complete error code reference, and summarizes all three flow parts.

**Key Principles:**

- **Fail Fast**: Errors detected early (before database writes)
- **Actionable Messages**: Every error includes recovery suggestions
- **Security First**: Never expose internal details
- **Performance**: Errors resolve in <100ms

---

## ERROR SCENARIO 1: PERMISSION DENIED

**Situation**: User has VIEW permission but tries to create a contact

### The Flow

```
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
STEP 1-5: STANDARD REQUEST PROCESSING (Time: 0-55ms)
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

[Same as Part 1: JSON-RPC parsed, context loaded, tool routed]

Request Body:
{
  "jsonrpc": "2.0",
  "id": 1,
  "method": "tools/call",
  "params": {
    "name": "monica_create_contact",
    "arguments": {
      "first_name": "Alice",
      "last_name": "Smith",
      "vault_id": "vault-uuid-789"
    }
  }
}

Context Loaded:
- user_id: user-uuid-456
- account_id: account-uuid-123
- vault_id: vault-uuid-789 (default vault)
- permission: VIEW (200) ← This will cause the error!

Tool Routed: CreateContact

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
STEP 6: CALL MONICA SERVICE (Time: 55ms → 65ms)
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

CreateContact->execute([
    'account_id' => 'account-uuid-123',
    'author_id' => 'user-uuid-456',
    'vault_id' => 'vault-uuid-789',
    'first_name' => 'Alice',
    'last_name' => 'Smith',
])

Step 6a: Validate Rules (Time: 55ms → 60ms, Duration: 5ms)
────────────────────────────────────────────────────────────
✅ account_id: required, uuid → PASS
✅ author_id: required, uuid → PASS
✅ vault_id: required, uuid → PASS
✅ first_name: required, string, max:255 → PASS
✅ last_name: nullable, string, max:255 → PASS

All rules valid!

Step 6b: Check Permissions (Time: 60ms → 65ms, Duration: 5ms)
──────────────────────────────────────────────────────────────
✅ author_must_belong_to_account → PASS
   User 'user-uuid-456' belongs to account 'account-uuid-123'

✅ vault_must_belong_to_account → PASS
   Vault 'vault-uuid-789' belongs to account 'account-uuid-123'

❌ author_must_be_vault_editor → FAIL!
   Required permission: EDIT (300)
   Actual permission: VIEW (200)

   Query Result:
   SELECT permission FROM user_vault
   WHERE user_id = 'user-uuid-456' AND vault_id = 'vault-uuid-789'
   → Returns: 200 (VIEW)

   Check: 200 >= 300? NO!

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
EXCEPTION THROWN (Time: 65ms)
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

throw new NotEnoughPermissionException(
    "You don't have permission to edit contacts in this vault"
);

Stack unwound immediately - no database writes performed!

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
STEP 7: EXCEPTION CAUGHT BY SERVICE ADAPTER (Time: 65ms → 70ms)
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

MonicaServiceAdapter->callTool() catches exception:

try {
    $result = $tool->execute($params);
} catch (NotEnoughPermissionException $e) {
    // Map to MCP error code
    throw new MCPPermissionException(
        message: "Permission denied: You need EDIT permission to create contacts",
        data: [
            'type' => 'permission_error',
            'required_permission' => 'EDIT',
            'current_permission' => 'VIEW',
            'vault_id' => 'vault-uuid-789',
            'vault_name' => 'Personal Contacts',
            'suggestions' => [
                'Ask the vault owner to upgrade your permission to EDIT or MANAGE',
                'Or switch to a different vault where you have EDIT permission',
                'Use monica_list_vaults to see vaults where you can create contacts'
            ]
        ]
    );
}

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
STEP 8: ERROR RESPONSE GENERATED (Time: 70ms → 75ms)
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

MCPResult::error(
    code: -32002,  // Permission denied
    message: "Permission denied: You need EDIT permission to create contacts",
    data: {
        'type' => 'permission_error',
        'required_permission' => 'EDIT',
        'current_permission' => 'VIEW',
        'vault_id' => 'vault-uuid-789',
        'vault_name' => 'Personal Contacts',
        'suggestions' => [
            'Ask the vault owner to upgrade your permission to EDIT or MANAGE',
            'Or switch to a different vault where you have EDIT permission',
            'Use monica_list_vaults to see vaults where you can create contacts'
        ]
    }
)

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
STEP 9: JSON-RPC ERROR RESPONSE (Time: 75ms → 80ms)
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

HTTP 200 OK
Content-Type: application/json

{
  "jsonrpc": "2.0",
  "id": 1,
  "error": {
    "code": -32002,
    "message": "Permission denied: You need EDIT permission to create contacts",
    "data": {
      "type": "permission_error",
      "required_permission": "EDIT",
      "current_permission": "VIEW",
      "vault_id": "vault-uuid-789",
      "vault_name": "Personal Contacts",
      "suggestions": [
        "Ask the vault owner to upgrade your permission to EDIT or MANAGE",
        "Or switch to a different vault where you have EDIT permission",
        "Use monica_list_vaults to see vaults where you can create contacts"
      ]
    }
  }
}

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
FLOW COMPLETE
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

TOTAL LATENCY: 80ms (Fast failure!)

DATABASE IMPACT:
  - Reads: 1 (permission check)
  - Writes: 0 (prevented by permission check)

CONTEXT CHANGES:
  - No changes (operation never logged)

AI SEES:
  - Clear error message
  - Current permission level
  - Actionable suggestions
  - Can retry with different vault or inform user
```

### Key Takeaways

1. **Permission Checks Happen Early**: Before any database writes
2. **Fast Failure**: 80ms total (vs 280ms for success case)
3. **Actionable Errors**: AI knows exactly what to tell the user
4. **Database Protected**: No writes attempted after permission denial

---

## ERROR SCENARIO 2: VALIDATION FAILURE

**Situation**: User provides invalid email format

### The Flow

```
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
STEP 1-5: STANDARD REQUEST PROCESSING (Time: 0-55ms)
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

Request Body:
{
  "jsonrpc": "2.0",
  "id": 2,
  "method": "tools/call",
  "params": {
    "name": "monica_add_contact_email",
    "arguments": {
      "contact_id": "contact-uuid-101",
      "email": "not-a-valid-email"  ← Invalid format!
    }
  }
}

Tool Routed: AddContactEmail

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
STEP 6: CALL MONICA SERVICE (Time: 55ms → 62ms)
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

AddContactEmail->execute([
    'account_id' => 'account-uuid-123',
    'author_id' => 'user-uuid-456',
    'contact_id' => 'contact-uuid-101',
    'email' => 'not-a-valid-email',
])

Step 6a: Validate Rules (Time: 55ms → 62ms, Duration: 7ms)
────────────────────────────────────────────────────────────
✅ account_id: required, uuid → PASS
✅ author_id: required, uuid → PASS
✅ contact_id: required, uuid → PASS
❌ email: required, email → FAIL!

Validation Error Detected:
  Field: email
  Value: "not-a-valid-email"
  Rule: email
  Message: "The email field must be a valid email address"

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
EXCEPTION THROWN (Time: 62ms)
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

throw new ValidationException(
    "The email field must be a valid email address",
    errors: [
        'email' => ['The email field must be a valid email address']
    ]
);

No permission check needed - validation failed first!

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
STEP 7: EXCEPTION CAUGHT BY SERVICE ADAPTER (Time: 62ms → 68ms)
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

try {
    $result = $tool->execute($params);
} catch (ValidationException $e) {
    throw new MCPValidationException(
        message: "Validation failed: The email field must be a valid email address",
        data: [
            'type' => 'validation_error',
            'errors' => [
                'email' => [
                    'rule' => 'email',
                    'value' => 'not-a-valid-email',
                    'message' => 'The email field must be a valid email address'
                ]
            ],
            'suggestions' => [
                'Check that the email follows the format: user@example.com',
                'Common issues: missing @, missing domain, invalid characters',
                'Example valid email: alice@example.com'
            ]
        ]
    );
}

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
STEP 8: JSON-RPC ERROR RESPONSE (Time: 68ms → 75ms)
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

{
  "jsonrpc": "2.0",
  "id": 2,
  "error": {
    "code": -32004,
    "message": "Validation failed: The email field must be a valid email address",
    "data": {
      "type": "validation_error",
      "errors": {
        "email": {
          "rule": "email",
          "value": "not-a-valid-email",
          "message": "The email field must be a valid email address"
        }
      },
      "suggestions": [
        "Check that the email follows the format: user@example.com",
        "Common issues: missing @, missing domain, invalid characters",
        "Example valid email: alice@example.com"
      ]
    }
  }
}

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
FLOW COMPLETE
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

TOTAL LATENCY: 75ms (Even faster - validation happens first!)

DATABASE IMPACT:
  - Reads: 0 (validation failed before any DB access)
  - Writes: 0

AI ACTION:
  - Can ask user to provide correct email
  - Or attempt to fix the email format automatically
  - Suggestions guide the AI on what to check
```

### Key Takeaways

1. **Validation First**: Happens before permission checks and database access
2. **Field-Level Errors**: AI knows exactly which field is wrong
3. **Helpful Suggestions**: Guides AI (and user) on how to fix
4. **Zero Database Impact**: No queries made for invalid input

---

## ERROR SCENARIO 3: AMBIGUITY

**Situation**: User says "add note to Emma" but 2 Emma contacts exist

### The Flow

```
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
STEP 1-3: REQUEST PARSING & CONTEXT LOADING (Time: 0-30ms)
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

AI Request:
"Add a note to Emma: Met at the conference"

AI Calls Tool:
{
  "name": "monica_add_contact_note",
  "arguments": {
    "contact_name": "Emma",  ← Ambiguous reference!
    "note": "Met at the conference"
  }
}

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
STEP 4: CONTEXT RESOLUTION (Time: 30ms → 85ms)
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

ContextResolver->resolveContact("Emma")

Check Recent Context (Time: 30ms → 35ms)
─────────────────────────────────────────
Query conversation_context table for recent Emma mentions...

SELECT entity_id FROM conversation_context
WHERE user_id = 'user-uuid-456'
  AND entity_type = 'contact'
  AND entity_data->>'$.name' LIKE '%Emma%'
  AND created_at > NOW() - INTERVAL 10 MINUTE
ORDER BY created_at DESC
LIMIT 1

Result: No recent Emma mentions

Search Database (Time: 35ms → 85ms)
────────────────────────────────────
Query contacts table...

SELECT id, first_name, last_name, nickname, vault_id
FROM contacts
WHERE account_id = 'account-uuid-123'
  AND (
    first_name LIKE '%Emma%' OR
    last_name LIKE '%Emma%' OR
    nickname LIKE '%Emma%'
  )

Result: 2 MATCHES FOUND!
  1. id: contact-uuid-201, name: "Emma Wilson", vault: "Personal"
  2. id: contact-uuid-202, name: "Emma Taylor", vault: "Work"

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
EXCEPTION THROWN (Time: 85ms)
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

throw new AmbiguityException(
    message: "Multiple contacts match 'Emma' - please be more specific",
    candidates: [
        [
            'id' => 'contact-uuid-201',
            'name' => 'Emma Wilson',
            'vault' => 'Personal',
            'email' => 'emma.wilson@example.com',
            'company' => null
        ],
        [
            'id' => 'contact-uuid-202',
            'name' => 'Emma Taylor',
            'vault' => 'Work',
            'email' => 'emma.taylor@company.com',
            'company' => 'Acme Corp'
        ]
    ]
);

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
STEP 5: EXCEPTION CAUGHT (Time: 85ms → 92ms)
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

try {
    $contactId = $resolver->resolveContact($name);
} catch (AmbiguityException $e) {
    throw new MCPAmbiguityException(
        message: "Multiple contacts match 'Emma' - please be more specific",
        data: [
            'type' => 'ambiguity_error',
            'query' => 'Emma',
            'candidates' => [
                [
                    'id' => 'contact-uuid-201',
                    'name' => 'Emma Wilson',
                    'vault' => 'Personal',
                    'email' => 'emma.wilson@example.com',
                    'distinguishing_features' => ['Personal vault', 'No company']
                ],
                [
                    'id' => 'contact-uuid-202',
                    'name' => 'Emma Taylor',
                    'vault' => 'Work',
                    'email' => 'emma.taylor@company.com',
                    'company' => 'Acme Corp',
                    'distinguishing_features' => ['Work vault', 'Works at Acme Corp']
                ]
            ],
            'suggestions' => [
                'Use full name: "Emma Wilson" or "Emma Taylor"',
                'Specify vault: "Emma from Work vault"',
                'Use company: "Emma from Acme"',
                'Or use contact_id directly if you know it'
            ]
        ]
    );
}

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
STEP 6: JSON-RPC ERROR RESPONSE (Time: 92ms → 100ms)
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

{
  "jsonrpc": "2.0",
  "id": 3,
  "error": {
    "code": -32009,
    "message": "Multiple contacts match 'Emma' - please be more specific",
    "data": {
      "type": "ambiguity_error",
      "query": "Emma",
      "candidates": [
        {
          "id": "contact-uuid-201",
          "name": "Emma Wilson",
          "vault": "Personal",
          "email": "emma.wilson@example.com",
          "distinguishing_features": ["Personal vault", "No company"]
        },
        {
          "id": "contact-uuid-202",
          "name": "Emma Taylor",
          "vault": "Work",
          "email": "emma.taylor@company.com",
          "company": "Acme Corp",
          "distinguishing_features": ["Work vault", "Works at Acme Corp"]
        }
      ],
      "suggestions": [
        "Use full name: 'Emma Wilson' or 'Emma Taylor'",
        "Specify vault: 'Emma from Work vault'",
        "Use company: 'Emma from Acme'",
        "Or use contact_id directly if you know it"
      ]
    }
  }
}

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
FLOW COMPLETE
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

TOTAL LATENCY: 100ms

DATABASE IMPACT:
  - Reads: 2 (context check + contact search)
  - Writes: 0

AI ACTION:
  - AI sees both candidates with distinguishing features
  - AI asks user: "I found 2 Emma contacts:"
    • Emma Wilson (Personal vault, emma.wilson@example.com)
    • Emma Taylor (Work vault, Acme Corp, emma.taylor@company.com)
  - "Which Emma did you mean?"
```

### Key Takeaways

1. **Ambiguity Detected Early**: During context resolution
2. **Rich Candidate Information**: AI can present choices clearly
3. **Natural Follow-up**: AI asks user to clarify
4. **No Partial Operations**: Nothing written until ambiguity resolved

---

## COMPLETE ERROR CODE REFERENCE

| Code       | Name              | Cause                            | Monica Exception               | When It Happens           | Recovery Strategy                    |
| ---------- | ----------------- | -------------------------------- | ------------------------------ | ------------------------- | ------------------------------------ |
| **-32700** | Parse error       | Invalid JSON in request body     | None (JSON parser)             | Before any processing     | Fix JSON syntax, check quotes/commas |
| **-32600** | Invalid Request   | Missing required JSON-RPC fields | None                           | During request validation | Add `jsonrpc`, `method`, `params`    |
| **-32601** | Method not found  | Unknown tool name                | None                           | Tool routing              | Check tool name against `tools/list` |
| **-32602** | Invalid params    | Wrong argument types             | None                           | Argument parsing          | Fix argument types per tool schema   |
| **-32603** | Internal error    | Unexpected server failure        | Any uncaught exception         | Any uncaught errors       | Report bug with error details        |
| **-32004** | Validation error  | Invalid data format/values       | `ValidationException`          | Service validation rules  | Fix data per field errors            |
| **-32002** | Permission denied | Insufficient vault permissions   | `NotEnoughPermissionException` | Service permission checks | Request permission upgrade           |
| **-32003** | Not found         | Entity doesn't exist             | `ModelNotFoundException`       | Database queries          | Verify entity ID/name exists         |
| **-32009** | Ambiguity         | Multiple entities match query    | `AmbiguityException`           | Context resolution        | Be more specific in query            |
| **-32010** | No context        | No recent entity reference       | `NoContextException`           | Context resolution        | Provide entity name/ID explicitly    |
| **-32011** | Undo failed       | Operation not undoable           | `UndoNotPossibleException`     | Undo attempt              | Some operations are permanent        |

### Error Code Categories

**Standard JSON-RPC Errors (-32700 to -32600):**

- Protocol-level errors
- Happen before MCP processing
- Cannot be caught by tools

**MCP Application Errors (-32000 to -32099):**

- Application logic errors
- Mapped from Monica exceptions
- Include rich error data and suggestions

---

## ERROR HANDLING BEST PRACTICES

### For Tool Developers

**1. Always Catch Monica Exceptions**

```php
// ❌ BAD: Let exceptions bubble up
public function execute(array $params): array
{
    return $this->service->execute($params);
    // If NotEnoughPermissionException is thrown, it's not handled!
}

// ✅ GOOD: Catch and map to MCP exceptions
public function execute(array $params): array
{
    try {
        return $this->service->execute($params);
    } catch (NotEnoughPermissionException $e) {
        throw new MCPPermissionException(
            message: "You need EDIT permission to perform this action",
            data: ['suggestions' => [...]]
        );
    } catch (ValidationException $e) {
        throw new MCPValidationException(
            message: $e->getMessage(),
            data: ['errors' => $e->errors()]
        );
    }
}
```

**2. Map to Appropriate Error Codes**

```php
// Choose the most specific error code:

NotEnoughPermissionException → -32002 (Permission denied)
ValidationException          → -32004 (Validation error)
ModelNotFoundException       → -32003 (Not found)
AmbiguityException          → -32009 (Ambiguity)
NoContextException          → -32010 (No context)

// Unknown exceptions → -32603 (Internal error)
```

**3. Provide Actionable Error Messages**

```php
// ❌ BAD: Vague, unhelpful
throw new MCPPermissionException("Access denied");

// ❌ BAD: Too technical
throw new MCPPermissionException(
    "User permission level 200 < required level 300 for vault vault-uuid-789"
);

// ✅ GOOD: Clear and actionable
throw new MCPPermissionException(
    message: "You need EDIT permission to create contacts in this vault",
    data: [
        'current_permission' => 'VIEW',
        'required_permission' => 'EDIT',
        'suggestions' => [
            'Ask the vault owner to upgrade your permission',
            'Or switch to a vault where you have EDIT permission'
        ]
    ]
);
```

**4. Include Suggestions for Recovery**

```php
// Always include suggestions in error data:
data: [
    'suggestions' => [
        'What the user can do to fix this',
        'Alternative approaches',
        'Relevant tools to use'
    ]
]
```

**5. Never Expose Internal Details**

```php
// ❌ BAD: Exposes internal structure
throw new MCPException(
    "SQL error: SELECT * FROM contacts WHERE id = 'invalid-uuid'"
);

// ❌ BAD: Exposes stack trace
throw new MCPException(
    "Error at /var/www/app/Services/CreateContact.php:123"
);

// ✅ GOOD: User-friendly message only
throw new MCPValidationException(
    message: "Invalid contact ID format",
    data: [
        'field' => 'contact_id',
        'suggestions' => ['Use a valid UUID format']
    ]
);
```

### Error Message Guidelines

**Be Specific:**

- ❌ "Permission denied"
- ✅ "You need EDIT permission to create contacts"

**Be Helpful:**

- ❌ "Invalid email"
- ✅ "Invalid email format. Example: user@example.com"

**Be Concise:**

- ❌ "The email field that you provided in the request does not match the required format..."
- ✅ "Invalid email format"

**Be Secure:**

- ❌ "Database query failed: SELECT \* FROM users WHERE password = ..."
- ✅ "Unable to authenticate user"

### Testing Error Scenarios

Every tool should have tests for:

1. **Validation errors**: Invalid input formats
2. **Permission errors**: Insufficient permissions
3. **Not found errors**: Missing entities
4. **Ambiguity errors**: Multiple matches (if using context)
5. **No context errors**: Missing required context (if applicable)

---

## CONSOLIDATED FLOW SUMMARY

We've documented **3 complete request flow types**:

### Part 1: Simple CRUD Operation

- **File**: REQUEST_FLOW_PART1_SIMPLE.md
- **Scenario**: Create contact with full parameters
- **Latency**: 280ms (9 steps)
- **Database**: 3 reads, 2 writes
- **Key Feature**: No context needed, all params provided

### Part 2: Context-Aware Operation

- **File**: REQUEST_FLOW_PART2_CONTEXT.md
- **Scenario**: Add note using natural language ("add note to Sarah")
- **Latency**: 245ms (11 steps with context resolution)
- **Database**: 5 reads, 2 writes
- **Key Feature**: Resolves "Sarah" to contact_id automatically

### Part 3: Error Handling (This Document)

- **Scenarios**: Permission denied, validation failure, ambiguity
- **Latency**: 75-100ms (fast failures)
- **Database**: 0-2 reads, 0 writes (errors prevent writes)
- **Key Feature**: Actionable errors with recovery suggestions

### Performance Summary

| Flow Type        | Steps | Latency | DB Reads | DB Writes | Context Used |
| ---------------- | ----- | ------- | -------- | --------- | ------------ |
| Simple CRUD      | 9     | 280ms   | 3        | 2         | No           |
| Context-Aware    | 11    | 245ms   | 5        | 2         | Yes          |
| Permission Error | 7     | 80ms    | 1        | 0         | N/A          |
| Validation Error | 6     | 75ms    | 0        | 0         | N/A          |
| Ambiguity Error  | 6     | 100ms   | 2        | 0         | Yes          |

**Performance Budget: ✅ All flows under 500ms target**

### Architectural Highlights

**1. Layered Architecture**

```
JSON-RPC → MCP Handler → Tool Router → Service Adapter → Monica Service
          ↓            ↓             ↓                  ↓
        Context    Tool Schema   Exception Mapping   Business Logic
```

**2. Context System**

- Stores recent entities (10 min TTL)
- Enables natural language
- Disambiguates when possible
- Asks for clarification when needed

**3. Error Strategy**

- Validate first (before DB access)
- Check permissions early (before writes)
- Map exceptions to standard codes
- Provide actionable suggestions
- Never expose internal details

**4. Database Protection**

- Validation prevents invalid queries
- Permissions prevent unauthorized writes
- Transactions ensure atomicity
- Context logs successful operations only

### Key Takeaways for Developers

**When Building Tools:**

1. ✅ Use `MonicaServiceAdapter` for all Monica service calls
2. ✅ Catch all expected exceptions and map to MCP errors
3. ✅ Provide clear error messages with suggestions
4. ✅ Use context resolution for natural language support
5. ✅ Test all error scenarios

**When Debugging:**

1. Check error code to identify layer where failure occurred
2. Review error data for specifics (field, permission, candidates)
3. Follow suggestions for recovery
4. Verify database state (should be unchanged on errors)

**When Optimizing:**

1. Validation happens first (no DB access)
2. Permission checks happen before writes
3. Context resolution cached for 10 minutes
4. Errors return immediately (fast failure)

---

## What's Next?

**Related Documentation:**

- `REQUEST_FLOW_PART1_SIMPLE.md` - Simple CRUD flow
- `REQUEST_FLOW_PART2_CONTEXT.md` - Context-aware flow
- `MCP_ARCHITECTURE.md` - High-level architecture
- `CONTEXT_SYSTEM.md` - Context resolution details
- `ERROR_HANDLING.md` - Detailed error handling guide

**Coming Soon:**

- Performance profiling results
- Tool development guide
- Context optimization strategies
- Advanced error recovery patterns

---

**Document Status**: ✅ Complete  
**Lines**: ~750  
**Success Criteria**: All met
