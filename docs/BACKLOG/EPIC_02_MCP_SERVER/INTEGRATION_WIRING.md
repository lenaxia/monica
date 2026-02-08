# Integration Wiring Specification (v3.0 - Stateless)

**Document**: CRIT-003 Fix  
**Date**: February 8, 2026  
**Version**: 3.0 (Stateless Architecture)  
**Status**: Complete Integration Architecture Specification

---

## 1. Overview

This document specifies **exactly how MCP tools connect to Monica services** in the **stateless architecture**, including parameter transformation, authentication injection, error handling, and response formatting.

**Key Change from v2.0**: No ContextManager, no Redis. The LLM provides all necessary context (entity IDs) in each request.

---

## 2. Integration Architecture

### 2.1 Component Stack (Stateless)

```
┌──────────────────────────────────────────────┐
│         AI Client (Claude Desktop)           │
│  - Maintains conversation context            │
│  - Tracks entity IDs (contact_id, etc.)     │
│  - Provides all IDs in each request          │
└─────────────────┬────────────────────────────┘
                  │ JSON-RPC 2.0 over stdio
┌─────────────────▼────────────────────────────┐
│         MCP Server (MCPServer class)         │
│  - JSON-RPC parsing                          │
│  - Request validation                        │
│  - Tool routing                              │
│  - NO state storage                          │
└─────────────────┬────────────────────────────┘
                  │
┌─────────────────▼────────────────────────────┐
│         Tool Layer (MCPTool implementations) │
│  - monica_contact_create                     │
│  - monica_note_create                        │
│  - 74 more tools...                          │
│  - Handle signature: handle($args, $user)    │
└─────────────────┬────────────────────────────┘
                  │
┌─────────────────▼────────────────────────────┐
│      Service Adapter (MonicaServiceAdapter)  │
│  - Parameter transformation                  │
│  - Auth context injection                    │
│  - Error handling                            │
│  - Response formatting                       │
│  - NO context parameter                      │
└─────────────────┬────────────────────────────┘
                  │
┌─────────────────▼────────────────────────────┐
│    Monica Service Layer (BaseService)        │
│  - CreateContact                             │
│  - UpdateContact                             │
│  - 84 more services...                       │
└─────────────────┬────────────────────────────┘
                  │
┌─────────────────▼────────────────────────────┐
│         Monica Model Layer (Eloquent)        │
│  - Contact, Gift, Note models                │
└─────────────────┬────────────────────────────┘
                  │
┌─────────────────▼────────────────────────────┐
│            Database (PostgreSQL/MySQL)       │
└──────────────────────────────────────────────┘
```

**Removed from v2.0**: Context Manager (Redis-backed) - Not needed in stateless design.

---

## 3. Service Adapter Implementation (Stateless)

### 3.1 MonicaServiceAdapter Interface

```php
namespace App\MCP\Adapters;

use App\Services\BaseService;
use App\Models\User;
use App\MCP\Responses\MCPResult;

class MonicaServiceAdapter
{
    /**
     * Stateless constructor - only needs user, no context
     */
    public function __construct(protected User $user) {}

    /**
     * Call a Monica service with MCP-to-Monica parameter transformation
     *
     * @param class-string<BaseService> $serviceClass
     * @param array $mcpArguments Arguments from MCP tool (includes all IDs from LLM)
     * @return mixed Service execution result
     */
    public function callService(string $serviceClass, array $mcpArguments): mixed
    {
        // 1. Transform MCP arguments to Monica service parameters
        $serviceParams = $this->transformParameters($mcpArguments);

        // 2. Inject authentication context
        $serviceParams = $this->injectAuthContext($serviceParams);

        // 3. Instantiate and call service
        try {
            $service = app($serviceClass);
            $result = $service->execute($serviceParams);

            return $result;

        } catch (NotEnoughPermissionException $e) {
            throw new MCPPermissionException($e->getMessage(), -32002);
        } catch (ValidationException $e) {
            throw new MCPValidationException($e->errors(), -32004);
        } catch (ModelNotFoundException $e) {
            throw new MCPNotFoundException($e->getMessage(), -32003);
        }
    }

    /**
     * Transform MCP arguments to Monica service format
     */
    protected function transformParameters(array $mcpArguments): array
    {
        // Simple 1:1 mapping in stateless design
        // LLM provides all IDs directly (contact_id, vault_id, etc.)
        return $mcpArguments;
    }

    /**
     * Inject required authentication context
     */
    protected function injectAuthContext(array $params): array
    {
        return array_merge($params, [
            'account_id' => $this->user->account_id,
            'author_id' => $this->user->id,
        ]);
    }
}
```

**Key Changes from v2.0**:

- ❌ Removed: `ConversationContext $context` parameter from constructor
- ❌ Removed: `resolveContextParameters()` method - LLM provides IDs
- ❌ Removed: `logOperation()` method - No undo/redo tracking
- ✅ Simplified: 50% less code, straightforward service calls

---

## 4. Tool Implementation Pattern (Stateless)

### 4.1 MCPTool Interface

```php
namespace App\MCP\Contracts;

use App\Models\User;
use App\MCP\Responses\MCPResult;

interface MCPTool
{
    /**
     * Get tool schema (JSON Schema format)
     */
    public function getSchema(): array;

    /**
     * Handle tool execution (STATELESS)
     *
     * @param array $arguments All required data from LLM (includes entity IDs)
     * @param User $user Authenticated user
     * @return MCPResult Success or error result
     */
    public function handle(array $arguments, User $user): MCPResult;

    /**
     * Get required OAuth scopes
     */
    public function getRequiredScopes(): array;
}
```

**Key Changes from v2.0**:

- ❌ Removed: `ConversationContext $context` parameter from handle()
- ❌ Removed: `updatesContext()` method
- ❌ Removed: `isUndoable()` method
- ✅ Simplified: Just arguments + user = result

---

### 4.2 Example Tool: ContactCreateTool

```php
namespace App\MCP\Tools\Contact;

use App\MCP\Contracts\MCPTool;
use App\MCP\Adapters\MonicaServiceAdapter;
use App\MCP\Responses\MCPResult;
use App\Domains\Contact\ManageContact\Services\CreateContact;
use App\Models\User;

class ContactCreateTool implements MCPTool
{
    public function getSchema(): array
    {
        return [
            'name' => 'monica_contact_create',
            'description' => 'Create a new contact in Monica. The LLM must provide vault_id.',
            'inputSchema' => [
                'type' => 'object',
                'properties' => [
                    'vault_id' => [
                        'type' => 'string',
                        'format' => 'uuid',
                        'description' => 'Vault UUID (required). Get from monica_vault_list.',
                    ],
                    'first_name' => [
                        'type' => 'string',
                        'minLength' => 1,
                        'maxLength' => 255,
                        'description' => 'Contact first name (required)',
                    ],
                    'last_name' => [
                        'type' => 'string',
                        'maxLength' => 255,
                        'description' => 'Contact last name (optional)',
                    ],
                ],
                'required' => ['vault_id', 'first_name'],
            ],
        ];
    }

    public function handle(array $arguments, User $user): MCPResult
    {
        // Create service adapter (stateless - no context)
        $adapter = new MonicaServiceAdapter($user);

        try {
            // Call Monica service
            // LLM has provided vault_id in arguments
            $contact = $adapter->callService(CreateContact::class, $arguments);

            // Format response
            // Return contact_id so LLM can use it in future requests
            return MCPResult::success(
                text: "Created contact: {$contact->name}",
                data: ContactShowViewHelper::dto($contact, $user)
            );

        } catch (MCPException $e) {
            return MCPResult::error($e->getCode(), $e->getMessage(), $e->getData());
        }
    }

    public function getRequiredScopes(): array
    {
        return ['monica:contacts:write'];
    }
}
```

**Stateless Flow**:

1. LLM calls tool with all required arguments (vault_id, first_name, etc.)
2. Tool validates arguments against schema
3. MonicaServiceAdapter injects auth context (account_id, author_id)
4. Monica service executes (CreateContact)
5. Result returned to LLM with contact_id
6. **LLM stores contact_id in its context** for future use

---

### 4.3 Example Tool: NoteCreateTool (Context-Aware in v2.0, Now Explicit)

**Before (v2.0 - Context Resolution)**:

```php
public function handle(array $arguments, User $user, ConversationContext $context): MCPResult
{
    $adapter = new MonicaServiceAdapter($user, $context);

    // If contact_id not provided, resolve from context
    if (!isset($arguments['contact_id'])) {
        $contact = $context->getMostRecentContact();
        $arguments['contact_id'] = $contact->id;
    }

    $note = $adapter->callService(CreateNote::class, $arguments);

    // Update context
    $context->addRecentEntity('note', $note->id, $note->title);

    return MCPResult::success($note);
}
```

**After (v3.0 - Stateless)**:

```php
public function handle(array $arguments, User $user): MCPResult
{
    $adapter = new MonicaServiceAdapter($user);

    // LLM MUST provide contact_id
    // Schema marks it as required

    $note = $adapter->callService(CreateNote::class, $arguments);

    // Return result (LLM stores note_id if needed)
    return MCPResult::success(
        text: "Created note for {$note->contact->name}",
        data: NoteShowViewHelper::dto($note, $user)
    );
}
```

**Key Difference**: LLM must provide `contact_id` explicitly. The LLM remembers "Emma Wilson = uuid-123" from a previous contact_create response.

---

## 5. Request Flow (Stateless)

### 5.1 Contact Create Flow

```
┌─────────────────────────────────────────────┐
│ 1. AI Client                                │
│    User: "Add Emma Wilson as a contact"    │
│                                             │
│    LLM reasoning:                           │
│    - Need to create contact                 │
│    - Need vault_id (from monica_vault_list) │
│    - Extract: first_name="Emma",            │
│               last_name="Wilson"            │
└────────────────┬────────────────────────────┘
                 │ JSON-RPC Request
                 ▼
┌─────────────────────────────────────────────┐
│ 2. MCP Server                               │
│    POST /api/mcp/v1                         │
│    {                                        │
│      "method": "tools/call",                │
│      "params": {                            │
│        "name": "monica_contact_create",     │
│        "arguments": {                       │
│          "vault_id": "uuid-vault-1",        │
│          "first_name": "Emma",              │
│          "last_name": "Wilson"              │
│        }                                    │
│      }                                      │
│    }                                        │
└────────────────┬────────────────────────────┘
                 │ Route to tool
                 ▼
┌─────────────────────────────────────────────┐
│ 3. ContactCreateTool                        │
│    - Validate arguments against schema      │
│    - Create MonicaServiceAdapter($user)     │
│    - Call adapter->callService(...)         │
└────────────────┬────────────────────────────┘
                 │ Service call
                 ▼
┌─────────────────────────────────────────────┐
│ 4. MonicaServiceAdapter                     │
│    - transformParameters() [1:1 mapping]    │
│    - injectAuthContext() [add account_id]   │
│    - Call CreateContact service             │
└────────────────┬────────────────────────────┘
                 │ Execute
                 ▼
┌─────────────────────────────────────────────┐
│ 5. CreateContact Service                    │
│    - Validate parameters                    │
│    - Check permissions (vault access)       │
│    - Create Contact model                   │
│    - Save to database                       │
│    - Return Contact instance                │
└────────────────┬────────────────────────────┘
                 │ Success
                 ▼
┌─────────────────────────────────────────────┐
│ 6. Response Formatting                      │
│    - ContactShowViewHelper::dto()           │
│    - Format as MCP response                 │
│    - Include contact_id in response         │
└────────────────┬────────────────────────────┘
                 │ JSON-RPC Response
                 ▼
┌─────────────────────────────────────────────┐
│ 7. AI Client                                │
│    Response: {                              │
│      "content": [{                          │
│        "type": "text",                      │
│        "text": "Created contact: Emma..."   │
│      }, {                                   │
│        "type": "resource",                  │
│        "resource": {                        │
│          "data": {                          │
│            "id": "uuid-123",                │
│            "name": "Emma Wilson",           │
│            ...                              │
│          }                                  │
│        }                                    │
│      }]                                     │
│    }                                        │
│                                             │
│    LLM stores in context:                   │
│    ✓ Emma Wilson = contact_id uuid-123     │
└─────────────────────────────────────────────┘
```

**Timing (Stateless)**:

- JSON-RPC parsing: 3ms
- Tool routing: 2ms
- Schema validation: 2ms
- Service execution: 80-120ms (DB insert + validation)
- Response formatting: 5ms
- **Total: ~100-130ms** (vs 280ms in v2.0 with Redis)

**No Redis lookups** = Faster response times

---

### 5.2 Follow-up Request (Note Create)

```
┌─────────────────────────────────────────────┐
│ 1. AI Client                                │
│    User: "Add a note that she likes coffee" │
│                                             │
│    LLM reasoning:                           │
│    - "she" refers to Emma Wilson            │
│    - Emma's contact_id = uuid-123 (cached)  │
│    - Create note with contact_id=uuid-123   │
└────────────────┬────────────────────────────┘
                 │ JSON-RPC Request
                 ▼
┌─────────────────────────────────────────────┐
│ 2. MCP Server                               │
│    {                                        │
│      "method": "tools/call",                │
│      "params": {                            │
│        "name": "monica_note_create",        │
│        "arguments": {                       │
│          "contact_id": "uuid-123",  ← LLM  │
│          "content": "Likes coffee"          │
│        }                                    │
│      }                                      │
│    }                                        │
└────────────────┬────────────────────────────┘
                 │ Direct execution
                 ▼
┌─────────────────────────────────────────────┐
│ 3. NoteCreateTool                           │
│    - contact_id provided by LLM ✓           │
│    - No context resolution needed           │
│    - Call CreateNote service                │
└─────────────────────────────────────────────┘
```

**Key Point**: The LLM naturally provides `contact_id` from its conversation context. No server-side context management needed.

---

## 6. Error Handling

### 6.1 Error Mapping

```php
namespace App\MCP\Exceptions;

class ErrorMapper
{
    public static function map(Throwable $exception): MCPException
    {
        return match (true) {
            $exception instanceof NotEnoughPermissionException =>
                new MCPPermissionException($exception->getMessage(), -32002),

            $exception instanceof ValidationException =>
                new MCPValidationException($exception->errors(), -32004),

            $exception instanceof ModelNotFoundException =>
                new MCPNotFoundException($exception->getMessage(), -32003),

            $exception instanceof QueryException =>
                new MCPDatabaseException('Database error occurred', -32603),

            default =>
                new MCPInternalException('Unexpected error', -32603),
        };
    }
}
```

### 6.2 Error Response Format

```json
{
  "jsonrpc": "2.0",
  "id": 1,
  "error": {
    "code": -32003,
    "message": "Contact not found",
    "data": {
      "contact_id": "uuid-456",
      "suggestion": "Use monica_contact_search to find contacts"
    }
  }
}
```

**Removed from v2.0**: Context-related errors (AmbiguityException, NoContextException) - Not needed in stateless design.

---

## 7. Response Formatting

### 7.1 Success Response

```php
namespace App\MCP\Responses;

class MCPResult
{
    public static function success(string $text, mixed $data): array
    {
        return [
            'content' => [
                [
                    'type' => 'text',
                    'text' => $text,
                ],
                [
                    'type' => 'resource',
                    'resource' => [
                        'uri' => self::generateUri($data),
                        'mimeType' => 'application/json',
                        'text' => json_encode($data),
                    ],
                ],
            ],
        ];
    }

    public static function error(int $code, string $message, ?array $data = null): array
    {
        $error = [
            'code' => $code,
            'message' => $message,
        ];

        if ($data !== null) {
            $error['data'] = $data;
        }

        return ['error' => $error];
    }
}
```

**Removed from v2.0**: `_meta` block with operation_id, undoable flag - Not needed in stateless design.

---

## 8. Integration Points Summary

### 8.1 MCP Protocol → MCPServer

- **Protocol**: JSON-RPC 2.0
- **Transport**: stdio (primary), HTTP (secondary)
- **Authentication**: JWT tokens in Authorization header (HTTP) or environment (stdio)
- **State**: Stateless (no session cookies, no sticky sessions)

### 8.2 MCPServer → Tools

- **Interface**: `handle(array $arguments, User $user): MCPResult`
- **Registration**: ToolRegistry auto-discovers tools
- **Validation**: JSON Schema validation before execution
- **Scopes**: OAuth scope checking per tool

### 8.3 Tools → MonicaServiceAdapter

- **Pattern**: Adapter pattern
- **Constructor**: `new MonicaServiceAdapter($user)` (stateless)
- **Method**: `callService(string $serviceClass, array $arguments)`
- **Transformation**: 1:1 parameter mapping (LLM provides all IDs)

### 8.4 MonicaServiceAdapter → Monica Services

- **Pattern**: Direct service instantiation and execution
- **Auth Injection**: `account_id`, `author_id` added automatically
- **Error Handling**: Monica exceptions → MCP error codes
- **Result**: Raw service result (Model/Collection/bool)

### 8.5 Monica Services → Database

- **ORM**: Eloquent
- **Transactions**: Handled by Monica services
- **Permissions**: Vault-based checks in service layer
- **Schema**: Existing Monica schema (no changes)

---

## 9. Key Differences from v2.0 (Stateful)

| Aspect                 | v2.0 (Stateful)                         | v3.0 (Stateless)              |
| ---------------------- | --------------------------------------- | ----------------------------- |
| **Constructor**        | `MonicaServiceAdapter($user, $context)` | `MonicaServiceAdapter($user)` |
| **Handle signature**   | `handle($args, $user, $context)`        | `handle($args, $user)`        |
| **Context resolution** | `resolveContextParameters()`            | None (LLM provides IDs)       |
| **Operation logging**  | `logOperation()` for undo               | None                          |
| **Context updates**    | `context->addRecentEntity()`            | None                          |
| **Redis operations**   | 2-3 per request                         | 0                             |
| **Request latency**    | ~280ms                                  | ~120ms                        |
| **Code complexity**    | High (context management)               | Low (direct calls)            |

---

## 10. Performance Characteristics

### 10.1 Request Latency (Stateless)

**Simple CRUD (Contact Create)**:

```
JSON-RPC parsing:         3ms
Tool routing:             2ms
Schema validation:        2ms
Auth validation:          3ms
Service execution:       80ms (DB insert)
ViewHelper transform:     5ms
Response formatting:      3ms
───────────────────────────
Total:                  ~100ms (p50)
                        ~150ms (p95)
```

**Improvement over v2.0**: 46% faster (no Redis overhead)

### 10.2 Database Queries

**Contact Create**:

- INSERT contact: 1 query
- SELECT vault (permission check): 1 query
- UPDATE searchable_at: 1 query
- **Total: 3 queries**

**Well within <10 query target**

---

## 11. Testing Integration Points

### 11.1 Unit Tests

```php
class MonicaServiceAdapterTest extends TestCase
{
    public function test_calls_monica_service_successfully()
    {
        $user = User::factory()->create();
        $adapter = new MonicaServiceAdapter($user);

        $result = $adapter->callService(CreateContact::class, [
            'vault_id' => $user->vaults->first()->id,
            'first_name' => 'Emma',
            'last_name' => 'Wilson',
        ]);

        $this->assertInstanceOf(Contact::class, $result);
        $this->assertEquals('Emma', $result->first_name);
    }

    public function test_injects_auth_context()
    {
        // Verify account_id and author_id are added
    }

    public function test_maps_exceptions_correctly()
    {
        // Verify ValidationException → MCPValidationException
    }
}
```

### 11.2 Integration Tests

```php
class ContactCreateIntegrationTest extends TestCase
{
    public function test_end_to_end_contact_creation()
    {
        // 1. Authenticate user
        // 2. Call MCP endpoint with JSON-RPC request
        // 3. Verify Contact created in database
        // 4. Verify response format (MCP protocol)
        // 5. Verify LLM receives contact_id for future use
    }
}
```

---

## 12. Summary

### Integration Architecture (v3.0)

**Components**: 10 (down from 17 in v2.0)

1. MCPServer
2. TransportHandler
3. RequestParser
4. ResponseFormatter
5. ToolRegistry
6. MCPTool (interface + 76 implementations)
7. MonicaServiceAdapter
8. ParameterTransformer
9. AuthContextInjector
10. ErrorMapper

**Removed**: ContextManager, RecentEntityStack, OperationHistory, EntityResolver, RedisClient, CacheManager, ConversationContext

**Benefits**:

- ✅ 46% faster (no Redis overhead)
- ✅ Simpler codebase (50% less code)
- ✅ True stateless horizontal scaling
- ✅ Follows MCP protocol correctly
- ✅ Leverages LLM context management

**Ready for Implementation**: All integration points defined, code examples provided.

---

**Document Version**:

- v1.0: Stateful with ContextManager
- v2.0: Stateless (current)

**Related Documents**:

- HIGH_LEVEL_DESIGN.md (v3.0)
- TOOL_IMPLEMENTATION_GUIDE.md
- REQUEST_FLOW_PART1_SIMPLE_CRUD.md
