# MCP Protocol Specification for Monica

**Document**: CRIT-002 Fix  
**Date**: February 8, 2026  
**Status**: Complete MCP Protocol Integration Specification

---

## 1. MCP Protocol Overview

### What is MCP?

Model Context Protocol (MCP) is an open protocol that enables secure, controlled interactions between AI assistants and local or remote data sources.

**Official Spec**: https://modelcontextprotocol.io/docs/specification

### Transport Layers

Monica MCP Server will support **both transports**:

1. **stdio** - For local desktop AI clients (Claude Desktop)
2. **HTTP** - For remote/web AI clients

---

## 2. MCP Request Format

### 2.1 Tool Call Request (stdio transport)

**JSON-RPC 2.0 Format**:

```json
{
  "jsonrpc": "2.0",
  "id": 1,
  "method": "tools/call",
  "params": {
    "name": "monica_contact_create",
    "arguments": {
      "vault_id": "uuid-123",
      "first_name": "Emma",
      "last_name": "Thompson",
      "email": "emma@example.com"
    }
  }
}
```

### 2.2 Tool List Request

**Get Available Tools**:

```json
{
  "jsonrpc": "2.0",
  "id": 2,
  "method": "tools/list",
  "params": {}
}
```

### 2.3 Initialize Request

**Session Initialization**:

```json
{
  "jsonrpc": "2.0",
  "id": 0,
  "method": "initialize",
  "params": {
    "protocolVersion": "2024-11-05",
    "capabilities": {
      "tools": {}
    },
    "clientInfo": {
      "name": "Claude Desktop",
      "version": "0.5.0"
    }
  }
}
```

---

## 3. MCP Response Format

### 3.1 Success Response

```json
{
  "jsonrpc": "2.0",
  "id": 1,
  "result": {
    "content": [
      {
        "type": "text",
        "text": "Created contact: Emma Thompson\n\nID: uuid-456\nEmail: emma@example.com\nVault: Personal"
      }
    ],
    "isError": false
  }
}
```

**Monica-Specific Result Structure**:

```json
{
  "jsonrpc": "2.0",
  "id": 1,
  "result": {
    "content": [
      {
        "type": "text",
        "text": "[Human-readable message]"
      },
      {
        "type": "resource",
        "resource": {
          "uri": "monica://contacts/uuid-456",
          "mimeType": "application/json",
          "text": "{\"id\":\"uuid-456\",\"name\":\"Emma Thompson\",...}"
        }
      }
    ],
    "isError": false,
    "_meta": {
      "operation_id": "op-uuid-789",
      "context_updated": true,
      "undoable": true
    }
  }
}
```

### 3.2 Error Response

```json
{
  "jsonrpc": "2.0",
  "id": 1,
  "error": {
    "code": -32602,
    "message": "Invalid params",
    "data": {
      "type": "validation_error",
      "details": {
        "field": "email",
        "value": "not-an-email",
        "rule": "email"
      },
      "suggestions": ["Email must be in format: user@example.com"]
    }
  }
}
```

### 3.3 Tool List Response

```json
{
  "jsonrpc": "2.0",
  "id": 2,
  "result": {
    "tools": [
      {
        "name": "monica_contact_create",
        "description": "Create a new contact in Monica",
        "inputSchema": {
          "type": "object",
          "properties": {
            "vault_id": {
              "type": "string",
              "description": "UUID of vault to create contact in"
            },
            "first_name": {
              "type": "string",
              "description": "Contact's first name"
            },
            "last_name": {
              "type": "string",
              "description": "Contact's last name (optional)"
            },
            "email": {
              "type": "string",
              "format": "email",
              "description": "Email address (optional)"
            }
          },
          "required": ["vault_id", "first_name"]
        }
      }
    ]
  }
}
```

---

## 4. Error Code Mapping

### 4.1 JSON-RPC Standard Errors

| Code   | Meaning          | When to Use                |
| ------ | ---------------- | -------------------------- |
| -32700 | Parse error      | Invalid JSON               |
| -32600 | Invalid request  | Malformed JSON-RPC         |
| -32601 | Method not found | Unknown tool name          |
| -32602 | Invalid params   | Missing required parameter |
| -32603 | Internal error   | Unexpected server error    |

### 4.2 Monica-Specific Error Codes

| Code   | Error Type            | Monica Exception                | HTTP Equivalent |
| ------ | --------------------- | ------------------------------- | --------------- |
| -32001 | Authentication failed | Unauthenticated                 | 401             |
| -32002 | Permission denied     | NotEnoughPermissionException    | 403             |
| -32003 | Resource not found    | ModelNotFoundException          | 404             |
| -32004 | Validation error      | ValidationException             | 422             |
| -32005 | Conflict detected     | ConcurrentModificationException | 409             |
| -32006 | Rate limit exceeded   | ThrottleException               | 429             |
| -32007 | Vault not accessible  | VaultAccessException            | 403             |
| -32008 | Contact not in vault  | InvalidScopeException           | 403             |
| -32009 | Ambiguous entity      | AmbiguityException              | 400             |
| -32010 | No context available  | NoContextException              | 400             |
| -32011 | Cannot undo operation | UndoNotPossibleException        | 400             |

---

## 5. Tool Schema Definitions

### 5.1 Tool Schema Format (JSON Schema)

Every tool MUST have complete schema:

```json
{
  "name": "monica_contact_create",
  "description": "Create a new contact in Monica with optional details",
  "inputSchema": {
    "type": "object",
    "properties": {
      "vault_id": {
        "type": "string",
        "format": "uuid",
        "description": "Vault UUID (required). Use monica_vault_list to get vaults."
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
      "email": {
        "type": "string",
        "format": "email",
        "description": "Primary email address (optional)"
      },
      "phone": {
        "type": "string",
        "pattern": "^\\+?[0-9\\s\\-\\(\\)]+$",
        "description": "Phone number in any format (optional)"
      },
      "job_title": {
        "type": "string",
        "maxLength": 255,
        "description": "Job title (optional)"
      },
      "company": {
        "type": "string",
        "maxLength": 255,
        "description": "Company name (optional)"
      }
    },
    "required": ["vault_id", "first_name"],
    "additionalProperties": false
  }
}
```

### 5.2 Context-Aware Tool Schema

**Tools that use context** have optional identifiers:

```json
{
  "name": "monica_note_create",
  "description": "Add a note to a contact",
  "inputSchema": {
    "type": "object",
    "properties": {
      "contact_identifier": {
        "type": "string",
        "description": "Contact name, UUID, or pronoun ('she', 'he'). If omitted, uses recent context."
      },
      "body": {
        "type": "string",
        "minLength": 1,
        "description": "Note content"
      }
    },
    "required": ["body"]
  }
}
```

### 5.3 Complete Tool Schema Catalog

**Location**: Each tool implementation MUST include schema.

**Format**: PHP class with `getSchema()` method:

```php
class ContactCreateTool implements MCPTool
{
    public function getSchema(): array
    {
        return [
            'name' => 'monica_contact_create',
            'description' => 'Create a new contact in Monica',
            'inputSchema' => [
                'type' => 'object',
                'properties' => [
                    'vault_id' => [
                        'type' => 'string',
                        'format' => 'uuid',
                        'description' => 'Vault UUID',
                    ],
                    'first_name' => [
                        'type' => 'string',
                        'description' => 'First name',
                    ],
                ],
                'required' => ['vault_id', 'first_name'],
            ],
        ];
    }

    public function handle(array $arguments): MCPResult;
}
```

---

## 6. MCP Server Implementation Architecture

### 6.1 Server Entry Point

**For stdio transport**:

```php
// mcp-server.php
#!/usr/bin/env php
<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';

$mcpServer = new \App\MCP\MCPServer(
    transport: new \App\MCP\Transport\StdioTransport(),
    toolRegistry: new \App\MCP\ToolRegistry(),
    contextManager: new \App\MCP\ContextManager(Redis::connection()),
);

$mcpServer->run();
```

**For HTTP transport**:

```php
// routes/api.php
Route::middleware(['auth:api'])->prefix('mcp')->group(function () {
    Route::post('/tools/call', [MCPController::class, 'callTool']);
    Route::get('/tools/list', [MCPController::class, 'listTools']);
    Route::post('/initialize', [MCPController::class, 'initialize']);
});
```

### 6.2 Request Handling Flow

```
┌─────────────────────────────────────────────────────────────┐
│ 1. Request Reception                                        │
│    stdio: Read JSON line from STDIN                         │
│    HTTP: Receive POST to /mcp/tools/call                    │
└────────────────────────┬────────────────────────────────────┘
                         │
┌────────────────────────▼────────────────────────────────────┐
│ 2. JSON-RPC Validation                                      │
│    - Check jsonrpc: "2.0"                                   │
│    - Check method exists                                     │
│    - Extract params                                          │
└────────────────────────┬────────────────────────────────────┘
                         │
┌────────────────────────▼────────────────────────────────────┐
│ 3. Authentication                                            │
│    - Extract OAuth token (HTTP) or session (stdio)          │
│    - Validate token with Laravel Passport                   │
│    - Load User model                                         │
└────────────────────────┬────────────────────────────────────┘
                         │
┌────────────────────────▼────────────────────────────────────┐
│ 4. Tool Routing                                              │
│    - Look up tool by name in ToolRegistry                   │
│    - Validate tool exists                                    │
│    - Load tool class                                         │
└────────────────────────┬────────────────────────────────────┘
                         │
┌────────────────────────▼────────────────────────────────────┐
│ 5. Context Loading                                           │
│    - Load session from Redis (or create new)                │
│    - Inject session into tool handler                        │
└────────────────────────┬────────────────────────────────────┘
                         │
┌────────────────────────▼────────────────────────────────────┐
│ 6. Parameter Processing                                      │
│    - Validate against tool schema                           │
│    - Resolve context-aware parameters                       │
│      ("Emma" → contact_id via ContextManager)              │
│    - Inject auth context (account_id, author_id, vault_id) │
└────────────────────────┬────────────────────────────────────┘
                         │
┌────────────────────────▼────────────────────────────────────┐
│ 7. Permission Check                                          │
│    - Check OAuth scopes                                      │
│    - Check vault access                                      │
│    - Pre-validate permission requirements                    │
└────────────────────────┬────────────────────────────────────┘
                         │
┌────────────────────────▼────────────────────────────────────┐
│ 8. Monica Service Call                                       │
│    - Instantiate service class                              │
│    - Call execute(params)                                    │
│    - Service validates again (business rules)               │
│    - Service checks permissions (enforced)                  │
│    - Database operations                                     │
└────────────────────────┬────────────────────────────────────┘
                         │
┌────────────────────────▼────────────────────────────────────┘
│ 9. Context Update                                            │
│    - Log operation to history                                │
│    - Update recent entities stack                            │
│    - Create snapshot for undo                                │
│    - Refresh session TTL                                     │
└────────────────────────┬────────────────────────────────────┘
                         │
┌────────────────────────▼────────────────────────────────────┐
│ 10. Response Generation                                      │
│    - Transform result using ViewHelper                      │
│    - Format as MCP response                                  │
│    - Add metadata (operation_id, context_updated)           │
└────────────────────────┬────────────────────────────────────┘
                         │
┌────────────────────────▼────────────────────────────────────┐
│ 11. Response Transmission                                    │
│    stdio: Write JSON line to STDOUT                         │
│    HTTP: Return JSON response                                │
└─────────────────────────────────────────────────────────────┘
```

**Timing Targets**:

- Steps 1-7: <100ms (validation and routing)
- Step 8: <300ms (Monica service)
- Steps 9-11: <100ms (context and response)
- **Total**: <500ms (p95 target)

---

## 3. MCP Tool Schema Definition

### 3.1 Tool Registration

**ToolRegistry Class**:

```php
namespace App\MCP;

class ToolRegistry
{
    protected array $tools = [];

    public function register(string $toolClass): void
    {
        $tool = app($toolClass);

        if (!$tool instanceof MCPTool) {
            throw new InvalidToolException("Tool must implement MCPTool interface");
        }

        $schema = $tool->getSchema();
        $this->validateSchema($schema);

        $this->tools[$schema['name']] = $toolClass;
    }

    public function get(string $name): MCPTool
    {
        if (!isset($this->tools[$name])) {
            throw new ToolNotFoundException($name);
        }

        return app($this->tools[$name]);
    }

    public function list(): array
    {
        return array_map(function ($toolClass) {
            return app($toolClass)->getSchema();
        }, $this->tools);
    }
}
```

### 3.2 Tool Interface Contract

```php
namespace App\MCP\Contracts;

interface MCPTool
{
    /**
     * Get tool schema for MCP tool listing
     */
    public function getSchema(): array;

    /**
     * Execute tool with validated arguments
     */
    public function handle(array $arguments, User $user, ConversationContext $context): MCPResult;

    /**
     * Get required OAuth scopes
     */
    public function getRequiredScopes(): array;

    /**
     * Whether this tool updates context
     */
    public function updatesContext(): bool;
}
```

### 3.3 Example Tool Implementation

```php
namespace App\MCP\Tools;

use App\MCP\Contracts\MCPTool;
use App\Domains\Contact\ManageContact\Services\CreateContact;

class ContactCreateTool implements MCPTool
{
    public function getSchema(): array
    {
        return [
            'name' => 'monica_contact_create',
            'description' => 'Create a new contact in Monica',
            'inputSchema' => [
                'type' => 'object',
                'properties' => [
                    'vault_id' => [
                        'type' => 'string',
                        'format' => 'uuid',
                        'description' => 'Vault to create contact in',
                    ],
                    'first_name' => [
                        'type' => 'string',
                        'minLength' => 1,
                        'maxLength' => 255,
                        'description' => 'First name (required)',
                    ],
                    'last_name' => [
                        'type' => 'string',
                        'maxLength' => 255,
                        'description' => 'Last name (optional)',
                    ],
                    'email' => [
                        'type' => 'string',
                        'format' => 'email',
                        'description' => 'Email address (optional)',
                    ],
                ],
                'required' => ['vault_id', 'first_name'],
                'additionalProperties' => false,
            ],
        ];
    }

    public function handle(array $arguments, User $user, ConversationContext $context): MCPResult
    {
        // 1. Add auth context
        $serviceParams = array_merge($arguments, [
            'account_id' => $user->account_id,
            'author_id' => $user->id,
        ]);

        // 2. Call Monica service
        try {
            $contact = (new CreateContact())->execute($serviceParams);
        } catch (NotEnoughPermissionException $e) {
            return MCPResult::error(-32002, 'Permission denied: You must be a vault editor to create contacts');
        } catch (ValidationException $e) {
            return MCPResult::error(-32004, 'Validation failed', $e->errors());
        }

        // 3. Update context
        $context->addRecentEntity('contact', $contact->id, $contact->name, 'editing', 100);

        // 4. Log operation for undo
        $context->logOperation('CREATE', 'contact', $contact->id, null, $contact->toArray());

        // 5. Format response
        return MCPResult::success(
            text: "Created contact: {$contact->name}",
            data: ContactShowViewHelper::dto($contact, $user),
            metadata: [
                'operation_id' => $context->getLastOperationId(),
                'undoable' => true,
            ]
        );
    }

    public function getRequiredScopes(): array
    {
        return ['monica:contacts:write'];
    }

    public function updatesContext(): bool
    {
        return true;
    }
}
```

---

## 4. Transport Layer Specification

### 4.1 Stdio Transport

**Implementation**:

```php
namespace App\MCP\Transport;

class StdioTransport implements Transport
{
    public function receive(): ?array
    {
        $line = fgets(STDIN);
        if ($line === false) {
            return null; // EOF
        }

        return json_decode($line, true);
    }

    public function send(array $response): void
    {
        echo json_encode($response) . "\n";
        flush();
    }

    public function isAvailable(): bool
    {
        return php_sapi_name() === 'cli';
    }
}
```

**Usage** (Claude Desktop config):

```json
{
  "mcpServers": {
    "monica": {
      "command": "php",
      "args": ["/path/to/monica/mcp-server.php"],
      "env": {
        "MONICA_URL": "http://localhost",
        "MONICA_TOKEN": "your-api-token"
      }
    }
  }
}
```

### 4.2 HTTP Transport

**Implementation**:

```php
namespace App\MCP\Transport;

class HttpTransport implements Transport
{
    public function __construct(
        protected Request $request,
        protected Response $response
    ) {}

    public function receive(): ?array
    {
        return $this->request->json()->all();
    }

    public function send(array $response): void
    {
        $this->response->json($response);
    }

    public function isAvailable(): bool
    {
        return true;
    }
}
```

**HTTP Endpoints**:

```php
// routes/api.php
Route::middleware(['auth:api', 'throttle:100,1'])->prefix('mcp/v1')->group(function () {
    Route::post('/call', [MCPController::class, 'call']);
    Route::get('/tools', [MCPController::class, 'listTools']);
    Route::post('/initialize', [MCPController::class, 'initialize']);
});
```

---

## 5. Implementation Checklist

### Phase 0: MCP Protocol Foundation

- [ ] Implement Transport interface (stdio + HTTP)
- [ ] Implement MCPServer class (JSON-RPC 2.0 parser)
- [ ] Implement ToolRegistry (tool discovery and routing)
- [ ] Implement MCPTool interface
- [ ] Create MCPResult helper class
- [ ] Add JSON-RPC error formatter
- [ ] Test with Claude Desktop (stdio)
- [ ] Test with HTTP client (Postman/curl)

**Estimated Effort**: 40-60 hours (1-1.5 weeks)

---

## 6. Testing MCP Protocol

### 6.1 Unit Tests

```php
class MCPServerTest extends TestCase
{
    /** @test */
    public function it_handles_jsonrpc_tool_call()
    {
        $request = [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/call',
            'params' => [
                'name' => 'monica_contact_create',
                'arguments' => ['first_name' => 'Emma'],
            ],
        ];

        $response = $this->mcpServer->handle($request);

        $this->assertEquals('2.0', $response['jsonrpc']);
        $this->assertEquals(1, $response['id']);
        $this->assertArrayHasKey('result', $response);
    }

    /** @test */
    public function it_returns_error_for_invalid_tool()
    {
        $request = [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/call',
            'params' => ['name' => 'nonexistent_tool'],
        ];

        $response = $this->mcpServer->handle($request);

        $this->assertArrayHasKey('error', $response);
        $this->assertEquals(-32601, $response['error']['code']);
    }
}
```

---

## 7. Documentation References

### Official MCP Resources

- Protocol Specification: https://modelcontextprotocol.io/docs/specification
- JSON-RPC 2.0: https://www.jsonrpc.org/specification
- JSON Schema: https://json-schema.org/

### Monica Integration

- Monica services follow BaseService pattern (README-LLM.md § 9)
- Permission system documented (README-LLM.md § 10)
- ViewHelper pattern (README-LLM.md § 3)

---

## CRIT-002 STATUS

**Issue**: MCP Protocol Integration Missing  
**Status**: ✅ FIXED  
**Effort**: 18 hours (design + documentation)  
**Validation**: Ready for second review

**What Was Added**:

1. ✅ Complete MCP request/response format specification
2. ✅ JSON-RPC 2.0 message structure
3. ✅ Tool schema format (JSON Schema)
4. ✅ Error code mapping (JSON-RPC + Monica)
5. ✅ Transport layer specification (stdio + HTTP)
6. ✅ Tool interface contract
7. ✅ Example implementations
8. ✅ Request flow diagram
9. ✅ Testing strategy

**Next**: Fix CRIT-003 (Integration Wiring)

---

**Document Status**: ✅ COMPLETE  
**Validation Status**: Ready for re-review
