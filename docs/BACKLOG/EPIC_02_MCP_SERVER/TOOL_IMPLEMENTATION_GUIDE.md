# MCP Tool Implementation Pattern Guide

**Document**: CRIT-009 Fix - Tool Implementation Pattern  
**Date**: February 8, 2026  
**Status**: Complete Implementation Guide  
**Audience**: Developers implementing MCP tools

---

## Table of Contents

1. [Overview](#overview)
2. [MCPTool Interface](#mcptool-interface)
3. [Tool Categories & Patterns](#tool-categories--patterns)
4. [Step-by-Step Implementation](#step-by-step-implementation)
5. [Complete Examples](#complete-examples)
6. [Testing Patterns](#testing-patterns)
7. [Common Pitfalls & Solutions](#common-pitfalls--solutions)
8. [Tool Registration System](#tool-registration-system)
9. [Performance Guidelines](#performance-guidelines)
10. [Code Generation Template](#code-generation-template)

---

## Overview

### Purpose of This Guide

This guide provides **everything developers need to implement MCP tools** for the Monica MCP Server. It includes:

- Complete interface specifications
- 5 implementation patterns with examples
- 3 full working tool implementations
- Testing strategies
- Common pitfalls and solutions

### Tool Implementation Philosophy

**Key Principles:**

1. **Separation of Concerns**: Tools orchestrate, services execute business logic
2. **Context Awareness**: Tools can use conversation context for natural interactions
3. **Error Transparency**: Provide actionable error messages for AI clients
4. **Consistency**: All tools follow the same patterns
5. **Testability**: Every tool must be independently testable

**What Tools Do:**

- Define JSON Schema for AI clients
- Validate MCP arguments
- Transform parameters for Monica services
- Call Monica services via adapter
- Handle errors and format responses
- Update conversation context

**What Tools DON'T Do:**

- Business logic (that's in services)
- Direct database access (use Eloquent via services)
- Authentication (handled by middleware)
- Parameter injection (handled by adapter)

### File Organization

```
app/MCP/
├── Contracts/
│   └── MCPTool.php                    # Interface definition
├── Tools/
│   ├── Contact/
│   │   ├── ContactCreateTool.php      # Pattern 1: Simple CRUD
│   │   ├── ContactUpdateTool.php
│   │   ├── ContactDeleteTool.php
│   │   └── ContactSearchTool.php      # Pattern 3: Search/Query
│   ├── Note/
│   │   ├── NoteCreateTool.php         # Pattern 2: Context-Aware
│   │   └── NoteUpdateTool.php
│   ├── Gift/
│   │   └── GiftCreateTool.php
│   └── Metadata/
│       └── VaultListTool.php          # Pattern 5: Metadata
├── Adapters/
│   └── MonicaServiceAdapter.php       # Service integration
├── Context/
│   └── ConversationContext.php        # Context management
├── Formatters/
│   └── ResponseFormatter.php          # Response formatting
├── Exceptions/
│   ├── MCPException.php               # Base exception
│   ├── MCPValidationException.php
│   ├── MCPPermissionException.php
│   ├── MCPNotFoundException.php
│   ├── AmbiguityException.php
│   └── NoContextException.php
└── Registry/
    └── ToolRegistry.php               # Tool registration
```

---

## MCPTool Interface

### Complete Interface Specification

```php
<?php

namespace App\MCP\Contracts;

use App\Models\User;
use App\MCP\Context\ConversationContext;
use App\MCP\Responses\MCPResult;

interface MCPTool
{
    /**
     * Get the tool schema for MCP clients.
     *
     * Returns the JSON Schema definition that AI clients use to
     * understand the tool's name, description, and parameters.
     *
     * @return array{
     *   name: string,
     *   description: string,
     *   inputSchema: array{
     *     type: string,
     *     properties: array<string, array>,
     *     required: array<string>
     *   }
     * }
     */
    public function getSchema(): array;

    /**
     * Execute the tool with given arguments.
     *
     * This is the main entry point called by MCP server when AI client
     * invokes this tool. Arguments have already been validated against
     * the schema by the MCP server.
     *
     * @param array $arguments Arguments from AI client (validated)
     * @param User $user Authenticated user
     * @param ConversationContext $context Current conversation context
     * @return MCPResult Success or error result
     */
    public function handle(array $arguments, User $user, ConversationContext $context): MCPResult;

    /**
     * Get required OAuth scopes for this tool.
     *
     * Used for permission pre-checks before calling handle().
     *
     * @return array<string> OAuth scope names
     */
    public function getRequiredScopes(): array;

    /**
     * Does this tool update conversation context?
     *
     * If true, the tool's result may add entities to context or
     * update recent entity stack.
     *
     * @return bool
     */
    public function updatesContext(): bool;

    /**
     * Is this tool's operation undoable?
     *
     * If true, the operation will be logged for undo capability.
     *
     * @return bool
     */
    public function isUndoable(): bool;
}
```

### Method Details

#### getSchema()

**Purpose**: Provide tool definition for AI clients

**Returns**: JSON Schema formatted array

**When Called**: During MCP server initialization and tool discovery

**Example**:

```php
public function getSchema(): array
{
    return [
        'name' => 'monica_contact_create',
        'description' => 'Create a new contact in Monica. Use this when user wants to add a new person to their contacts.',
        'inputSchema' => [
            'type' => 'object',
            'properties' => [
                'vault_id' => [
                    'type' => 'string',
                    'format' => 'uuid',
                    'description' => 'Vault UUID. Use monica_vault_list to get available vaults if not provided.',
                ],
                'first_name' => [
                    'type' => 'string',
                    'minLength' => 1,
                    'maxLength' => 255,
                    'description' => 'Contact first name (required)',
                ],
            ],
            'required' => ['vault_id', 'first_name'],
        ],
    ];
}
```

#### handle()

**Purpose**: Execute the tool's logic

**Parameters**:

- `$arguments`: Validated MCP arguments from AI
- `$user`: Authenticated user (from OAuth token)
- `$context`: Current conversation context

**Returns**: `MCPResult` (success or error)

**When Called**: When AI client invokes this tool

**Example**:

```php
public function handle(array $arguments, User $user, ConversationContext $context): MCPResult
{
    try {
        $adapter = new MonicaServiceAdapter($user, $context);
        $contact = $adapter->callService(CreateContact::class, $arguments);

        $context->addRecentEntity('contact', $contact->id, $contact->name, 'editing', 100);

        return (new ResponseFormatter($user, $context))->format($contact, 'monica_contact_create');
    } catch (MCPException $e) {
        return MCPResult::error($e->getCode(), $e->getMessage(), $e->getData());
    }
}
```

#### getRequiredScopes()

**Purpose**: Define OAuth permission requirements

**Returns**: Array of scope strings

**When Called**: Before handle() to check authorization

**Example**:

```php
public function getRequiredScopes(): array
{
    return ['monica:contacts:write'];
}
```

#### updatesContext()

**Purpose**: Indicate if tool modifies conversation context

**Returns**: Boolean

**When Called**: After handle() to determine if context should be persisted

**Example**:

```php
public function updatesContext(): bool
{
    return true; // Contact creation adds to recent entities
}
```

#### isUndoable()

**Purpose**: Indicate if operation can be undone

**Returns**: Boolean

**When Called**: After handle() to determine if operation should be logged

**Example**:

```php
public function isUndoable(): bool
{
    return true; // Contact creation can be undone (soft delete)
}
```

---

## Tool Categories & Patterns

### Pattern 1: Simple CRUD Tool

**Use Case**: Create, update, or delete a single entity

**Characteristics**:

- All required parameters provided by AI
- No context resolution needed
- Direct service call
- Straightforward error handling

**Example**: `ContactCreateTool`

**Implementation**:

```php
<?php

namespace App\MCP\Tools\Contact;

use App\MCP\Contracts\MCPTool;
use App\MCP\Adapters\MonicaServiceAdapter;
use App\MCP\Formatters\ResponseFormatter;
use App\MCP\Responses\MCPResult;
use App\Domains\Contact\ManageContact\Services\CreateContact;
use App\Models\User;
use App\MCP\Context\ConversationContext;
use App\MCP\Exceptions\MCPException;

class ContactCreateTool implements MCPTool
{
    public function getSchema(): array
    {
        return [
            'name' => 'monica_contact_create',
            'description' => 'Create a new contact in Monica. Use this when the user wants to add a new person to their contacts.',
            'inputSchema' => [
                'type' => 'object',
                'properties' => [
                    'vault_id' => [
                        'type' => 'string',
                        'format' => 'uuid',
                        'description' => 'Vault UUID where contact will be created. Use monica_vault_list if user has multiple vaults.',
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

    public function handle(array $arguments, User $user, ConversationContext $context): MCPResult
    {
        // Step 1: Create service adapter with user and context
        $adapter = new MonicaServiceAdapter($user, $context);

        try {
            // Step 2: Call Monica service through adapter
            // Adapter handles: parameter transformation, auth injection, context resolution
            $contact = $adapter->callService(CreateContact::class, $arguments);

            // Step 3: Update context with new contact (high confidence)
            $context->addRecentEntity(
                type: 'contact',
                id: $contact->id,
                name: $contact->name,
                contextType: 'editing',
                confidence: 100
            );

            // Step 4: Format response using ResponseFormatter
            return (new ResponseFormatter($user, $context))->format($contact, 'monica_contact_create');

        } catch (MCPException $e) {
            // Step 5: Handle MCP-specific errors
            return MCPResult::error($e->getCode(), $e->getMessage(), $e->getData());
        }
    }

    public function getRequiredScopes(): array
    {
        return ['monica:contacts:write'];
    }

    public function updatesContext(): bool
    {
        return true;
    }

    public function isUndoable(): bool
    {
        return true;
    }
}
```

---

### Pattern 2: Context-Aware Tool

**Use Case**: Operation on entity that can be inferred from context

**Characteristics**:

- Optional entity identifier (defaults to context)
- Context resolution required
- Ambiguity handling
- Natural language friendly

**Example**: `NoteCreateTool` (no contact_id provided)

**Implementation**:

```php
<?php

namespace App\MCP\Tools\Note;

use App\MCP\Contracts\MCPTool;
use App\MCP\Adapters\MonicaServiceAdapter;
use App\MCP\Formatters\ResponseFormatter;
use App\MCP\Responses\MCPResult;
use App\Domains\Contact\ManageNotes\Services\CreateNote;
use App\Models\User;
use App\MCP\Context\ConversationContext;
use App\MCP\Exceptions\MCPException;
use App\MCP\Exceptions\NoContextException;
use App\MCP\Exceptions\AmbiguityException;

class NoteCreateTool implements MCPTool
{
    public function getSchema(): array
    {
        return [
            'name' => 'monica_note_create',
            'description' => 'Add a note to a contact. If contact_identifier is not provided, uses the most recent contact from conversation.',
            'inputSchema' => [
                'type' => 'object',
                'properties' => [
                    'contact_identifier' => [
                        'type' => 'string',
                        'description' => 'Contact name or UUID (optional if context is clear)',
                    ],
                    'body' => [
                        'type' => 'string',
                        'minLength' => 1,
                        'description' => 'Note content (required)',
                    ],
                ],
                'required' => ['body'],
            ],
        ];
    }

    public function handle(array $arguments, User $user, ConversationContext $context): MCPResult
    {
        $adapter = new MonicaServiceAdapter($user, $context);

        try {
            // Step 1: Check if contact_identifier is missing
            if (!isset($arguments['contact_identifier'])) {
                // Step 2: Try to resolve from context
                $recentContact = $context->getMostRecentContact();

                if (!$recentContact) {
                    // Step 3: No context available - ask user
                    throw new NoContextException(
                        'Which contact should I add this note to? Please specify the contact name.',
                        suggestions: [
                            'Try: "Add note to Emma about coffee preference"',
                            'Or search for a contact first using monica_contact_search',
                        ]
                    );
                }

                // Use contact from context
                $arguments['contact_identifier'] = $recentContact['entity_id'];
            }

            // Step 4: Adapter will resolve contact_identifier (handles ambiguity)
            $note = $adapter->callService(CreateNote::class, $arguments);

            // Step 5: Update context with note creation
            $context->addRecentEntity(
                type: 'note',
                id: $note->id,
                name: substr($note->body, 0, 50).'...',
                contextType: 'editing',
                confidence: 100
            );

            // Refresh contact in context (mentioned again)
            $context->addRecentEntity(
                type: 'contact',
                id: $note->contact_id,
                name: $note->contact->name,
                contextType: 'mentioned',
                confidence: 95
            );

            // Step 6: Format response
            return (new ResponseFormatter($user, $context))->format($note, 'monica_note_create');

        } catch (NoContextException $e) {
            // Return error with suggestions
            return MCPResult::error(
                code: -32010,
                message: $e->getMessage(),
                data: ['suggestions' => $e->getSuggestions()]
            );

        } catch (AmbiguityException $e) {
            // Multiple contacts match - ask for clarification
            return MCPResult::error(
                code: -32009,
                message: $e->getMessage(),
                data: [
                    'candidates' => $e->getCandidates(),
                    'suggestions' => $e->getSuggestions(),
                ]
            );

        } catch (MCPException $e) {
            return MCPResult::error($e->getCode(), $e->getMessage(), $e->getData());
        }
    }

    public function getRequiredScopes(): array
    {
        return ['monica:interactions:write'];
    }

    public function updatesContext(): bool
    {
        return true;
    }

    public function isUndoable(): bool
    {
        return true;
    }
}
```

---

### Pattern 3: Search/Query Tool

**Use Case**: Return multiple results with pagination

**Characteristics**:

- Query parameters (search terms, filters)
- Pagination support
- Large result sets
- Score/relevance ordering

**Example**: `ContactSearchTool`

**Implementation**:

```php
<?php

namespace App\MCP\Tools\Contact;

use App\MCP\Contracts\MCPTool;
use App\MCP\Formatters\ResponseFormatter;
use App\MCP\Responses\MCPResult;
use App\Models\Contact;
use App\Models\User;
use App\MCP\Context\ConversationContext;
use Illuminate\Support\Facades\DB;

class ContactSearchTool implements MCPTool
{
    public function getSchema(): array
    {
        return [
            'name' => 'monica_contact_search',
            'description' => 'Search contacts by name, email, or other criteria. Returns paginated results.',
            'inputSchema' => [
                'type' => 'object',
                'properties' => [
                    'vault_id' => [
                        'type' => 'string',
                        'format' => 'uuid',
                        'description' => 'Vault UUID to search in',
                    ],
                    'query' => [
                        'type' => 'string',
                        'minLength' => 1,
                        'description' => 'Search query (name, email, etc.)',
                    ],
                    'page' => [
                        'type' => 'integer',
                        'minimum' => 1,
                        'default' => 1,
                        'description' => 'Page number for pagination',
                    ],
                    'per_page' => [
                        'type' => 'integer',
                        'minimum' => 1,
                        'maximum' => 100,
                        'default' => 50,
                        'description' => 'Results per page (max 100)',
                    ],
                ],
                'required' => ['vault_id', 'query'],
            ],
        ];
    }

    public function handle(array $arguments, User $user, ConversationContext $context): MCPResult
    {
        // Step 1: Extract parameters with defaults
        $vaultId = $arguments['vault_id'];
        $query = $arguments['query'];
        $page = $arguments['page'] ?? 1;
        $perPage = min($arguments['per_page'] ?? 50, 100);

        // Step 2: Verify vault access (permission check)
        $vault = $user->vaults()->where('vaults.id', $vaultId)->first();
        if (!$vault) {
            return MCPResult::error(
                code: -32003,
                message: "Vault not found or you don't have access",
            );
        }

        // Step 3: Perform search using Scout (or database fallback)
        $contacts = Contact::search($query)
            ->where('vault_id', $vaultId)
            ->paginate($perPage, 'page', $page);

        // Step 4: Add top result to context (if results exist)
        if ($contacts->isNotEmpty()) {
            $topContact = $contacts->first();
            $context->addRecentEntity(
                type: 'contact',
                id: $topContact->id,
                name: $topContact->name,
                contextType: 'mentioned',
                confidence: 90
            );
        }

        // Step 5: Format response with pagination
        return MCPResult::success(
            text: "Found {$contacts->total()} contacts matching '{$query}' (showing {$contacts->count()})",
            data: [
                'contacts' => $contacts->map(function ($contact) use ($user) {
                    return [
                        'id' => $contact->id,
                        'name' => $contact->name,
                        'email' => $contact->emails->first()?->email,
                        'avatar' => $contact->avatar?->url,
                    ];
                }),
                'pagination' => [
                    'total' => $contacts->total(),
                    'per_page' => $contacts->perPage(),
                    'current_page' => $contacts->currentPage(),
                    'last_page' => $contacts->lastPage(),
                    'has_more' => $contacts->hasMorePages(),
                ],
            ],
            metadata: [
                'tool_name' => 'monica_contact_search',
                'query' => $query,
                'vault_id' => $vaultId,
            ]
        );
    }

    public function getRequiredScopes(): array
    {
        return ['monica:contacts:read'];
    }

    public function updatesContext(): bool
    {
        return true; // Adds top result to context
    }

    public function isUndoable(): bool
    {
        return false; // Read-only operation
    }
}
```

---

### Pattern 4: Bulk Operation Tool (Phase 2)

**Use Case**: Perform operation on multiple entities

**Characteristics**:

- Transaction handling
- Progress tracking
- Partial failure handling
- Performance considerations

**Example**: `ContactBulkUpdateTool`

**Implementation**:

```php
<?php

namespace App\MCP\Tools\Contact;

use App\MCP\Contracts\MCPTool;
use App\MCP\Responses\MCPResult;
use App\Domains\Contact\ManageContact\Services\UpdateContact;
use App\Models\User;
use App\Models\Contact;
use App\MCP\Context\ConversationContext;
use Illuminate\Support\Facades\DB;

class ContactBulkUpdateTool implements MCPTool
{
    public function getSchema(): array
    {
        return [
            'name' => 'monica_contact_bulk_update',
            'description' => 'Update multiple contacts at once (max 100). All operations are atomic.',
            'inputSchema' => [
                'type' => 'object',
                'properties' => [
                    'vault_id' => [
                        'type' => 'string',
                        'format' => 'uuid',
                        'description' => 'Vault UUID',
                    ],
                    'updates' => [
                        'type' => 'array',
                        'maxItems' => 100,
                        'items' => [
                            'type' => 'object',
                            'properties' => [
                                'contact_id' => ['type' => 'string', 'format' => 'uuid'],
                                'first_name' => ['type' => 'string'],
                                'last_name' => ['type' => 'string'],
                            ],
                            'required' => ['contact_id'],
                        ],
                    ],
                ],
                'required' => ['vault_id', 'updates'],
            ],
        ];
    }

    public function handle(array $arguments, User $user, ConversationContext $context): MCPResult
    {
        $vaultId = $arguments['vault_id'];
        $updates = $arguments['updates'];

        // Step 1: Validate batch size
        if (count($updates) > 100) {
            return MCPResult::error(
                code: -32004,
                message: 'Batch size exceeds maximum of 100',
            );
        }

        // Step 2: Wrap in database transaction (all-or-nothing)
        try {
            DB::beginTransaction();

            $results = [];
            $adapter = new MonicaServiceAdapter($user, $context);

            // Step 3: Process each update
            foreach ($updates as $index => $updateData) {
                try {
                    $updateData['vault_id'] = $vaultId;

                    $contact = $adapter->callService(UpdateContact::class, $updateData);

                    $results[] = [
                        'success' => true,
                        'contact_id' => $contact->id,
                        'contact_name' => $contact->name,
                    ];
                } catch (\Exception $e) {
                    // Step 4: On error, rollback and report
                    DB::rollBack();

                    return MCPResult::error(
                        code: -32005,
                        message: "Bulk update failed at item #{$index}: {$e->getMessage()}",
                        data: [
                            'failed_at_index' => $index,
                            'failed_contact_id' => $updateData['contact_id'] ?? null,
                            'successful_count' => count($results),
                        ]
                    );
                }
            }

            DB::commit();

            // Step 5: Return success summary
            return MCPResult::success(
                text: "Successfully updated {count($results)} contacts",
                data: ['results' => $results],
                metadata: ['bulk_operation' => true]
            );

        } catch (\Exception $e) {
            DB::rollBack();
            return MCPResult::error(-32603, $e->getMessage());
        }
    }

    public function getRequiredScopes(): array
    {
        return ['monica:contacts:write'];
    }

    public function updatesContext(): bool
    {
        return false; // Too many contacts to add to context
    }

    public function isUndoable(): bool
    {
        return true; // Logged as single bulk operation
    }
}
```

---

### Pattern 5: Metadata Tool

**Use Case**: Fast retrieval of system metadata/options

**Characteristics**:

- No parameters or minimal parameters
- Cached responses
- Fast response time (<100ms)
- Frequent access

**Example**: `VaultListTool`

**Implementation**:

```php
<?php

namespace App\MCP\Tools\Vault;

use App\MCP\Contracts\MCPTool;
use App\MCP\Responses\MCPResult;
use App\Models\User;
use App\MCP\Context\ConversationContext;
use Illuminate\Support\Facades\Cache;

class VaultListTool implements MCPTool
{
    public function getSchema(): array
    {
        return [
            'name' => 'monica_vault_list',
            'description' => 'Get list of vaults accessible to the user. Use this to get vault_id for other operations.',
            'inputSchema' => [
                'type' => 'object',
                'properties' => [], // No parameters needed
                'required' => [],
            ],
        ];
    }

    public function handle(array $arguments, User $user, ConversationContext $context): MCPResult
    {
        // Step 1: Check cache first (1 hour TTL)
        $cacheKey = "mcp:vaults:{$user->id}";

        $vaults = Cache::remember($cacheKey, 3600, function () use ($user) {
            // Step 2: Load vaults with permission level
            return $user->vaults()
                ->with('account')
                ->get()
                ->map(function ($vault) {
                    return [
                        'id' => $vault->id,
                        'name' => $vault->name,
                        'description' => $vault->description,
                        'permission' => $vault->pivot->permission,
                        'permission_name' => match($vault->pivot->permission) {
                            100 => 'MANAGE',
                            200 => 'VIEW',
                            300 => 'EDIT',
                            default => 'UNKNOWN',
                        },
                        'is_default' => $vault->is_default ?? false,
                    ];
                });
        });

        // Step 3: Add default vault to context (if user has one)
        $defaultVault = $vaults->firstWhere('is_default', true);
        if ($defaultVault) {
            $context->setDefaultVault($defaultVault['id'], $defaultVault['name']);
        }

        // Step 4: Return fast response
        return MCPResult::success(
            text: "Found {$vaults->count()} vault(s) accessible to you",
            data: ['vaults' => $vaults->toArray()],
            metadata: [
                'cached' => true,
                'cache_ttl' => 3600,
            ]
        );
    }

    public function getRequiredScopes(): array
    {
        return ['monica:vaults:read'];
    }

    public function updatesContext(): bool
    {
        return true; // Sets default vault
    }

    public function isUndoable(): bool
    {
        return false; // Read-only
    }
}
```

---

## Step-by-Step Implementation

### Step 1: Create Tool Class

```bash
# Create directory if needed
mkdir -p app/MCP/Tools/Contact

# Create tool class file
touch app/MCP/Tools/Contact/ContactCreateTool.php
```

```php
<?php

namespace App\MCP\Tools\Contact;

use App\MCP\Contracts\MCPTool;
use App\MCP\Responses\MCPResult;
use App\Models\User;
use App\MCP\Context\ConversationContext;

class ContactCreateTool implements MCPTool
{
    // Implementation here
}
```

---

### Step 2: Define Schema

**Schema Guidelines:**

1. **Name**: Must be unique across all tools
   - Format: `monica_{entity}_{action}`
   - Examples: `monica_contact_create`, `monica_note_update`

2. **Description**: Clear instruction for AI
   - Explain when to use this tool
   - Mention any context requirements
   - Keep under 200 characters

3. **Properties**: Define each parameter
   - Type: `string`, `integer`, `boolean`, `array`, `object`
   - Format: `uuid`, `email`, `date-time`, `uri`
   - Validation: `minLength`, `maxLength`, `minimum`, `maximum`, `pattern`
   - Description: Guide AI on usage

4. **Required Fields**: Mark truly required fields
   - Don't make optional fields required
   - Consider context-aware alternatives

**Example:**

```php
public function getSchema(): array
{
    return [
        'name' => 'monica_contact_create',
        'description' => 'Create a new contact in Monica. Use this when user wants to add a new person.',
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
                'phone' => [
                    'type' => 'string',
                    'pattern' => '^\\+?[1-9]\\d{1,14}$',
                    'description' => 'Phone number in E.164 format (optional)',
                ],
            ],
            'required' => ['vault_id', 'first_name'],
        ],
    ];
}
```

---

### Step 3: Implement handle() Method

**Standard Flow:**

```php
public function handle(array $arguments, User $user, ConversationContext $context): MCPResult
{
    // 1. Create service adapter
    $adapter = new MonicaServiceAdapter($user, $context);

    try {
        // 2. Call Monica service
        $result = $adapter->callService(ServiceClass::class, $arguments);

        // 3. Update context (if applicable)
        if ($this->updatesContext()) {
            $context->addRecentEntity(/* ... */);
        }

        // 4. Format response
        return (new ResponseFormatter($user, $context))->format($result, $this->getSchema()['name']);

    } catch (MCPException $e) {
        // 5. Handle errors
        return MCPResult::error($e->getCode(), $e->getMessage(), $e->getData());
    }
}
```

---

### Step 4: Handle Errors

**Error Types:**

```php
try {
    $result = $adapter->callService(ServiceClass::class, $arguments);

} catch (MCPValidationException $e) {
    // Validation failed (e.g., invalid email format)
    return MCPResult::error(
        code: -32004,
        message: $e->getMessage(),
        data: ['errors' => $e->getErrors()]
    );

} catch (MCPPermissionException $e) {
    // User lacks permission
    return MCPResult::error(
        code: -32002,
        message: $e->getMessage(),
    );

} catch (MCPNotFoundException $e) {
    // Entity not found
    return MCPResult::error(
        code: -32003,
        message: $e->getMessage(),
    );

} catch (AmbiguityException $e) {
    // Multiple matches found
    return MCPResult::error(
        code: -32009,
        message: $e->getMessage(),
        data: ['candidates' => $e->getCandidates()]
    );

} catch (NoContextException $e) {
    // Context required but missing
    return MCPResult::error(
        code: -32010,
        message: $e->getMessage(),
        data: ['suggestions' => $e->getSuggestions()]
    );

} catch (MCPException $e) {
    // Generic MCP error
    return MCPResult::error(
        code: $e->getCode(),
        message: $e->getMessage(),
    );
}
```

**Error Messages Should:**

- Be actionable ("Which contact?" not "Missing contact_id")
- Include suggestions when possible
- Provide context for resolution
- Be user-friendly (will be shown to human)

---

### Step 5: Update Context

**When to Update:**

- CREATE operations: Add new entity
- UPDATE operations: Refresh entity
- READ operations: Mark as "viewed"
- SEARCH operations: Add top result

**How to Update:**

```php
// Add entity to recent stack
$context->addRecentEntity(
    type: 'contact',              // Entity type
    id: $contact->id,             // UUID
    name: $contact->name,         // Display name
    contextType: 'editing',       // viewing|editing|mentioned
    confidence: 100               // 0-100 confidence score
);

// Set active vault
$context->setActiveVault($vault->id, $vault->name);

// Log operation for undo
$context->logOperation(
    serviceClass: CreateContact::class,
    actionType: 'CREATE',
    entityType: Contact::class,
    entityId: $contact->id,
    snapshot: null,
    changes: $contact->toArray()
);
```

---

### Step 6: Format Response

**Use ResponseFormatter:**

```php
return (new ResponseFormatter($user, $context))->format($contact, 'monica_contact_create');
```

**ResponseFormatter automatically:**

- Uses ViewHelper if available
- Generates human-readable message
- Includes operation metadata
- Marks as undoable if applicable

**Manual Response:**

```php
return MCPResult::success(
    text: "Created contact: {$contact->name}",
    data: [
        'id' => $contact->id,
        'name' => $contact->name,
        'email' => $contact->emails->first()?->email,
    ],
    metadata: [
        'operation_id' => $context->getLastOperationId(),
        'undoable' => true,
    ]
);
```

---

### Step 7: Register Tool

**In ToolRegistry:**

```php
// app/MCP/Registry/ToolRegistry.php

use App\MCP\Tools\Contact\ContactCreateTool;

class ToolRegistry
{
    protected array $tools = [];

    public function __construct()
    {
        $this->register(new ContactCreateTool());
        // ... register other tools
    }

    public function register(MCPTool $tool): void
    {
        $schema = $tool->getSchema();
        $this->tools[$schema['name']] = $tool;
    }

    public function get(string $name): ?MCPTool
    {
        return $this->tools[$name] ?? null;
    }

    public function list(): array
    {
        return array_values(array_map(
            fn($tool) => $tool->getSchema(),
            $this->tools
        ));
    }
}
```

**Or use ServiceProvider:**

```php
// app/Providers/MCPServiceProvider.php

public function register(): void
{
    $this->app->singleton(ToolRegistry::class, function () {
        $registry = new ToolRegistry();

        // Register all tools
        $registry->register(new ContactCreateTool());
        $registry->register(new ContactUpdateTool());
        $registry->register(new NoteCreateTool());

        return $registry;
    });
}
```

---

## Complete Examples

### Example 1: ContactCreateTool (Simple CRUD)

**Complete Implementation with Comments:**

```php
<?php

namespace App\MCP\Tools\Contact;

use App\MCP\Contracts\MCPTool;
use App\MCP\Adapters\MonicaServiceAdapter;
use App\MCP\Formatters\ResponseFormatter;
use App\MCP\Responses\MCPResult;
use App\Domains\Contact\ManageContact\Services\CreateContact;
use App\Models\User;
use App\MCP\Context\ConversationContext;
use App\MCP\Exceptions\MCPException;

/**
 * ContactCreateTool - Creates a new contact in Monica
 *
 * Pattern: Simple CRUD
 * Complexity: Low
 * Context-Aware: No (all parameters required)
 * Undoable: Yes (via soft delete)
 */
class ContactCreateTool implements MCPTool
{
    /**
     * Define the tool schema for AI clients.
     *
     * This tells the AI:
     * - What this tool does (description)
     * - What parameters it needs (inputSchema)
     * - Which parameters are required
     */
    public function getSchema(): array
    {
        return [
            // Unique tool identifier
            'name' => 'monica_contact_create',

            // Clear description for AI
            'description' => 'Create a new contact in Monica. Use this when the user wants to add a new person to their contacts. Requires first name and vault ID.',

            // JSON Schema for parameters
            'inputSchema' => [
                'type' => 'object',
                'properties' => [
                    'vault_id' => [
                        'type' => 'string',
                        'format' => 'uuid',
                        'description' => 'Vault UUID where contact will be created. Use monica_vault_list to get available vaults if not provided by user.',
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
                    'phone' => [
                        'type' => 'string',
                        'description' => 'Phone number (optional)',
                    ],
                ],
                'required' => ['vault_id', 'first_name'],
            ],
        ];
    }

    /**
     * Execute the tool.
     *
     * Flow:
     * 1. Create service adapter (handles parameter transformation)
     * 2. Call CreateContact service
     * 3. Update conversation context
     * 4. Format and return response
     */
    public function handle(array $arguments, User $user, ConversationContext $context): MCPResult
    {
        // Step 1: Create adapter with user and context
        // Adapter will inject account_id and author_id automatically
        $adapter = new MonicaServiceAdapter($user, $context);

        try {
            // Step 2: Call Monica service
            // Adapter handles:
            // - Parameter transformation (MCP → Monica format)
            // - Auth context injection (account_id, author_id)
            // - Permission checks (via BaseService)
            // - Error mapping (Monica exceptions → MCP exceptions)
            $contact = $adapter->callService(CreateContact::class, $arguments);

            // Step 3: Update conversation context
            // Add this contact to recent entities stack with high confidence
            // This allows future context-aware operations to reference this contact
            $context->addRecentEntity(
                type: 'contact',
                id: $contact->id,
                name: $contact->name,
                contextType: 'editing',  // User just created this
                confidence: 100          // Maximum confidence
            );

            // Step 4: Format response
            // ResponseFormatter will:
            // - Use ContactShowViewHelper for data transformation
            // - Generate human-readable message
            // - Include operation metadata (operation_id, undoable flag)
            return (new ResponseFormatter($user, $context))->format(
                $contact,
                'monica_contact_create'
            );

        } catch (MCPException $e) {
            // Step 5: Handle MCP-specific errors
            // These are already formatted for AI clients
            return MCPResult::error(
                code: $e->getCode(),
                message: $e->getMessage(),
                data: $e->getData()
            );
        }
    }

    /**
     * Required OAuth scopes.
     *
     * Checked before handle() is called.
     */
    public function getRequiredScopes(): array
    {
        return ['monica:contacts:write'];
    }

    /**
     * Does this tool update conversation context?
     *
     * Yes - adds created contact to recent entities.
     */
    public function updatesContext(): bool
    {
        return true;
    }

    /**
     * Can this operation be undone?
     *
     * Yes - contact can be soft-deleted.
     */
    public function isUndoable(): bool
    {
        return true;
    }
}
```

---

### Example 2: NoteCreateTool (Context-Aware)

**Complete Implementation with Comments:**

```php
<?php

namespace App\MCP\Tools\Note;

use App\MCP\Contracts\MCPTool;
use App\MCP\Adapters\MonicaServiceAdapter;
use App\MCP\Formatters\ResponseFormatter;
use App\MCP\Responses\MCPResult;
use App\Domains\Contact\ManageNotes\Services\CreateNote;
use App\Models\User;
use App\MCP\Context\ConversationContext;
use App\MCP\Exceptions\MCPException;
use App\MCP\Exceptions\NoContextException;
use App\MCP\Exceptions\AmbiguityException;

/**
 * NoteCreateTool - Add a note to a contact
 *
 * Pattern: Context-Aware
 * Complexity: Medium
 * Context-Aware: Yes (contact_identifier optional)
 * Undoable: Yes (note can be deleted)
 *
 * Natural Language Examples:
 * - "Add a note that Emma likes dark roast coffee" (uses context)
 * - "Add note to John Doe: Remember to send birthday card" (explicit)
 */
class NoteCreateTool implements MCPTool
{
    public function getSchema(): array
    {
        return [
            'name' => 'monica_note_create',

            // Description emphasizes context-aware capability
            'description' => 'Add a note to a contact. If contact_identifier is not provided, uses the most recent contact from conversation context. Use this when user mentions adding, recording, or noting something about a person.',

            'inputSchema' => [
                'type' => 'object',
                'properties' => [
                    'contact_identifier' => [
                        'type' => 'string',
                        // Key point: This is OPTIONAL
                        'description' => 'Contact name or UUID. Optional if context is clear from conversation (e.g., user just viewed or created a contact).',
                    ],
                    'body' => [
                        'type' => 'string',
                        'minLength' => 1,
                        'description' => 'Note content (required). Can be multiple sentences.',
                    ],
                ],
                // Only body is required - contact can come from context
                'required' => ['body'],
            ],
        ];
    }

    public function handle(array $arguments, User $user, ConversationContext $context): MCPResult
    {
        $adapter = new MonicaServiceAdapter($user, $context);

        try {
            // Step 1: Check if contact_identifier is missing
            if (!isset($arguments['contact_identifier'])) {
                // Step 2: Attempt to resolve from conversation context
                $recentContact = $context->getMostRecentContact();

                // Step 3: No context available
                if (!$recentContact) {
                    // Throw exception with helpful suggestions
                    throw new NoContextException(
                        message: 'Which contact should I add this note to? Please specify the contact name or search for them first.',
                        suggestions: [
                            'Try: "Add note to Emma about coffee preference"',
                            'Or: Search for a contact first using monica_contact_search',
                            'Or: View a contact to establish context',
                        ]
                    );
                }

                // Context found! Use it
                $arguments['contact_identifier'] = $recentContact['entity_id'];

                // Log that we're using context (helpful for debugging)
                $context->logContextUsage(
                    tool: 'monica_note_create',
                    field: 'contact_identifier',
                    resolved_to: $recentContact['entity_name']
                );
            }

            // Step 4: Call service through adapter
            // Adapter will:
            // - Resolve contact_identifier (if string name, convert to UUID)
            // - Handle ambiguity (if "Emma" matches multiple contacts)
            // - Inject account_id, author_id, vault_id
            // - Validate permissions
            $note = $adapter->callService(CreateNote::class, $arguments);

            // Step 5: Update context
            // Add note to recent entities
            $context->addRecentEntity(
                type: 'note',
                id: $note->id,
                name: substr($note->body, 0, 50).'...',  // Truncate long notes
                contextType: 'editing',
                confidence: 100
            );

            // Refresh the contact in context (mentioned again)
            $context->addRecentEntity(
                type: 'contact',
                id: $note->contact_id,
                name: $note->contact->name,
                contextType: 'mentioned',
                confidence: 95  // Slightly lower confidence than direct edit
            );

            // Step 6: Format response
            return (new ResponseFormatter($user, $context))->format($note, 'monica_note_create');

        } catch (NoContextException $e) {
            // Handle missing context
            // Return error with suggestions to help user
            return MCPResult::error(
                code: -32010,
                message: $e->getMessage(),
                data: [
                    'error_type' => 'no_context',
                    'suggestions' => $e->getSuggestions(),
                ]
            );

        } catch (AmbiguityException $e) {
            // Handle ambiguous contact name
            // Example: "Emma" matches both "Emma Thompson" and "Emma Watson"
            return MCPResult::error(
                code: -32009,
                message: $e->getMessage(),
                data: [
                    'error_type' => 'ambiguous_entity',
                    'candidates' => $e->getCandidates(),
                    'suggestions' => $e->getSuggestions(),
                ]
            );

        } catch (MCPException $e) {
            // Handle other MCP errors
            return MCPResult::error($e->getCode(), $e->getMessage(), $e->getData());
        }
    }

    public function getRequiredScopes(): array
    {
        return ['monica:interactions:write'];
    }

    public function updatesContext(): bool
    {
        // Yes - adds note and refreshes contact
        return true;
    }

    public function isUndoable(): bool
    {
        // Yes - note can be deleted
        return true;
    }
}
```

---

### Example 3: ContactSearchTool (Query)

**Complete Implementation with Comments:**

```php
<?php

namespace App\MCP\Tools\Contact;

use App\MCP\Contracts\MCPTool;
use App\MCP\Responses\MCPResult;
use App\Models\Contact;
use App\Models\User;
use App\MCP\Context\ConversationContext;
use Illuminate\Support\Facades\Cache;

/**
 * ContactSearchTool - Search for contacts
 *
 * Pattern: Search/Query
 * Complexity: Medium
 * Context-Aware: Yes (adds top result to context)
 * Undoable: No (read-only)
 *
 * Features:
 * - Full-text search (Scout)
 * - Pagination support
 * - Result caching
 * - Relevance scoring
 */
class ContactSearchTool implements MCPTool
{
    public function getSchema(): array
    {
        return [
            'name' => 'monica_contact_search',
            'description' => 'Search contacts by name, email, phone, or other information. Returns paginated results sorted by relevance. Use this to find contacts before performing operations on them.',
            'inputSchema' => [
                'type' => 'object',
                'properties' => [
                    'vault_id' => [
                        'type' => 'string',
                        'format' => 'uuid',
                        'description' => 'Vault UUID to search in. Required.',
                    ],
                    'query' => [
                        'type' => 'string',
                        'minLength' => 1,
                        'description' => 'Search query. Can match name, email, phone, address, or notes. Example: "John", "john@example.com", "Seattle"',
                    ],
                    'page' => [
                        'type' => 'integer',
                        'minimum' => 1,
                        'default' => 1,
                        'description' => 'Page number for pagination (default: 1)',
                    ],
                    'per_page' => [
                        'type' => 'integer',
                        'minimum' => 1,
                        'maximum' => 100,
                        'default' => 50,
                        'description' => 'Results per page. Max 100, default 50.',
                    ],
                ],
                'required' => ['vault_id', 'query'],
            ],
        ];
    }

    public function handle(array $arguments, User $user, ConversationContext $context): MCPResult
    {
        // Step 1: Extract and validate parameters
        $vaultId = $arguments['vault_id'];
        $query = trim($arguments['query']);
        $page = max(1, $arguments['page'] ?? 1);
        $perPage = min(100, max(1, $arguments['per_page'] ?? 50));

        // Step 2: Verify vault access
        $vault = $user->vaults()->where('vaults.id', $vaultId)->first();
        if (!$vault) {
            return MCPResult::error(
                code: -32003,
                message: "Vault not found or you don't have access to it",
                data: ['vault_id' => $vaultId]
            );
        }

        // Step 3: Check cache for this query
        // Cache key includes user, vault, query, and pagination
        $cacheKey = "mcp:search:contacts:{$user->id}:{$vaultId}:{$query}:{$page}:{$perPage}";
        $cacheTtl = 300; // 5 minutes

        $result = Cache::remember($cacheKey, $cacheTtl, function () use ($query, $vaultId, $page, $perPage, $user) {
            // Step 4: Perform search
            // Uses Laravel Scout (Meilisearch/Typesense/Algolia)
            $contacts = Contact::search($query)
                ->where('vault_id', $vaultId)
                ->paginate($perPage, 'page', $page);

            // Step 5: Transform results
            $transformed = $contacts->map(function ($contact) use ($user) {
                return [
                    'id' => $contact->id,
                    'name' => $contact->name,
                    'first_name' => $contact->first_name,
                    'last_name' => $contact->last_name,
                    'email' => $contact->emails->first()?->email,
                    'phone' => $contact->phones->first()?->phone,
                    'avatar' => $contact->avatar?->url,
                    'last_updated_at' => $contact->updated_at->toISOString(),
                ];
            });

            return [
                'contacts' => $transformed,
                'pagination' => [
                    'total' => $contacts->total(),
                    'per_page' => $contacts->perPage(),
                    'current_page' => $contacts->currentPage(),
                    'last_page' => $contacts->lastPage(),
                    'has_more' => $contacts->hasMorePages(),
                ],
            ];
        });

        // Step 6: Update context with top result
        if (!empty($result['contacts']) && $page === 1) {
            $topContact = $result['contacts'][0];
            $context->addRecentEntity(
                type: 'contact',
                id: $topContact['id'],
                name: $topContact['name'],
                contextType: 'mentioned',  // From search, not direct view
                confidence: 90              // High but not maximum
            );
        }

        // Step 7: Format response
        $totalResults = $result['pagination']['total'];
        $showingCount = count($result['contacts']);

        return MCPResult::success(
            text: "Found {$totalResults} contact(s) matching '{$query}' (showing {$showingCount})",
            data: $result,
            metadata: [
                'tool_name' => 'monica_contact_search',
                'query' => $query,
                'vault_id' => $vaultId,
                'cached' => true,
                'cache_ttl' => $cacheTtl,
            ]
        );
    }

    public function getRequiredScopes(): array
    {
        return ['monica:contacts:read'];
    }

    public function updatesContext(): bool
    {
        // Yes - adds top search result to context
        return true;
    }

    public function isUndoable(): bool
    {
        // No - read-only operation
        return false;
    }
}
```

---

## Testing Patterns

### Unit Test Template

**File**: `tests/Unit/MCP/Tools/Contact/ContactCreateToolTest.php`

```php
<?php

namespace Tests\Unit\MCP\Tools\Contact;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\MCP\Tools\Contact\ContactCreateTool;
use App\MCP\Context\ConversationContext;
use App\MCP\Responses\MCPResult;
use App\Models\User;
use App\Models\Vault;
use App\Models\Contact;

class ContactCreateToolTest extends TestCase
{
    use RefreshDatabase;

    protected ContactCreateTool $tool;
    protected User $user;
    protected Vault $vault;
    protected ConversationContext $context;

    protected function setUp(): void
    {
        parent::setUp();

        // Create test user with vault
        $this->user = User::factory()->create();
        $this->vault = Vault::factory()->create([
            'account_id' => $this->user->account_id,
        ]);
        $this->vault->users()->attach($this->user, [
            'permission' => Vault::PERMISSION_EDIT,
        ]);

        // Create context
        $this->context = new ConversationContext($this->user->id);

        // Create tool instance
        $this->tool = new ContactCreateTool();
    }

    /** @test */
    public function it_returns_valid_schema(): void
    {
        $schema = $this->tool->getSchema();

        // Assert schema structure
        $this->assertArrayHasKey('name', $schema);
        $this->assertArrayHasKey('description', $schema);
        $this->assertArrayHasKey('inputSchema', $schema);

        // Assert tool name
        $this->assertEquals('monica_contact_create', $schema['name']);

        // Assert required fields
        $this->assertContains('vault_id', $schema['inputSchema']['required']);
        $this->assertContains('first_name', $schema['inputSchema']['required']);
    }

    /** @test */
    public function it_creates_contact_successfully(): void
    {
        $arguments = [
            'vault_id' => $this->vault->id,
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john@example.com',
        ];

        $result = $this->tool->handle($arguments, $this->user, $this->context);

        // Assert result is successful
        $this->assertInstanceOf(MCPResult::class, $result);
        $this->assertTrue($result->isSuccess());

        // Assert contact was created
        $this->assertDatabaseHas('contacts', [
            'vault_id' => $this->vault->id,
            'first_name' => 'John',
            'last_name' => 'Doe',
        ]);

        // Assert context was updated
        $recentEntities = $this->context->getRecentEntities();
        $this->assertCount(1, $recentEntities);
        $this->assertEquals('contact', $recentEntities[0]['entity_type']);
        $this->assertEquals('John Doe', $recentEntities[0]['entity_name']);
    }

    /** @test */
    public function it_handles_validation_errors(): void
    {
        $arguments = [
            'vault_id' => $this->vault->id,
            'first_name' => '', // Empty - should fail
        ];

        $result = $this->tool->handle($arguments, $this->user, $this->context);

        // Assert result is error
        $this->assertFalse($result->isSuccess());
        $this->assertEquals(-32004, $result->getCode()); // Validation error code
    }

    /** @test */
    public function it_handles_permission_errors(): void
    {
        // Change user permission to VIEW only
        $this->vault->users()->updateExistingPivot($this->user, [
            'permission' => Vault::PERMISSION_VIEW,
        ]);

        $arguments = [
            'vault_id' => $this->vault->id,
            'first_name' => 'John',
        ];

        $result = $this->tool->handle($arguments, $this->user, $this->context);

        // Assert result is permission error
        $this->assertFalse($result->isSuccess());
        $this->assertEquals(-32002, $result->getCode()); // Permission error code
    }

    /** @test */
    public function it_handles_vault_not_found(): void
    {
        $arguments = [
            'vault_id' => 'non-existent-uuid',
            'first_name' => 'John',
        ];

        $result = $this->tool->handle($arguments, $this->user, $this->context);

        // Assert result is not found error
        $this->assertFalse($result->isSuccess());
        $this->assertEquals(-32003, $result->getCode()); // Not found error code
    }

    /** @test */
    public function it_returns_correct_scopes(): void
    {
        $scopes = $this->tool->getRequiredScopes();

        $this->assertIsArray($scopes);
        $this->assertContains('monica:contacts:write', $scopes);
    }

    /** @test */
    public function it_indicates_context_update(): void
    {
        $this->assertTrue($this->tool->updatesContext());
    }

    /** @test */
    public function it_indicates_undoable(): void
    {
        $this->assertTrue($this->tool->isUndoable());
    }
}
```

---

### Integration Test Template

**File**: `tests/Integration/MCP/ContactWorkflowTest.php`

```php
<?php

namespace Tests\Integration\MCP;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\MCP\MCPServer;
use App\MCP\Registry\ToolRegistry;
use App\MCP\Context\ContextManager;
use App\Models\User;
use App\Models\Vault;

class ContactWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected MCPServer $server;
    protected User $user;
    protected Vault $vault;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->vault = Vault::factory()->create([
            'account_id' => $this->user->account_id,
        ]);
        $this->vault->users()->attach($this->user, [
            'permission' => Vault::PERMISSION_EDIT,
        ]);

        $this->server = new MCPServer(
            registry: app(ToolRegistry::class),
            contextManager: app(ContextManager::class),
        );

        $this->actingAs($this->user, 'api');
    }

    /** @test */
    public function it_completes_full_contact_creation_workflow(): void
    {
        // Step 1: List vaults
        $vaultListRequest = [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/call',
            'params' => [
                'name' => 'monica_vault_list',
                'arguments' => [],
            ],
        ];

        $response1 = $this->server->handle($vaultListRequest);
        $this->assertEquals('2.0', $response1['jsonrpc']);
        $this->assertArrayHasKey('result', $response1);

        // Step 2: Create contact
        $createRequest = [
            'jsonrpc' => '2.0',
            'id' => 2,
            'method' => 'tools/call',
            'params' => [
                'name' => 'monica_contact_create',
                'arguments' => [
                    'vault_id' => $this->vault->id,
                    'first_name' => 'Emma',
                    'last_name' => 'Thompson',
                    'email' => 'emma@example.com',
                ],
            ],
        ];

        $response2 = $this->server->handle($createRequest);
        $this->assertArrayHasKey('result', $response2);

        // Extract contact ID from response
        $contactId = $response2['result']['data']['id'];

        // Step 3: Verify database
        $this->assertDatabaseHas('contacts', [
            'id' => $contactId,
            'first_name' => 'Emma',
            'last_name' => 'Thompson',
        ]);

        // Step 4: Verify context
        $context = app(ContextManager::class)->getContext($this->user->id);
        $recentEntities = $context->getRecentEntities();
        $this->assertCount(1, $recentEntities);
        $this->assertEquals($contactId, $recentEntities[0]['entity_id']);

        // Step 5: Verify operation history
        $operations = $context->getOperationHistory();
        $this->assertCount(1, $operations);
        $this->assertEquals('CREATE', $operations[0]['action_type']);
    }

    /** @test */
    public function it_handles_context_aware_note_creation(): void
    {
        // Step 1: Create contact (establishes context)
        $createRequest = [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/call',
            'params' => [
                'name' => 'monica_contact_create',
                'arguments' => [
                    'vault_id' => $this->vault->id,
                    'first_name' => 'Emma',
                ],
            ],
        ];

        $response1 = $this->server->handle($createRequest);
        $contactId = $response1['result']['data']['id'];

        // Step 2: Create note WITHOUT contact_id (uses context)
        $noteRequest = [
            'jsonrpc' => '2.0',
            'id' => 2,
            'method' => 'tools/call',
            'params' => [
                'name' => 'monica_note_create',
                'arguments' => [
                    // No contact_identifier!
                    'body' => 'Likes dark roast coffee',
                ],
            ],
        ];

        $response2 = $this->server->handle($noteRequest);
        $this->assertArrayHasKey('result', $response2);

        // Step 3: Verify note was created for Emma (from context)
        $this->assertDatabaseHas('notes', [
            'contact_id' => $contactId,
            'body' => 'Likes dark roast coffee',
        ]);
    }
}
```

---

## Common Pitfalls & Solutions

### Pitfall 1: Forgetting to Update Context

**Problem:**

```php
public function handle(array $arguments, User $user, ConversationContext $context): MCPResult
{
    $contact = $adapter->callService(CreateContact::class, $arguments);

    // ❌ Forgot to update context!
    return $formatter->format($contact, 'monica_contact_create');
}
```

**Solution:**

```php
public function handle(array $arguments, User $user, ConversationContext $context): MCPResult
{
    $contact = $adapter->callService(CreateContact::class, $arguments);

    // ✅ Update context
    if ($this->updatesContext()) {
        $context->addRecentEntity('contact', $contact->id, $contact->name, 'editing', 100);
    }

    return $formatter->format($contact, 'monica_contact_create');
}
```

---

### Pitfall 2: Not Handling Ambiguity

**Problem:**

```php
// User says: "Add note to Emma"
// But there are 2 Emmas in database!
// ❌ Tool crashes or picks wrong Emma
```

**Solution:**

```php
try {
    $note = $adapter->callService(CreateNote::class, $arguments);
} catch (AmbiguityException $e) {
    // ✅ Return disambiguation error
    return MCPResult::error(
        code: -32009,
        message: "Multiple contacts match 'Emma'",
        data: [
            'candidates' => $e->getCandidates(),
            'suggestions' => [
                'Try: "Emma Thompson" (most recent)',
                'Or: "Emma Watson"',
            ],
        ]
    );
}
```

---

### Pitfall 3: Missing Permission Checks

**Problem:**

```php
// ❌ Assuming user has permission without checking
$contact = Contact::find($arguments['contact_id']);
$contact->update($arguments);
```

**Solution:**

```php
// ✅ Use adapter (handles permissions via BaseService)
$adapter = new MonicaServiceAdapter($user, $context);
$contact = $adapter->callService(UpdateContact::class, $arguments);
// BaseService will throw MCPPermissionException if unauthorized
```

---

### Pitfall 4: Poor Error Messages

**Problem:**

```php
// ❌ Technical error message
return MCPResult::error(-32004, 'Validation failed: contact_id is required');
```

**Solution:**

```php
// ✅ User-friendly, actionable message
return MCPResult::error(
    code: -32010,
    message: 'Which contact should I add this note to? Please specify the contact name.',
    data: [
        'suggestions' => [
            'Try: "Add note to Emma about coffee"',
            'Or search for a contact first',
        ],
    ]
);
```

---

### Pitfall 5: Not Caching Metadata

**Problem:**

```php
// ❌ Hitting database every time
public function handle(array $arguments, User $user, ConversationContext $context): MCPResult
{
    $vaults = $user->vaults()->get(); // Database query every call
    return MCPResult::success('...', ['vaults' => $vaults]);
}
```

**Solution:**

```php
// ✅ Cache metadata for 1 hour
public function handle(array $arguments, User $user, ConversationContext $context): MCPResult
{
    $cacheKey = "mcp:vaults:{$user->id}";
    $vaults = Cache::remember($cacheKey, 3600, function () use ($user) {
        return $user->vaults()->get();
    });
    return MCPResult::success('...', ['vaults' => $vaults]);
}
```

---

### Pitfall 6: Inefficient Database Queries

**Problem:**

```php
// ❌ N+1 query problem
$contacts = Contact::where('vault_id', $vaultId)->get();
foreach ($contacts as $contact) {
    $email = $contact->emails->first(); // N queries!
}
```

**Solution:**

```php
// ✅ Eager load relationships
$contacts = Contact::where('vault_id', $vaultId)
    ->with(['emails', 'phones', 'avatar'])
    ->get();
```

---

## Tool Registration System

### ToolRegistry Class

```php
<?php

namespace App\MCP\Registry;

use App\MCP\Contracts\MCPTool;

class ToolRegistry
{
    /**
     * Registered tools indexed by name
     *
     * @var array<string, MCPTool>
     */
    protected array $tools = [];

    /**
     * Register a tool
     *
     * @param MCPTool $tool Tool instance
     * @return void
     */
    public function register(MCPTool $tool): void
    {
        $schema = $tool->getSchema();
        $name = $schema['name'];

        if (isset($this->tools[$name])) {
            throw new \RuntimeException("Tool '{$name}' is already registered");
        }

        $this->tools[$name] = $tool;
    }

    /**
     * Get a tool by name
     *
     * @param string $name Tool name
     * @return MCPTool|null
     */
    public function get(string $name): ?MCPTool
    {
        return $this->tools[$name] ?? null;
    }

    /**
     * Check if tool exists
     *
     * @param string $name Tool name
     * @return bool
     */
    public function has(string $name): bool
    {
        return isset($this->tools[$name]);
    }

    /**
     * Get all tool schemas (for AI client discovery)
     *
     * @return array
     */
    public function list(): array
    {
        return array_values(array_map(
            fn(MCPTool $tool) => $tool->getSchema(),
            $this->tools
        ));
    }

    /**
     * Get tools by scope
     *
     * @param string $scope OAuth scope
     * @return array<MCPTool>
     */
    public function getByScope(string $scope): array
    {
        return array_filter(
            $this->tools,
            fn(MCPTool $tool) => in_array($scope, $tool->getRequiredScopes())
        );
    }

    /**
     * Get all registered tool names
     *
     * @return array<string>
     */
    public function names(): array
    {
        return array_keys($this->tools);
    }
}
```

---

### ServiceProvider Registration

```php
<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\MCP\Registry\ToolRegistry;
use App\MCP\Tools\Contact\ContactCreateTool;
use App\MCP\Tools\Contact\ContactUpdateTool;
use App\MCP\Tools\Contact\ContactDeleteTool;
use App\MCP\Tools\Contact\ContactSearchTool;
use App\MCP\Tools\Note\NoteCreateTool;
use App\MCP\Tools\Vault\VaultListTool;

class MCPServiceProvider extends ServiceProvider
{
    /**
     * Register MCP services
     */
    public function register(): void
    {
        $this->app->singleton(ToolRegistry::class, function ($app) {
            $registry = new ToolRegistry();

            // Register all tools
            // Contact tools
            $registry->register(new ContactCreateTool());
            $registry->register(new ContactUpdateTool());
            $registry->register(new ContactDeleteTool());
            $registry->register(new ContactSearchTool());

            // Note tools
            $registry->register(new NoteCreateTool());

            // Metadata tools
            $registry->register(new VaultListTool());

            // ... register all 90 tools

            return $registry;
        });
    }

    /**
     * Bootstrap MCP services
     */
    public function boot(): void
    {
        // Register MCP routes
        if ($this->app->runningInConsole()) {
            $this->commands([
                \App\Console\Commands\MCP\ListToolsCommand::class,
            ]);
        }
    }
}
```

---

## Performance Guidelines

### 1. When to Cache

**Always Cache:**

- Metadata (vaults, types, options) - 1 hour TTL
- User preferences - 30 minutes TTL
- Search results - 5 minutes TTL

**Never Cache:**

- Entity details (contacts, notes) - data changes frequently
- Search queries with filters - too many variations
- User-specific operations

**Example:**

```php
// ✅ Cache vault list (rarely changes)
$vaults = Cache::remember("mcp:vaults:{$user->id}", 3600, function () use ($user) {
    return $user->vaults()->get();
});

// ❌ Don't cache contact details (changes frequently)
$contact = Contact::find($id); // Always fresh
```

---

### 2. When to Eager Load

**Always Eager Load:**

- Relationships used in response
- Relationships used in loops

**Example:**

```php
// ✅ Eager load
$contacts = Contact::with(['emails', 'phones', 'avatar'])
    ->where('vault_id', $vaultId)
    ->get();

// ❌ N+1 problem
$contacts = Contact::where('vault_id', $vaultId)->get();
foreach ($contacts as $contact) {
    $email = $contact->emails->first(); // N queries!
}
```

---

### 3. Database Query Optimization

**Use Indexes:**

```sql
-- Required indexes for common queries
CREATE INDEX idx_contacts_vault_id ON contacts(vault_id);
CREATE INDEX idx_contacts_vault_created ON contacts(vault_id, created_at);
CREATE INDEX idx_notes_contact_id ON notes(contact_id);
```

**Use Query Scopes:**

```php
// ✅ Use scope
$contacts = Contact::inVault($vaultId)->recent()->limit(50)->get();

// ❌ Raw query
$contacts = DB::table('contacts')
    ->where('vault_id', $vaultId)
    ->orderBy('created_at', 'desc')
    ->limit(50)
    ->get();
```

---

### 4. Response Size Limits

**Guidelines:**

- Single entity: ~5KB
- List response: ~50KB (50 items × 1KB each)
- Search results: Max 100 items per page
- Bulk operations: Max 100 items per request

**Pagination:**

```php
// ✅ Paginate large results
$contacts = Contact::where('vault_id', $vaultId)
    ->paginate($perPage, ['*'], 'page', $page);

// ❌ Return all contacts (might be 10,000!)
$contacts = Contact::where('vault_id', $vaultId)->get();
```

---

## Code Generation Template

### Artisan Command

**File**: `app/Console/Commands/MCP/MakeToolCommand.php`

```php
<?php

namespace App\Console\Commands\MCP;

use Illuminate\Console\Command;
use Illuminate\Support\Str;

class MakeToolCommand extends Command
{
    protected $signature = 'make:mcp-tool {name} {--pattern=crud}';
    protected $description = 'Create a new MCP tool class';

    public function handle(): int
    {
        $name = $this->argument('name');
        $pattern = $this->option('pattern');

        // Parse name (e.g., "ContactCreate" → "Contact", "Create")
        if (!preg_match('/^([A-Z][a-z]+)([A-Z][a-z]+)Tool$/', $name, $matches)) {
            $this->error('Tool name must be in format: EntityActionTool (e.g., ContactCreateTool)');
            return 1;
        }

        $entity = $matches[1];
        $action = $matches[2];
        $toolName = "monica_".Str::snake($entity)."_".Str::snake($action);

        // Generate class
        $stub = $this->getStub($pattern);
        $content = str_replace(
            ['{{Entity}}', '{{Action}}', '{{entity}}', '{{action}}', '{{tool_name}}'],
            [$entity, $action, Str::snake($entity), Str::snake($action), $toolName],
            $stub
        );

        // Write file
        $directory = app_path("MCP/Tools/{$entity}");
        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $path = $directory."/{$name}.php";
        if (file_exists($path)) {
            $this->error("Tool already exists: {$path}");
            return 1;
        }

        file_put_contents($path, $content);
        $this->info("Tool created: {$path}");

        // Create test file
        $this->createTest($entity, $name);

        return 0;
    }

    protected function getStub(string $pattern): string
    {
        $stubPath = base_path("stubs/mcp-tool-{$pattern}.stub");
        if (!file_exists($stubPath)) {
            $this->warn("Stub not found: {$stubPath}, using default");
            $stubPath = base_path("stubs/mcp-tool-crud.stub");
        }
        return file_get_contents($stubPath);
    }

    protected function createTest(string $entity, string $name): void
    {
        $testPath = base_path("tests/Unit/MCP/Tools/{$entity}/{$name}Test.php");
        $testDir = dirname($testPath);

        if (!is_dir($testDir)) {
            mkdir($testDir, 0755, true);
        }

        $stub = file_get_contents(base_path('stubs/mcp-tool-test.stub'));
        $content = str_replace(['{{Entity}}', '{{ToolClass}}'], [$entity, $name], $stub);

        file_put_contents($testPath, $content);
        $this->info("Test created: {$testPath}");
    }
}
```

---

### Stub Template

**File**: `stubs/mcp-tool-crud.stub`

```php
<?php

namespace App\MCP\Tools\{{Entity}};

use App\MCP\Contracts\MCPTool;
use App\MCP\Adapters\MonicaServiceAdapter;
use App\MCP\Formatters\ResponseFormatter;
use App\MCP\Responses\MCPResult;
use App\Models\User;
use App\MCP\Context\ConversationContext;
use App\MCP\Exceptions\MCPException;

class {{Entity}}{{Action}}Tool implements MCPTool
{
    public function getSchema(): array
    {
        return [
            'name' => '{{tool_name}}',
            'description' => '{{Action}} a {{entity}} in Monica',
            'inputSchema' => [
                'type' => 'object',
                'properties' => [
                    'vault_id' => [
                        'type' => 'string',
                        'format' => 'uuid',
                        'description' => 'Vault UUID',
                    ],
                    // TODO: Add more properties
                ],
                'required' => ['vault_id'],
            ],
        ];
    }

    public function handle(array $arguments, User $user, ConversationContext $context): MCPResult
    {
        $adapter = new MonicaServiceAdapter($user, $context);

        try {
            // TODO: Implement service call
            $result = $adapter->callService(/* ServiceClass */::class, $arguments);

            // TODO: Update context if needed

            return (new ResponseFormatter($user, $context))->format($result, '{{tool_name}}');

        } catch (MCPException $e) {
            return MCPResult::error($e->getCode(), $e->getMessage(), $e->getData());
        }
    }

    public function getRequiredScopes(): array
    {
        return ['monica:{{entity}}s:write'];
    }

    public function updatesContext(): bool
    {
        return true;
    }

    public function isUndoable(): bool
    {
        return true;
    }
}
```

---

## Summary

### Checklist for New Tool

- [ ] Created tool class in `app/MCP/Tools/[Entity]/`
- [ ] Implemented `MCPTool` interface (5 methods)
- [ ] Defined complete JSON Schema
- [ ] Implemented handle() with error handling
- [ ] Updated context if applicable
- [ ] Used ResponseFormatter for output
- [ ] Created unit test file with 5+ tests
- [ ] Registered tool in ToolRegistry
- [ ] Added to tool documentation

### Key Takeaways

1. **Tools orchestrate, services execute** - Keep business logic in services
2. **Context is king** - Use conversation context for natural interactions
3. **Errors are conversations** - Provide actionable, friendly error messages
4. **Test everything** - Every tool needs comprehensive tests
5. **Performance matters** - Cache metadata, paginate results, optimize queries

### Next Steps

1. Review the 3 complete examples
2. Implement your first tool using a pattern
3. Write tests before implementation
4. Register and test via MCP server
5. Iterate based on AI behavior

---

**Document Status**: ✅ COMPLETE  
**Ready for**: Tool implementation  
**Covers**: All patterns, complete examples, testing, common pitfalls
