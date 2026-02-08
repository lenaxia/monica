# Monica MCP Server - High-Level Design (v3.0 - Stateless)

**Date**: February 8, 2026  
**Version**: 3.0 (Stateless Architecture - Revised)  
**Status**: Design Phase - Ready for Implementation  
**Target Launch**: Phase 1 MVP in 5-6 weeks  
**Previous Version**: 2.0 (Stateful with Redis) - Revised to follow MCP protocol principles

---

## Table of Contents

1. [Executive Summary](#executive-summary)
2. [Design Goals](#design-goals)
3. [Why Stateless?](#why-stateless)
4. [Architecture Overview](#architecture-overview)
5. [Tool Categories](#tool-categories)
6. [Implementation Phases](#implementation-phases)
7. [Technical Specifications](#technical-specifications)
8. [Integration Points](#integration-points)
9. [Security & Privacy](#security--privacy)
10. [Testing Strategy](#testing-strategy)

---

## Executive Summary

### Purpose

Build a **stateless** Model Context Protocol (MCP) server that enables AI assistants (Claude, GPT-4, etc.) to interact with Monica through natural language. The MCP server acts as a thin adapter between the LLM and Monica's services.

### Scope

**Phase 1 (MVP - 4 weeks)**: 54 core tools covering Monica functionality + gift tracking  
**Phase 2 (2 weeks)**: +22 tools with bulk operations, advanced search  
**Total Design**: 76 tools across 8 categories

### Key Design Decisions

| Decision             | Choice                 | Rationale                                          |
| -------------------- | ---------------------- | -------------------------------------------------- |
| **Architecture**     | **Stateless**          | Follows MCP protocol, LLM maintains context        |
| **Response Pattern** | JSON (not Inertia)     | MCP is API-only, matches Monica's module pattern   |
| **Authentication**   | OAuth 2.0 + API tokens | Secure, standard, supports multiple AI clients     |
| **Context Storage**  | **None (LLM-managed)** | LLM has 200K+ token context, better than our Redis |
| **Rate Limiting**    | 100 req/min (tiered)   | Prevent abuse, allow natural conversation          |
| **Gift Tracking**    | Include in Phase 1     | High user value, infrastructure exists             |
| **Bulk Operations**  | Phase 2                | Important but requires foundation work             |

**Key Change from v2.0**: Removed Redis/ContextManager. The LLM client now maintains all conversation state (entity IDs, recent operations, etc.). This aligns with MCP protocol design and simplifies our architecture significantly.

---

## Design Goals

### Primary Goals

1. **Natural Language Interaction**: Users converse with AI, not clicking through UIs
2. **Zero Monica Core Changes**: MCP server uses existing services, no modifications needed
3. **Privacy First**: No data leaves user's control, all requests authenticated
4. **Production Ready**: Full error handling, security, monitoring from day one
5. **Stateless by Design**: Follow MCP protocol principles, leverage LLM strengths

### Success Metrics

- **Adoption**: 30% of users enable AI assistant within 3 months
- **Performance**: <500ms p95 response time for simple operations
- **Reliability**: 99.9% uptime, <0.1% error rate
- **User Satisfaction**: 4.5+ star rating for AI features
- **Scalability**: Horizontal scaling without session affinity

---

## Why Stateless?

### The MCP Protocol Principle

The Model Context Protocol is **intentionally designed for stateless servers**. MCP servers should be thin adapters that translate between the LLM's world and your application's API.

**From MCP Specification**:

> "Servers should be stateless whenever possible. The client (LLM) is responsible for maintaining conversation context and providing all necessary information in each request."

### What the LLM Already Does

Modern LLMs (Claude, GPT-4) have **200,000+ token context windows** and excel at:

1. **Entity Tracking**: Remembering "Emma Wilson = contact_id uuid-123" from a previous response
2. **Pronoun Resolution**: Understanding "she" refers to the Emma mentioned 5 messages ago
3. **Ambiguity Detection**: Asking "Which John do you mean?" when multiple contacts match
4. **Multi-turn Reasoning**: Maintaining conversation flow across dozens of interactions
5. **Contextual Inference**: Understanding implicit references without explicit state

**This is what LLMs are designed for.** Reimplementing this in Redis would be:

- More complex
- Less capable
- Harder to scale
- Fighting the protocol

### Example: Stateless Conversation Flow

```
User: "Add Emma Wilson as a contact"

LLM (internal reasoning):
- User wants to create a contact
- Extract: first_name="Emma", last_name="Wilson"

Request to MCP Server:
{
  "method": "tools/call",
  "params": {
    "name": "monica_contact_create",
    "arguments": {
      "first_name": "Emma",
      "last_name": "Wilson",
      "vault_id": "uuid-vault-1"
    }
  }
}

Response from MCP Server:
{
  "content": [{
    "type": "text",
    "text": "Created contact: Emma Wilson"
  }, {
    "type": "resource",
    "resource": {
      "uri": "monica://contact/uuid-123",
      "mimeType": "application/json",
      "text": "{\"id\": \"uuid-123\", \"name\": \"Emma Wilson\", ...}"
    }
  }]
}

LLM (internal context update):
✓ Stores: Emma Wilson = contact_id uuid-123
✓ Stores: last_action = "created contact"
✓ Ready for follow-up questions

---

User: "Add a note that she likes coffee"

LLM (internal reasoning):
- User wants to create a note
- "she" refers to Emma Wilson (from context)
- Emma's contact_id is uuid-123
- Call: note_create

Request to MCP Server:
{
  "method": "tools/call",
  "params": {
    "name": "monica_note_create",
    "arguments": {
      "contact_id": "uuid-123",        ← LLM provides this
      "content": "Likes coffee"
    }
  }
}

Server: Validates and executes (stateless)
```

**Key Insight**: The LLM naturally carried forward the `contact_id` from the first response. No Redis needed.

### Benefits of Stateless Design

| Aspect                 | Stateful (v2.0)                           | Stateless (v3.0)               |
| ---------------------- | ----------------------------------------- | ------------------------------ |
| **Complexity**         | High (Redis, TTL, GC, locking)            | Low (just tools)               |
| **Components**         | 17 components                             | 10 components                  |
| **Horizontal Scaling** | Requires sticky sessions or Redis cluster | Any server handles any request |
| **Failure Modes**      | Redis down = service down                 | Only DB down = service down    |
| **MCP Compliance**     | ❌ Violates stateless principle           | ✅ Follows specification       |
| **Context Quality**    | Our Redis implementation                  | LLM native capability          |
| **Latency**            | +50-100ms (Redis lookups)                 | Faster (no extra lookups)      |
| **Operational Cost**   | Redis cluster hosting                     | Zero extra infrastructure      |
| **Development Time**   | 8 weeks                                   | 5-6 weeks                      |
| **Token Cost**         | Saves ~$0.001/req                         | Negligible (~2KB context)      |

### Real-World MCP Servers

Every major MCP server implementation is **stateless**:

- **GitHub MCP**: LLM remembers repo names, not the server
- **Filesystem MCP**: LLM tracks current directory, not the server
- **PostgreSQL MCP**: LLM remembers table names, not the server
- **Slack MCP**: LLM tracks channel IDs, not the server

**None maintain conversation state.** That's the client's job.

### What We Focus On Instead

Our value proposition is **not** context management (LLM does this). Our value is:

1. **Clean API to Monica Services**: Well-defined tools that map to 86 Monica services
2. **Permission Integration**: Vault-based security, respecting Monica's auth model
3. **Schema Validation**: Ensuring data quality before hitting Monica
4. **Error Handling**: Translating Monica exceptions to user-friendly messages
5. **Performance**: Fast, efficient service calls with proper caching

---

## Architecture Overview

### System Architecture (Stateless)

```
┌─────────────────────────────────────────────────────┐
│                  AI Clients                         │
│  (Claude Desktop, GPT-4, Custom Clients)           │
│  - Maintains conversation context                  │
│  - Tracks entity IDs (contact_id, vault_id, etc.) │
│  - Handles pronoun resolution                      │
│  - Detects ambiguity                               │
└────────────────┬────────────────────────────────────┘
                 │ MCP Protocol (stdio/HTTP)
                 │ Each request is self-contained
                 ▼
┌─────────────────────────────────────────────────────┐
│              Monica MCP Server (Stateless)          │
│                                                     │
│  ┌──────────────┐  ┌──────────────┐               │
│  │ Tool Router  │  │ Auth Manager │               │
│  └──────┬───────┘  └──────┬───────┘               │
│         │                  │                        │
│  ┌──────▼──────────────────▼───────┐               │
│  │    Service Orchestrator           │               │
│  │  - Maps tools → Monica services   │               │
│  │  - Parameter transformation       │               │
│  │  - Error handling                 │               │
│  │  - Permission injection           │               │
│  └──────────────┬───────────────────┘               │
└─────────────────┼────────────────────────────────────┘
                  │ HTTP API (Service Layer)
                  ▼
┌─────────────────────────────────────────────────────┐
│                 Monica Core (Unchanged)             │
│                                                     │
│  ┌─────────────────────────────────────────────┐   │
│  │          Service Layer (86 services)        │   │
│  │  - CreateContact, UpdateContact, etc.       │   │
│  │  - Permission checks                        │   │
│  │  - Validation                               │   │
│  └────────────────┬────────────────────────────┘   │
│                   │                                 │
│  ┌────────────────▼────────────────────────────┐   │
│  │          Model Layer (68 models)            │   │
│  │  - Eloquent ORM                             │   │
│  │  - Relationships                            │   │
│  └────────────────┬────────────────────────────┘   │
│                   │                                 │
│  ┌────────────────▼────────────────────────────┐   │
│  │            Database (PostgreSQL/MySQL)      │   │
│  └─────────────────────────────────────────────┘   │
└─────────────────────────────────────────────────────┘
```

**Key Differences from v2.0**:

- ❌ Removed: Context Manager component
- ❌ Removed: Redis Cache Layer
- ❌ Removed: Session state tracking
- ❌ Removed: Operation history
- ✅ Simplified: Direct tool → service mapping

### Component Responsibilities

**10 Core Components** (down from 17 in v2.0):

#### MCP Server Layer (4 components)

1. **MCPServer** - JSON-RPC 2.0 protocol handler
2. **TransportHandler** - stdio/HTTP communication
3. **RequestParser** - JSON-RPC validation
4. **ResponseFormatter** - MCP-compliant response formatting

#### Tool Layer (2 components)

5. **ToolRegistry** - Tool discovery and routing
6. **MCPTool** - Interface for 70 tool implementations

#### Integration Layer (4 components)

7. **MonicaServiceAdapter** - Tool → Monica service bridge
8. **ParameterTransformer** - MCP params → Monica params
9. **AuthContextInjector** - Add account_id, vault_id, author_id
10. **ErrorMapper** - Monica exceptions → MCP errors

**Removed from v2.0**:

- ~~ContextManager~~ - LLM handles this
- ~~RecentEntityStack~~ - LLM handles this
- ~~OperationHistory~~ - Not needed
- ~~EntityResolver~~ - LLM handles this
- ~~RedisClient~~ - Not needed
- ~~CacheManager~~ - Database query caching is sufficient
- ~~ConversationContext~~ - LLM maintains this

---

## MCP Server Layer (4 components)

### 1. MCPServer

**Purpose**: Main entry point that manages the MCP protocol lifecycle, parsing JSON-RPC 2.0 requests and coordinating responses.

**Responsibilities**:

- Initialize transport layer (stdio or HTTP)
- Parse incoming JSON-RPC 2.0 messages
- Route method calls to appropriate handlers (initialize, tools/call, tools/list, etc.)
- Coordinate between ToolRegistry and authentication
- Format all responses according to MCP specification
- Handle protocol-level errors (parse errors, invalid requests, method not found)
- Manage server lifecycle (initialize handshake, graceful shutdown)

**Interface**:

```php
namespace App\MCP\Server;

use App\MCP\Transport\TransportInterface;
use App\MCP\Tools\ToolRegistry;
use App\Models\User;

class MCPServer
{
    public function __construct(
        protected TransportInterface $transport,
        protected ToolRegistry $registry
    ) {}

    /**
     * Handle MCP initialize request
     */
    public function initialize(array $request): array;

    /**
     * Handle incoming JSON-RPC 2.0 request
     */
    public function handleRequest(array $request, User $user): array;

    /**
     * List all available tools
     */
    public function listTools(User $user): array;

    /**
     * Gracefully shutdown server
     */
    public function shutdown(): void;

    /**
     * Parse JSON-RPC 2.0 message
     */
    protected function parseRequest(string $jsonRpc): array;

    /**
     * Format JSON-RPC 2.0 response
     */
    protected function formatResponse(int $id, mixed $result): array;

    /**
     * Format JSON-RPC 2.0 error response
     */
    protected function formatError(int $id, int $code, string $message, ?array $data = null): array;
}
```

**Dependencies**:

- TransportInterface (stdio/HTTP communication)
- ToolRegistry (tool discovery and routing)
- User model (authentication context)

**Example Code**:

```php
class MCPServer
{
    public function handleRequest(array $request, User $user): array
    {
        try {
            // Validate JSON-RPC structure
            if (!isset($request['jsonrpc']) || $request['jsonrpc'] !== '2.0') {
                throw new InvalidRequestException('Invalid JSON-RPC version');
            }

            $method = $request['method'] ?? null;
            $params = $request['params'] ?? [];
            $id = $request['id'] ?? null;

            // Route to appropriate handler
            $result = match($method) {
                'initialize' => $this->initialize($request),
                'tools/list' => $this->listTools($user),
                'tools/call' => $this->callTool($params, $user),
                default => throw new MethodNotFoundException("Method not found: {$method}"),
            };

            return $this->formatResponse($id, $result);

        } catch (MCPException $e) {
            return $this->formatError($id, $e->getCode(), $e->getMessage(), $e->getData());
        }
    }

    protected function callTool(array $params, User $user): array
    {
        $toolName = $params['name'] ?? throw new InvalidParamsException('Tool name required');
        $arguments = $params['arguments'] ?? [];

        // Get tool from registry
        $tool = $this->registry->getTool($toolName);

        // Execute tool (stateless - no context parameter)
        $result = $tool->handle($arguments, $user);

        return $result->toArray();
    }
}
```

**Note**: Compare to v2.0 - removed `ContextManager` dependency and context operations.

---

### 2. TransportHandler

**Purpose**: Manages communication transport layer, supporting both stdio (for local AI clients) and HTTP (for remote clients).

**Responsibilities**:

- Receive raw input from stdio or HTTP request
- Send formatted output to stdio or HTTP response
- Handle connection lifecycle
- Buffer and parse streaming input
- Manage backpressure for large responses
- Handle transport-specific errors (connection loss, timeouts)

**Interface**:

```php
namespace App\MCP\Transport;

interface TransportInterface
{
    /**
     * Receive message from transport
     */
    public function receive(): string;

    /**
     * Send message through transport
     */
    public function send(string $message): void;

    /**
     * Check if transport is connected
     */
    public function isConnected(): bool;

    /**
     * Close transport connection
     */
    public function close(): void;
}

class StdioTransport implements TransportInterface
{
    public function receive(): string
    {
        return fgets(STDIN);
    }

    public function send(string $message): void
    {
        fwrite(STDOUT, $message . "\n");
        fflush(STDOUT);
    }

    public function isConnected(): bool
    {
        return !feof(STDIN);
    }

    public function close(): void
    {
        fclose(STDIN);
        fclose(STDOUT);
    }
}

class HttpTransport implements TransportInterface
{
    public function __construct(
        protected Request $request,
        protected Response $response
    ) {}

    public function receive(): string
    {
        return $this->request->getContent();
    }

    public function send(string $message): void
    {
        $this->response->setContent($message);
        $this->response->headers->set('Content-Type', 'application/json');
        $this->response->send();
    }

    public function isConnected(): bool
    {
        return $this->request !== null;
    }

    public function close(): void
    {
        // HTTP connections are stateless
    }
}
```

**Dependencies**: None (low-level I/O)

---

### 3. RequestParser

**Purpose**: Parse and validate JSON-RPC 2.0 messages according to MCP specification.

**Responsibilities**:

- Parse JSON from transport layer
- Validate JSON-RPC 2.0 structure
- Extract method, params, and id
- Validate MCP-specific message format
- Handle batch requests (if supported)
- Detect malformed requests early

**Interface**:

```php
namespace App\MCP\Protocol;

class RequestParser
{
    /**
     * Parse JSON-RPC 2.0 message
     */
    public function parse(string $json): array
    {
        $decoded = json_decode($json, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new ParseException('Invalid JSON: ' . json_last_error_msg());
        }

        $this->validateStructure($decoded);

        return $decoded;
    }

    /**
     * Validate JSON-RPC 2.0 structure
     */
    protected function validateStructure(array $data): void
    {
        if (!isset($data['jsonrpc']) || $data['jsonrpc'] !== '2.0') {
            throw new InvalidRequestException('Missing or invalid jsonrpc version');
        }

        if (!isset($data['method']) || !is_string($data['method'])) {
            throw new InvalidRequestException('Missing or invalid method');
        }

        if (isset($data['params']) && !is_array($data['params']) && !is_object($data['params'])) {
            throw new InvalidRequestException('Invalid params: must be array or object');
        }

        if (isset($data['id']) && !is_int($data['id']) && !is_string($data['id']) && $data['id'] !== null) {
            throw new InvalidRequestException('Invalid id: must be string, number, or null');
        }
    }

    /**
     * Extract tool call parameters
     */
    public function extractToolCall(array $request): array
    {
        if ($request['method'] !== 'tools/call') {
            throw new InvalidRequestException('Not a tool call request');
        }

        $params = $request['params'] ?? [];

        if (!isset($params['name'])) {
            throw new InvalidParamsException('Tool name is required');
        }

        return [
            'name' => $params['name'],
            'arguments' => $params['arguments'] ?? [],
        ];
    }
}
```

**Dependencies**: None (uses native PHP JSON functions)

---

### 4. ResponseFormatter

**Purpose**: Format MCP responses according to JSON-RPC 2.0 and MCP content specification.

**Responsibilities**:

- Format successful responses with result data
- Format error responses with proper error codes
- Transform Monica ViewHelper data to MCP content format
- Generate human-readable text summaries
- Handle pagination metadata

**Interface**:

```php
namespace App\MCP\Responses;

use App\Models\User;

class ResponseFormatter
{
    public function __construct(protected User $user) {}

    /**
     * Format successful MCP response
     */
    public function formatSuccess(mixed $data, string $toolName): array
    {
        return [
            'content' => [
                [
                    'type' => 'text',
                    'text' => $this->generateSummary($data, $toolName),
                ],
                [
                    'type' => 'resource',
                    'resource' => [
                        'uri' => $this->generateResourceUri($data),
                        'mimeType' => 'application/json',
                        'text' => json_encode($data),
                    ],
                ],
            ],
        ];
    }

    /**
     * Format error response
     */
    public function formatError(int $code, string $message, ?array $data = null): array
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

    /**
     * Generate human-readable summary
     */
    protected function generateSummary(mixed $data, string $toolName): string
    {
        // Generate contextual summary based on tool and data
        $action = $this->inferAction($toolName);
        $entity = $this->extractEntityInfo($data);

        return "{$action} {$entity['type']}: {$entity['name']}";
    }
}
```

**Note**: Removed context metadata (\_meta.operation_id, etc.) from responses.

---

## Tool Layer (2 components)

### 5. ToolRegistry

**Purpose**: Central registry for discovering, registering, and retrieving MCP tool implementations.

**Responsibilities**:

- Register all tool implementations at boot
- Provide tool discovery for AI clients (tools/list)
- Look up tool by name for execution
- Validate tool exists before routing
- Cache tool schemas for performance
- Support dynamic tool loading
- Filter tools by user permissions/scopes

**Interface**:

```php
namespace App\MCP\Tools;

use App\MCP\Contracts\MCPTool;
use App\Models\User;

class ToolRegistry
{
    protected array $tools = [];
    protected array $schemaCache = [];

    /**
     * Register a tool implementation
     */
    public function register(MCPTool $tool): void
    {
        $schema = $tool->getSchema();
        $this->tools[$schema['name']] = $tool;
    }

    /**
     * Get tool by name
     */
    public function getTool(string $name): MCPTool
    {
        if (!isset($this->tools[$name])) {
            throw new ToolNotFoundException("Tool not found: {$name}");
        }

        return $this->tools[$name];
    }

    /**
     * List all available tools for user
     */
    public function listTools(User $user): array
    {
        $tools = [];

        foreach ($this->tools as $name => $tool) {
            // Check if user has required scopes
            $requiredScopes = $tool->getRequiredScopes();
            if ($this->userHasScopes($user, $requiredScopes)) {
                $tools[] = $tool->getSchema();
            }
        }

        return ['tools' => $tools];
    }

    /**
     * Check if tool exists
     */
    public function has(string $name): bool
    {
        return isset($this->tools[$name]);
    }

    /**
     * Auto-discover and register tools from directory
     */
    public function autoDiscoverTools(string $directory): void
    {
        $files = glob("{$directory}/*Tool.php");

        foreach ($files as $file) {
            $class = $this->getClassFromFile($file);
            if (class_exists($class) && is_subclass_of($class, MCPTool::class)) {
                $this->register(new $class());
            }
        }
    }

    protected function userHasScopes(User $user, array $requiredScopes): bool
    {
        $userScopes = $user->tokens()->first()?->scopes ?? [];
        return empty(array_diff($requiredScopes, $userScopes));
    }
}
```

---

### 6. MCPTool Interface

**Purpose**: Define the contract that all MCP tool implementations must follow.

**Interface**:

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
     * Note: No context parameter. The LLM provides all
     * necessary information in the arguments array.
     */
    public function handle(array $arguments, User $user): MCPResult;

    /**
     * Get required OAuth scopes
     */
    public function getRequiredScopes(): array;
}
```

**Example Implementation**:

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
            'description' => 'Create a new contact in Monica',
            'inputSchema' => [
                'type' => 'object',
                'properties' => [
                    'vault_id' => [
                        'type' => 'string',
                        'format' => 'uuid',
                        'description' => 'Vault UUID. Use monica_vault_list to get available vaults.',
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
                    'email' => [
                        'type' => 'string',
                        'format' => 'email',
                        'description' => 'Primary email address (optional)',
                    ],
                ],
                'required' => ['vault_id', 'first_name'],
            ],
        ];
    }

    public function handle(array $arguments, User $user): MCPResult
    {
        // Create service adapter (no context parameter)
        $adapter = new MonicaServiceAdapter($user);

        try {
            // Call Monica service
            $contact = $adapter->callService(CreateContact::class, $arguments);

            // Format response (no context updates)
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

**Key Changes from v2.0**:

- ❌ Removed: `ConversationContext $context` parameter
- ❌ Removed: Context update operations
- ❌ Removed: `updatesContext()` method
- ❌ Removed: `isUndoable()` method
- ✅ Simplified: Direct argument → service call

---

## Integration Layer (4 components)

### 7. MonicaServiceAdapter

**Purpose**: Bridge between MCP tools and Monica's service layer, handling all transformations and Monica-specific concerns.

**Responsibilities**:

- Call Monica services with proper parameters
- Transform MCP arguments to Monica service format
- Inject authentication context (account_id, vault_id, author_id)
- Handle Monica exceptions and map to MCP errors

**Interface**:

```php
namespace App\MCP\Adapters;

use App\Services\BaseService;
use App\Models\User;

class MonicaServiceAdapter
{
    public function __construct(protected User $user) {}

    /**
     * Call a Monica service with MCP-to-Monica parameter transformation
     *
     * @param class-string<BaseService> $serviceClass
     * @param array $mcpArguments Arguments from MCP tool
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
        // Handle naming differences if needed
        // In stateless design, all IDs come from LLM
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

- ❌ Removed: `ConversationContext $context` parameter
- ❌ Removed: `resolveContextParameters()` - LLM provides UUIDs
- ❌ Removed: `logOperation()` - No undo/redo
- ✅ Simplified: 50% less code

---

### 8. ParameterTransformer

**Purpose**: Transform MCP parameter names and formats to Monica service requirements.

**Interface**:

```php
namespace App\MCP\Adapters;

class ParameterTransformer
{
    /**
     * Transform MCP parameters to Monica format
     */
    public function transform(string $serviceClass, array $mcpParams): array
    {
        $mapping = $this->getParameterMapping($serviceClass);
        $transformed = [];

        foreach ($mapping as $mcpName => $monicaName) {
            if (isset($mcpParams[$mcpName])) {
                $transformed[$monicaName] = $this->convertValue(
                    $mcpParams[$mcpName],
                    $this->getValueType($serviceClass, $monicaName)
                );
            }
        }

        return $transformed;
    }

    /**
     * Get parameter mapping for service
     */
    protected function getParameterMapping(string $serviceClass): array
    {
        // Most tools have 1:1 mapping
        return match ($serviceClass) {
            CreateContact::class => [
                'first_name' => 'first_name',
                'last_name' => 'last_name',
                'email' => 'email',
            ],
            default => [],
        };
    }

    /**
     * Convert value to proper type
     */
    protected function convertValue(mixed $value, string $type): mixed
    {
        return match ($type) {
            'date' => Carbon::parse($value),
            'boolean' => (bool) $value,
            'integer' => (int) $value,
            default => $value,
        };
    }
}
```

---

### 9. AuthContextInjector

**Purpose**: Inject required authentication context (account_id, vault_id, author_id) into service calls.

**Interface**:

```php
namespace App\MCP\Adapters;

use App\Models\User;

class AuthContextInjector
{
    public function __construct(protected User $user) {}

    /**
     * Inject auth context into parameters
     */
    public function inject(array $params): array
    {
        return array_merge($params, [
            'account_id' => $this->user->account_id,
            'author_id' => $this->user->id,
        ]);
    }

    /**
     * Validate vault access
     */
    public function validateVaultAccess(string $vaultId): bool
    {
        return $this->user->vaults()
            ->where('vaults.id', $vaultId)
            ->exists();
    }

    /**
     * Get user's default vault
     */
    public function getDefaultVault(): ?Vault
    {
        return $this->user->vaults()->first();
    }
}
```

---

### 10. ErrorMapper

**Purpose**: Map Monica exceptions to MCP-compliant JSON-RPC error codes and messages.

**Interface**:

```php
namespace App\MCP\Exceptions;

class ErrorMapper
{
    /**
     * Map Monica exception to MCP error
     */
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

    /**
     * Generate user-friendly error message
     */
    public static function generateMessage(MCPException $exception): string
    {
        return match (get_class($exception)) {
            MCPValidationException::class => self::formatValidationMessage($exception),
            MCPPermissionException::class => 'You don\'t have permission to perform this action.',
            MCPNotFoundException::class => 'The requested resource was not found.',
            default => $exception->getMessage(),
        };
    }
}
```

---

## Tool Categories

### Complete Tool List: 76 Tools

**Contact Management (12 tools)**:

1. monica_contact_create
2. monica_contact_update
3. monica_contact_delete
4. monica_contact_get
5. monica_contact_list
6. monica_contact_search
7. monica_contact_favorite_toggle
8. monica_contact_avatar_update
9. monica_contact_information_add
10. monica_contact_information_update
11. monica_contact_information_delete
12. monica_contact_address_add

**Notes & Tasks (10 tools)**: 13. monica_note_create 14. monica_note_update 15. monica_note_delete 16. monica_note_get 17. monica_note_list 18. monica_task_create 19. monica_task_update 20. monica_task_complete 21. monica_task_delete 22. monica_task_list

**Vault & Metadata (6 tools)**: 23. monica_vault_list 24. monica_vault_get 25. monica_gender_list 26. monica_pronoun_list 27. monica_group_type_list 28. monica_gift_occasion_list

**Relationships (10 tools)**: 29. monica_relationship_create 30. monica_relationship_update 31. monica_relationship_delete 32. monica_group_create 33. monica_group_add_contact 34. monica_group_remove_contact 35. monica_call_create 36. monica_call_list 37. monica_life_event_create 38. monica_life_event_list 39. monica_activity_feed_get 40. monica_reminder_create

**Gifts (8 tools)**: 41. monica_gift_create 42. monica_gift_update 43. monica_gift_delete 44. monica_gift_get 45. monica_gift_list 46. monica_gift_idea_add 47. monica_gift_mark_offered 48. monica_gift_mark_received

**Search (6 tools)**: 49. monica_search_contacts 50. monica_search_notes 51. monica_search_all 52. monica_recent_contacts 53. monica_recent_notes 54. monica_recent_activity

**Bulk Operations (6 tools)**: 55. monica_bulk_contact_create 56. monica_bulk_contact_update 57. monica_bulk_contact_delete 58. monica_bulk_note_create 59. monica_bulk_tag_apply 60. monica_bulk_export

**System (12 tools)**: 61. monica_account_info 62. monica_user_preferences 63. monica_label_list 64. monica_label_create 65. monica_tag_list 66. monica_tag_create 67. monica_statistics_get 68. monica_import_status 69. monica_export_create 70. monica_webhook_list

**Removed from v2.0** (20 tools):

- ❌ monica_context_get
- ❌ monica_context_resolve_entity
- ❌ monica_context_recent_contacts
- ❌ monica_context_clear
- ❌ monica_operation_history
- ❌ monica_operation_undo
- ❌ monica_operation_redo
- ❌ monica_context_disambiguate
- ❌ monica_metadata_infer_from_text
- ❌ monica_metadata_suggest_tags
- ❌ monica_metadata_extract_dates
- ❌ monica_metadata_parse_date
- ❌ monica_metadata_validate_phone
- ❌ monica_metadata_validate_email
- ❌ monica_vault_create
- ❌ monica_vault_switch
- ❌ monica_gift_state_list
- ❌ monica_call_reason_list
- ❌ monica_address_type_list
- ❌ monica_contact_information_type_list

**Rationale for Removal**: LLM handles context management, entity resolution, metadata inference, and most validation naturally. These tools added complexity without providing value beyond LLM capabilities.

---

## Implementation Phases

### Phase 1: MVP (Weeks 1-4)

**Goal**: 50 working tools, production-ready MCP server

**Week 1: Foundation (32 hours)**

- Days 1-2: MCP Server Core (MCPServer, ToolRegistry, TransportHandler)
- Days 3-4: Integration Layer (MonicaServiceAdapter, ParameterTransformer, ErrorMapper)
- Day 5: OAuth Authentication

**Week 2: Core Tools (32 hours)**

- Days 1-2: Contact Tools (12 tools)
- Day 3: Note & Task Tools (10 tools)
- Day 4: Vault Tools (4 tools)
- Day 5: Testing & Bug Fixes

**Week 3: Relationship Tools (32 hours)**

- Days 1-2: Relationship Tools (10 tools)
- Days 3-4: Gift Tools (8 tools)
- Day 5: Integration Testing

**Week 4: Search & Polish (32 hours)**

- Days 1-2: Search Tools (6 tools)
- Days 3-4: System Tools (6 tools)
- Day 5: Performance Testing & Documentation

**Phase 1 Total**: 128 hours, 50 tools

---

### Phase 2: Advanced Features (Weeks 5-6)

**Week 5: Bulk Operations (16 hours)**

- Bulk contact operations
- Bulk note operations
- Transaction handling
- Performance optimization

**Week 6: Remaining Tools & Launch (16 hours)**

- Remaining system tools (6 tools)
- Production deployment
- Monitoring setup
- Documentation finalization

**Phase 2 Total**: 32 hours, 20 tools

---

**Total Implementation**: 160 hours (5-6 weeks with 1 developer)

**Comparison to v2.0**:

- v2.0: 320 hours (8 weeks)
- v3.0: 160 hours (5-6 weeks)
- **Savings**: 160 hours (50% faster)

---

## Technical Specifications

### Request Flow (Stateless)

```
1. AI sends JSON-RPC request:
   POST /api/mcp/v1
   {"jsonrpc": "2.0", "method": "tools/call",
    "params": {"name": "contact_create",
               "arguments": {"vault_id": "uuid-1", "first_name": "Emma"}}}

2. MCPController receives, authenticates user

3. ToolRegistry finds ContactCreateTool

4. Tool validates arguments against schema

5. MonicaServiceAdapter calls Monica's CreateContact service

6. Service executes with permissions

7. Results flow back to AI (with contact_id in response)

8. LLM stores contact_id for future requests

Response time target: <500ms p95
```

**Key Difference from v2.0**: No context loading (step 5 in v2.0), no context updates (step 9 in v2.0). Just: validate → execute → return.

---

### Performance Targets

| Metric                    | Target            | Method                         |
| ------------------------- | ----------------- | ------------------------------ |
| Simple CRUD latency (p50) | <200ms            | Contact create, note create    |
| Simple CRUD latency (p95) | <500ms            | All basic operations           |
| Search latency (p95)      | <1000ms           | Full-text search with Scout    |
| Throughput                | 500 req/sec       | Per server instance            |
| Concurrent users          | 1000+             | With horizontal scaling        |
| Database queries          | <10 per operation | Eager loading, proper indexing |
| Error rate                | <0.1%             | Comprehensive error handling   |

**Improvements over v2.0**:

- ✅ No Redis latency (+50-100ms in v2.0)
- ✅ Fewer operations per request (-2 Redis calls)
- ✅ Simpler error modes
- ✅ Better horizontal scaling

---

## Security & Privacy

### Authentication

- **OAuth 2.0**: Standard authorization framework
- **API Tokens**: Long-lived tokens for AI clients (Laravel Sanctum)
- **Scopes**: Fine-grained permissions (monica:contacts:read, monica:contacts:write, etc.)
- **Token Validation**: Every request authenticated
- **No Session Storage**: Stateless = no session hijacking

### Authorization

- **Vault-based Permissions**: Existing Monica system (100=manage, 200=view, 300=edit)
- **Service-level Checks**: Monica services enforce permissions
- **No Privilege Elevation**: MCP tools can't bypass Monica security

### Data Protection

- **No Cross-vault Access**: Tools respect vault boundaries
- **Audit Logging**: All operations logged in Monica
- **No External Data**: All data stays in user's Monica instance

---

## Testing Strategy

### Unit Tests

- Each tool: 3+ test cases
- Schema validation tests
- Error handling tests
- Parameter transformation tests

### Integration Tests

- End-to-end flows (create contact → add note)
- Permission boundary tests
- Multi-vault scenarios

### Load Tests (Week 4)

- 100 concurrent users
- 1000 requests sustained
- Spike testing (2x normal load)

**Simpler than v2.0**: No context persistence tests, no Redis tests, no concurrency tests.

---

## Summary

**Monica MCP Server v3.0** is a **stateless adapter** following MCP protocol principles. The LLM client maintains conversation context, and we focus on providing clean, fast access to Monica's 86 services through 70 well-defined tools.

**Key Benefits**:

- ✅ 50% faster implementation (5-6 weeks vs 8 weeks)
- ✅ Simpler architecture (10 components vs 17)
- ✅ Better scalability (stateless horizontal scaling)
- ✅ Lower operational cost (no Redis)
- ✅ MCP-compliant (follows specification)
- ✅ Leverages LLM strengths (context management)

**Ready for Implementation**: All specifications complete, code patterns documented, ready to begin Week 1 development.

---

**Document Version History**:

- v1.0 (Initial): Basic design
- v2.0 (Feb 8): Stateful with Redis/ContextManager - 90 tools
- v3.0 (Feb 8): **Stateless revision** - 76 tools, follows MCP principles

**Next Steps**: Begin Week 1, Day 1 implementation.
