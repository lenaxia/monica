# Bulk Import & Migration Workflow Analysis

**Date:** 2026-02-08  
**Epic:** EPIC_02_MCP_SERVER  
**Scenario:** Migrating from another system with 500+ contacts

---

## Executive Summary

This analysis evaluates the Monica MCP Server's capability to handle large-scale contact migration scenarios involving 500+ contacts with complex relationships, history, and metadata. The analysis reveals **significant gaps** in bulk operation tooling and transaction management that must be addressed before this use case can be properly supported.

**Key Findings:**

- ✅ **Strong foundation:** Existing service layer supports individual CRUD operations with validation
- ❌ **Missing bulk operations:** No batch import, no transaction management across multiple operations
- ❌ **No rollback mechanism:** Partial failures leave database in inconsistent state
- ⚠️ **Limited deduplication:** No fuzzy matching or merge tools
- ⚠️ **No progress reporting:** Long-running imports have no visibility
- ⚠️ **Validation gaps:** No dry-run mode or import preview

---

## Scenario Requirements

### User Story

> "As a user migrating from another CRM system, I want to import 500+ contacts from CSV with their relationships, interaction history, and notes. The system should match existing contacts, handle errors gracefully, show progress, and allow me to rollback if something goes wrong."

### Detailed Requirements

1. **CSV Import** (500+ rows)
   - Parse CSV with flexible column mapping
   - Handle various date formats
   - Support custom fields
   - Validate data before import

2. **Deduplication & Matching**
   - Match contacts by email, phone, or name
   - Fuzzy name matching (handle typos, variations)
   - Preview matches before confirming
   - Choose merge strategy (keep existing, replace, merge fields)

3. **Relationship Import**
   - Import family relationships from CSV
   - Handle bidirectional relationships
   - Resolve contact references by name/email
   - Detect circular relationships

4. **History Preservation**
   - Import interaction history (calls, meetings, notes)
   - Preserve dates from source system
   - Maintain chronological ordering
   - Handle timezone differences

5. **Error Handling**
   - Validate all data before import
   - Report validation errors with line numbers
   - Continue on non-critical errors (with warnings)
   - Fail fast on critical errors (duplicate IDs, missing required fields)

6. **Transaction Management**
   - Atomic operations (all-or-nothing)
   - Rollback on failure
   - Checkpoint/resume for large imports
   - Idempotent operations

7. **Progress Reporting**
   - Real-time progress updates
   - Estimated time remaining
   - Current operation status
   - Summary statistics (success/failure counts)

---

## Analysis: Existing MCP Tools

### Category 1: Contact Management (10 tools proposed in EPIC)

Based on the EPIC specification (EPIC.md lines 296-307), the following tools are planned:

| Tool                                | Status  | Bulk Support        | Notes                          |
| ----------------------------------- | ------- | ------------------- | ------------------------------ |
| `monica_contact_search`             | Planned | Single query        | No batch search                |
| `monica_contact_get`                | Planned | Single contact      | No batch retrieval             |
| `monica_contact_create`             | Planned | Single create       | ❌ No bulk create              |
| `monica_contact_update`             | Planned | Single update       | ❌ No bulk update              |
| `monica_contact_information_add`    | Planned | Single field        | ❌ No bulk add                 |
| `monica_contact_information_update` | Planned | Single field        | ❌ No bulk update              |
| `monica_contact_information_delete` | Planned | Single field        | ❌ No bulk delete              |
| `monica_address_add`                | Planned | Single address      | ❌ No bulk add                 |
| `monica_address_update`             | Planned | Single address      | ❌ No bulk update              |
| `monica_relationship_create`        | Planned | Single relationship | ❌ No bulk relationship import |

**Gap Analysis:**

- All tools operate on **single entities only**
- No batch operation endpoints
- No transaction management
- Each operation is independent (no grouping)

### Category 2: Search & Deduplication

Based on EPIC.md lines 357-366 (Search & Analytics tools):

| Capability          | Status      | Notes                                    |
| ------------------- | ----------- | ---------------------------------------- |
| Exact name search   | Planned     | `monica_contact_search`                  |
| Fuzzy matching      | ❌ Missing  | No similarity scoring                    |
| Email matching      | ✅ Possible | Via search tool                          |
| Phone matching      | ✅ Possible | Via search tool                          |
| Duplicate detection | ❌ Missing  | No dedicated tool                        |
| Merge contacts      | ❌ Missing  | No merge functionality                   |
| Bulk deduplication  | ❌ Missing  | Cannot process 500+ contacts efficiently |

**Gap Analysis:**

- No fuzzy matching (critical for deduplication)
- No confidence scoring for matches
- No merge/deduplicate tools
- No bulk duplicate detection

### Category 3: Import & Export

**Current State:** No import/export tools in the proposed MCP architecture.

**Existing Monica Features (Non-MCP):**

From the codebase analysis:

- ✅ **CardDAV/vCard import**: `ImportContact` class exists (app/Domains/Contact/ManageContact/Dav/ImportContact.php)
- ✅ **Service layer**: Well-structured services for single operations
- ❌ **CSV import**: Not found in codebase
- ❌ **Bulk operations**: Not supported

**Gap Analysis:**

- No CSV import tool
- No bulk import workflow
- No import validation/preview
- No import progress tracking
- No rollback mechanism

### Category 4: Transaction & Error Handling

**Current State:**

From README-LLM.md (lines 507-526) and BaseService implementation:

- ✅ **Validation**: All services validate input via `rules()` method
- ✅ **Permissions**: All services check permissions via `permissions()` method
- ✅ **Exceptions**: Services throw exceptions on errors
- ❌ **Transactions**: No multi-service transaction support
- ❌ **Rollback**: No rollback mechanism for partial imports
- ❌ **Checkpoints**: No save points for long operations

**Gap Analysis:**

- Services are designed for **single operations**
- No orchestration layer for multi-step workflows
- No transaction coordinator
- Each service commits immediately (no deferred commits)
- No compensation/rollback logic

### Category 5: Progress Reporting

**Current State:** No progress reporting in proposed MCP tools.

**Gap Analysis:**

- No progress tracking mechanism
- No status updates during long operations
- No estimated time remaining
- No partial results reporting
- MCP protocol doesn't define progress events

---

## Missing Capabilities: Detailed Analysis

### 1. Bulk Import Tools ❌ CRITICAL

**What's Needed:**

```typescript
// Proposed MCP Tools

monica_contact_import_csv({
  vault_id: string,
  csv_data: string | file_path,
  column_mapping: {
    first_name: string,
    last_name: string,
    email: string,
    // ... more mappings
  },
  options: {
    skip_duplicates: boolean,
    update_existing: boolean,
    dry_run: boolean,
    batch_size: number
  }
}) -> {
  import_id: string,
  status: 'validating' | 'importing' | 'completed' | 'failed',
  progress: {
    total: number,
    processed: number,
    successful: number,
    failed: number,
    skipped: number
  },
  errors: Array<{
    row: number,
    field: string,
    message: string,
    severity: 'error' | 'warning'
  }>,
  preview: Array<ContactPreview>
}

monica_import_get_status({
  import_id: string
}) -> ImportStatus

monica_import_commit({
  import_id: string
}) -> Result

monica_import_rollback({
  import_id: string
}) -> Result

monica_import_preview({
  import_id: string,
  limit: number
}) -> Array<ContactPreview>
```

**Implementation Requirements:**

1. **CSV Parser**
   - Handle various CSV formats (quoted fields, different delimiters)
   - Support large files (streaming, not loading entire file into memory)
   - Validate CSV structure before processing

2. **Column Mapping**
   - Auto-detect common column names
   - Allow custom mapping configuration
   - Support computed fields (e.g., "Full Name" → first_name + last_name)

3. **Validation Pipeline**
   - Validate each row against service rules
   - Accumulate errors without stopping
   - Generate detailed error report

4. **Staging Area**
   - Store parsed data temporarily
   - Allow preview before commit
   - Support incremental processing

5. **Batch Processing**
   - Process in configurable batch sizes (e.g., 50 contacts at a time)
   - Commit per batch with transaction management
   - Track progress across batches

### 2. Deduplication & Matching Tools ❌ CRITICAL

**What's Needed:**

```typescript
monica_contact_find_duplicates({
  vault_id: string,
  algorithm: 'exact' | 'fuzzy' | 'email' | 'phone',
  threshold: number, // 0.0 - 1.0 similarity score
  fields: Array<'name' | 'email' | 'phone' | 'address'>
}) -> {
  duplicate_groups: Array<{
    contacts: Array<ContactSummary>,
    similarity_score: number,
    matching_fields: Array<string>
  }>,
  total_duplicates: number
}

monica_contact_merge({
  vault_id: string,
  primary_contact_id: string,
  duplicate_contact_ids: Array<string>,
  merge_strategy: {
    fields: 'prefer_primary' | 'prefer_duplicate' | 'merge_all',
    relationships: 'merge' | 'keep_primary',
    history: 'merge' | 'keep_primary',
    notes: 'merge' | 'keep_primary'
  }
}) -> MergedContact

monica_contact_match_external({
  vault_id: string,
  external_contact: {
    first_name: string,
    last_name: string,
    email?: string,
    phone?: string
  },
  threshold: number
}) -> Array<{
  contact: ContactSummary,
  confidence: number,
  matching_fields: Array<string>
}>
```

**Implementation Requirements:**

1. **Fuzzy Matching Algorithm**
   - Levenshtein distance for name similarity
   - Soundex/Metaphone for phonetic matching
   - Email domain matching
   - Phone number normalization

2. **Confidence Scoring**
   - Weighted scoring based on field importance
   - Adjustable threshold for matches
   - Explanation of why contacts match

3. **Merge Logic**
   - Field-level merge strategies
   - Conflict resolution rules
   - Preserve all data (no data loss)
   - Create audit trail

### 3. Transaction & Rollback Mechanism ❌ CRITICAL

**What's Needed:**

```typescript
monica_transaction_begin({
  vault_id: string,
  description: string
}) -> {
  transaction_id: string
}

monica_transaction_execute({
  transaction_id: string,
  operations: Array<{
    service: string,
    parameters: object
  }>
}) -> {
  results: Array<Result>,
  status: 'success' | 'partial' | 'failed'
}

monica_transaction_commit({
  transaction_id: string
}) -> Result

monica_transaction_rollback({
  transaction_id: string
}) -> Result

monica_transaction_checkpoint({
  transaction_id: string,
  name: string
}) -> CheckpointId

monica_transaction_restore({
  transaction_id: string,
  checkpoint_id: string
}) -> Result
```

**Implementation Requirements:**

1. **Transaction Coordinator**
   - Manage multi-service transactions
   - Track operations within transaction
   - Defer database commits until transaction.commit()
   - Use database transactions where possible

2. **Rollback Mechanism**
   - Compensation actions for each service
   - Reverse operations in correct order
   - Handle partial rollback failures
   - Log all rollback attempts

3. **Checkpoint System**
   - Save intermediate state
   - Resume from checkpoint on failure
   - Garbage collect old transactions
   - Transaction timeout/expiry

4. **Database Strategy**
   - Use Laravel database transactions
   - Handle nested transactions
   - Lock rows to prevent concurrent modifications
   - Detect and resolve deadlocks

### 4. Relationship Import ❌ HIGH PRIORITY

**What's Needed:**

```typescript
monica_relationship_import_bulk({
  vault_id: string,
  relationships: Array<{
    contact_a: string | ContactIdentifier,
    contact_b: string | ContactIdentifier,
    relationship_type: string,
    metadata?: object
  }>,
  resolution_strategy: 'by_id' | 'by_name' | 'by_email'
}) -> {
  successful: number,
  failed: number,
  errors: Array<RelationshipError>
}

monica_relationship_resolve_references({
  vault_id: string,
  identifiers: Array<string | ContactIdentifier>
}) -> {
  resolved: Map<string, ContactId>,
  unresolved: Array<string>
}
```

**Implementation Requirements:**

1. **Reference Resolution**
   - Support multiple identifier types (ID, name, email)
   - Fuzzy matching for names
   - Disambiguate when multiple matches

2. **Relationship Validation**
   - Check for circular dependencies
   - Validate relationship types exist
   - Ensure both contacts exist
   - Check for duplicates

3. **Batch Processing**
   - Process relationships after contacts imported
   - Handle relationships in correct order
   - Report unresolvable references

### 5. History & Note Import ⚠️ MEDIUM PRIORITY

**What's Needed:**

```typescript
monica_history_import_bulk({
  vault_id: string,
  history_items: Array<{
    contact_id: string,
    type: 'call' | 'note' | 'meeting' | 'life_event',
    date: string,
    content: string,
    metadata?: object
  }>
}) -> BulkImportResult

monica_note_import_bulk({
  vault_id: string,
  notes: Array<{
    contact_id: string,
    content: string,
    created_at?: string,
    author_name?: string
  }>
}) -> BulkImportResult
```

**Implementation Requirements:**

1. **Date Handling**
   - Parse various date formats
   - Handle timezone conversion
   - Preserve original timestamp
   - Sort chronologically

2. **Content Preservation**
   - Handle rich text formatting
   - Preserve line breaks and formatting
   - Import attachments (if supported)
   - Maintain author attribution

3. **Batch Processing**
   - Process in chronological order
   - Link to correct contacts
   - Handle missing contacts gracefully

### 6. Validation & Preview ⚠️ MEDIUM PRIORITY

**What's Needed:**

```typescript
monica_import_validate({
  vault_id: string,
  import_data: ImportData,
  validation_rules: ValidationConfig
}) -> {
  valid: boolean,
  errors: Array<ValidationError>,
  warnings: Array<ValidationWarning>,
  statistics: {
    total_rows: number,
    valid_rows: number,
    error_rows: number,
    warning_rows: number
  }
}

monica_import_dry_run({
  vault_id: string,
  import_data: ImportData
}) -> {
  preview: Array<ContactPreview>,
  duplicates: Array<DuplicateMatch>,
  issues: Array<Issue>,
  estimated_duration: number
}
```

**Implementation Requirements:**

1. **Validation Engine**
   - Run all service validation rules
   - Check permissions
   - Validate foreign keys (gender_id, pronoun_id, etc.)
   - Detect data quality issues

2. **Dry Run Mode**
   - Simulate entire import
   - Don't commit to database
   - Generate preview
   - Estimate time/resources

3. **Error Reporting**
   - Clear, actionable error messages
   - Row/column context
   - Suggested fixes
   - Severity levels (error/warning/info)

### 7. Progress & Status Reporting ❌ CRITICAL

**What's Needed:**

```typescript
monica_import_subscribe_progress({
  import_id: string
}) -> ProgressStream

// Progress events
{
  type: 'progress_update',
  import_id: string,
  timestamp: string,
  phase: 'parsing' | 'validating' | 'importing' | 'finalizing',
  progress: {
    current: number,
    total: number,
    percentage: number
  },
  current_operation: string,
  estimated_time_remaining: number,
  statistics: {
    successful: number,
    failed: number,
    skipped: number
  }
}
```

**Implementation Requirements:**

1. **Progress Tracking**
   - Track phase and percentage complete
   - Estimate time remaining
   - Report current operation
   - Update in real-time

2. **Event System**
   - Publish progress events
   - Support streaming/polling
   - Handle disconnects gracefully
   - Store progress state

3. **Status Dashboard**
   - Visual progress indicator
   - Operation details
   - Error summary
   - Cancellation option

---

## Transaction & Rollback Architecture

### Current State: No Transaction Support

**Problem:** Each MCP tool calls a single Monica service, which immediately commits to the database. There's no way to group operations or rollback if something fails midway through an import.

**Example of Current Behavior:**

```
1. Create Contact A ✅ (committed)
2. Create Contact B ✅ (committed)
3. Create Relationship A-B ❌ (fails - invalid relationship type)

Result: Contacts A and B exist but relationship missing → inconsistent state
```

### Proposed Architecture: Transaction Coordinator

```
┌─────────────────────────────────────────────────────────────┐
│                     MCP Server Layer                         │
│                                                              │
│  ┌────────────────────────────────────────────────────┐    │
│  │         Transaction Coordinator                     │    │
│  │                                                      │    │
│  │  • Begin transaction                                │    │
│  │  • Queue operations                                 │    │
│  │  • Execute in order                                 │    │
│  │  • Rollback on error                               │    │
│  │  • Commit on success                               │    │
│  └────────────────────────────────────────────────────┘    │
│                          │                                   │
│                          ▼                                   │
│  ┌────────────────────────────────────────────────────┐    │
│  │         Operation Queue                             │    │
│  │                                                      │    │
│  │  [CreateContact] → [AddEmail] → [CreateRelation]   │    │
│  └────────────────────────────────────────────────────┘    │
│                          │                                   │
└──────────────────────────┼───────────────────────────────────┘
                           ▼
┌─────────────────────────────────────────────────────────────┐
│                  Monica Service Layer                        │
│                                                              │
│  ┌────────────────────────────────────────────────────┐    │
│  │         Laravel Database Transaction                │    │
│  │                                                      │    │
│  │  DB::transaction(function() {                      │    │
│  │    // Execute all operations                        │    │
│  │    // Rollback on exception                         │    │
│  │  });                                                │    │
│  └────────────────────────────────────────────────────┘    │
└─────────────────────────────────────────────────────────────┘
```

### Implementation Strategy

**Option 1: Laravel Database Transactions (Recommended for MVP)**

```php
// In MCP Server Transaction Coordinator

class TransactionCoordinator
{
    private array $operations = [];
    private ?string $transactionId = null;

    public function begin(string $vaultId, string $description): string
    {
        $this->transactionId = Str::uuid();
        $this->operations = [];

        // Store transaction metadata
        TransactionLog::create([
            'id' => $this->transactionId,
            'vault_id' => $vaultId,
            'description' => $description,
            'status' => 'pending',
            'started_at' => now(),
        ]);

        return $this->transactionId;
    }

    public function addOperation(string $service, array $params): void
    {
        $this->operations[] = [
            'service' => $service,
            'params' => $params,
        ];
    }

    public function execute(): array
    {
        $results = [];

        try {
            DB::transaction(function () use (&$results) {
                foreach ($this->operations as $operation) {
                    $serviceClass = $operation['service'];
                    $service = new $serviceClass();
                    $results[] = $service->execute($operation['params']);
                }
            });

            // Update transaction log
            $this->updateTransactionStatus('completed');

            return ['status' => 'success', 'results' => $results];

        } catch (\Exception $e) {
            // Transaction automatically rolled back by Laravel
            $this->updateTransactionStatus('failed', $e->getMessage());

            return ['status' => 'failed', 'error' => $e->getMessage()];
        }
    }

    public function rollback(): void
    {
        // Laravel handles rollback automatically on exception
        // This method would be for manual rollback

        $this->updateTransactionStatus('rolled_back');
    }

    private function updateTransactionStatus(string $status, ?string $error = null): void
    {
        TransactionLog::where('id', $this->transactionId)->update([
            'status' => $status,
            'error_message' => $error,
            'completed_at' => now(),
        ]);
    }
}
```

**Option 2: Compensation-Based Rollback (For Complex Cases)**

For operations that can't be wrapped in a database transaction (e.g., external API calls, file operations):

```php
class CompensatingTransactionCoordinator
{
    private array $executedOperations = [];
    private array $compensations = [];

    public function execute(): array
    {
        try {
            foreach ($this->operations as $operation) {
                $result = $this->executeOperation($operation);
                $this->executedOperations[] = [
                    'operation' => $operation,
                    'result' => $result,
                ];

                // Register compensation (undo) action
                $this->compensations[] = $this->getCompensation($operation, $result);
            }

            return ['status' => 'success'];

        } catch (\Exception $e) {
            // Execute compensations in reverse order
            $this->compensate();

            return ['status' => 'failed', 'error' => $e->getMessage()];
        }
    }

    private function compensate(): void
    {
        foreach (array_reverse($this->compensations) as $compensation) {
            try {
                $compensation();
            } catch (\Exception $e) {
                // Log compensation failure but continue
                Log::error("Compensation failed: " . $e->getMessage());
            }
        }
    }

    private function getCompensation(array $operation, $result): callable
    {
        // Return undo function for each operation type

        if ($operation['service'] === CreateContact::class) {
            return function () use ($result) {
                (new DestroyContact())->execute([
                    'contact_id' => $result->id,
                    // ... other params
                ]);
            };
        }

        // ... more compensation handlers
    }
}
```

**Option 3: Checkpoint-Based (For Long-Running Imports)**

```php
class CheckpointTransactionCoordinator
{
    private string $transactionId;
    private array $checkpoints = [];

    public function checkpoint(string $name): void
    {
        $this->checkpoints[$name] = [
            'operations_count' => count($this->executedOperations),
            'timestamp' => now(),
        ];

        // Save checkpoint to database
        TransactionCheckpoint::create([
            'transaction_id' => $this->transactionId,
            'name' => $name,
            'operations_count' => count($this->executedOperations),
            'state' => serialize($this->executedOperations),
        ]);
    }

    public function restore(string $checkpointName): void
    {
        $checkpoint = TransactionCheckpoint::where([
            'transaction_id' => $this->transactionId,
            'name' => $checkpointName,
        ])->firstOrFail();

        // Restore state
        $this->executedOperations = unserialize($checkpoint->state);

        // Rollback operations after checkpoint
        $operationsToUndo = array_slice(
            $this->executedOperations,
            $checkpoint->operations_count
        );

        foreach (array_reverse($operationsToUndo) as $operation) {
            $this->compensateOperation($operation);
        }
    }
}
```

---

## Validation & Error Handling Strategy

### Current State

**Strengths:**

- ✅ Each service validates input via `rules()` method
- ✅ Laravel validation provides clear error messages
- ✅ Permission system prevents unauthorized operations
- ✅ Exceptions bubble up to controller level

**Weaknesses:**

- ❌ Validation happens per-operation (can't pre-validate bulk import)
- ❌ No way to validate without executing
- ❌ No error aggregation across multiple operations
- ❌ No severity levels (all errors are fatal)

### Proposed Multi-Phase Validation

```
Phase 1: Structural Validation
├─ CSV format valid?
├─ Required columns present?
└─ Data types correct?

Phase 2: Business Rule Validation
├─ All referenced IDs exist?
├─ Foreign key constraints satisfied?
├─ Unique constraints respected?
└─ Permissions valid?

Phase 3: Data Quality Validation
├─ Duplicate detection
├─ Incomplete records
├─ Suspicious patterns
└─ Best practice violations

Phase 4: Execution
├─ Atomic commit
├─ Error handling
└─ Rollback on failure
```

### Error Classification System

```typescript
enum ErrorSeverity {
  BLOCKING = 'blocking',      // Must fix before import
  ERROR = 'error',            // Row will be skipped
  WARNING = 'warning',        // Imported with issue
  INFO = 'info'               // FYI, no action needed
}

interface ValidationError {
  severity: ErrorSeverity;
  row_number: number;
  column: string;
  value: any;
  message: string;
  suggestion?: string;
  code: string;
}

// Examples:

{
  severity: 'blocking',
  row_number: null,
  column: 'email',
  message: 'Required column "email" is missing from CSV',
  code: 'MISSING_REQUIRED_COLUMN'
}

{
  severity: 'error',
  row_number: 42,
  column: 'email',
  value: 'not-an-email',
  message: 'Invalid email format',
  suggestion: 'Use format: user@example.com',
  code: 'INVALID_EMAIL_FORMAT'
}

{
  severity: 'warning',
  row_number: 100,
  column: 'phone',
  value: '123',
  message: 'Phone number appears incomplete',
  suggestion: 'Verify phone number is complete',
  code: 'SUSPICIOUS_PHONE_NUMBER'
}

{
  severity: 'info',
  row_number: 200,
  column: 'name',
  value: 'John Doe',
  message: 'Possible duplicate found: Similar contact already exists',
  suggestion: 'Review duplicates before importing',
  code: 'POSSIBLE_DUPLICATE'
}
```

### Error Handling Strategies

**1. Fail Fast (Recommended for Small Imports < 50 contacts)**

```
Stop on first error
├─ Validate all rows
├─ Report first error
└─ Do not import anything
```

**2. Continue on Error (Recommended for Large Imports > 100 contacts)**

```
Continue processing despite errors
├─ Validate all rows
├─ Collect all errors
├─ Import only valid rows
└─ Report summary
```

**3. Interactive Mode (For Ambiguous Cases)**

```
Prompt user for decisions
├─ Detect duplicates
├─ Ask: merge or skip?
├─ Detect missing data
└─ Ask: use default or skip?
```

---

## Progress Reporting Architecture

### Challenge: MCP Protocol Limitations

The Model Context Protocol (MCP) is **request-response based**. It doesn't have built-in support for streaming updates or progress events.

### Proposed Solutions

**Option 1: Polling-Based Progress (Simple, Works Now)**

```typescript
// MCP Tool: Start Import (returns immediately)
monica_import_start({
  vault_id: string,
  csv_data: string
}) -> {
  import_id: string,
  status: 'started'
}

// MCP Tool: Check Progress (called repeatedly)
monica_import_get_progress({
  import_id: string
}) -> {
  status: 'validating' | 'importing' | 'completed' | 'failed',
  progress: {
    current: 150,
    total: 500,
    percentage: 30
  },
  current_phase: 'Creating contacts',
  estimated_time_remaining: 45, // seconds
  statistics: {
    successful: 140,
    failed: 5,
    skipped: 5
  },
  latest_errors: Array<ValidationError>
}

// AI Assistant polls every 2-3 seconds and updates user
```

**Implementation:**

```php
// Store progress in Redis or database

class ImportProgress
{
    private string $importId;

    public function update(array $progress): void
    {
        Cache::put(
            "import:{$this->importId}:progress",
            $progress,
            now()->addHours(24)
        );
    }

    public function get(): ?array
    {
        return Cache::get("import:{$this->importId}:progress");
    }

    public function increment(string $key, int $amount = 1): void
    {
        $progress = $this->get() ?? [];
        $progress[$key] = ($progress[$key] ?? 0) + $amount;
        $this->update($progress);
    }
}

// In import service

class BulkImportContacts
{
    private ImportProgress $progress;

    public function execute(array $data): array
    {
        $this->progress->update([
            'status' => 'validating',
            'total' => count($data['contacts']),
            'current' => 0,
        ]);

        foreach ($data['contacts'] as $index => $contact) {
            try {
                $this->createContact($contact);
                $this->progress->increment('successful');
            } catch (\Exception $e) {
                $this->progress->increment('failed');
            }

            $this->progress->increment('current');
        }

        $this->progress->update(['status' => 'completed']);
    }
}
```

**Option 2: Background Job + Polling (Better for Long Operations)**

```php
// Controller dispatches background job

public function import(Request $request)
{
    $importId = Str::uuid();

    BulkImportJob::dispatch([
        'import_id' => $importId,
        'vault_id' => $request->vault_id,
        'csv_data' => $request->csv_data,
    ]);

    return response()->json([
        'import_id' => $importId,
        'status' => 'queued',
    ]);
}

// Job runs in background

class BulkImportJob implements ShouldQueue
{
    public function handle()
    {
        $progress = new ImportProgress($this->data['import_id']);

        // Execute import with progress updates
        (new BulkImportContacts($progress))->execute($this->data);
    }
}
```

**Option 3: Server-Sent Events (SSE) - Future Enhancement**

If MCP adds streaming support in the future:

```typescript
// Stream progress events
monica_import_stream({
  import_id: string
}) -> Stream<ProgressEvent>

// Events:
{
  type: 'progress',
  percentage: 45,
  message: 'Creating contact 225 of 500'
}

{
  type: 'error',
  row: 130,
  message: 'Invalid email format'
}

{
  type: 'completed',
  summary: {...}
}
```

---

## Recommended Implementation Roadmap

### Phase 1: Foundation (Weeks 1-3)

**Goal:** Enable basic bulk import with validation

**Deliverables:**

1. ✅ **CSV Parser Service**
   - Parse CSV files
   - Flexible column mapping
   - Validation

2. ✅ **Validation Engine**
   - Pre-validate before import
   - Error classification
   - Error reporting

3. ✅ **Basic Bulk Import Tool**

   ```typescript
   monica_contact_import_bulk({
     vault_id: string,
     contacts: Array<ContactData>,
     options: ImportOptions,
   });
   ```

4. ✅ **Dry Run Mode**
   ```typescript
   monica_import_validate({
     vault_id: string,
     contacts: Array<ContactData>,
   });
   ```

**Estimated Effort:** 2-3 weeks  
**Priority:** CRITICAL

---

### Phase 2: Transaction Support (Weeks 4-5)

**Goal:** Add rollback capability

**Deliverables:**

1. ✅ **Transaction Coordinator**
   - Begin/commit/rollback
   - Operation queueing
   - Database transaction wrapper

2. ✅ **Transaction MCP Tools**

   ```typescript
   monica_transaction_begin();
   monica_transaction_add_operation();
   monica_transaction_commit();
   monica_transaction_rollback();
   ```

3. ✅ **Compensation Logic**
   - Undo operations
   - Reverse order execution

**Estimated Effort:** 1-2 weeks  
**Priority:** CRITICAL

---

### Phase 3: Deduplication (Weeks 6-7)

**Goal:** Match and merge existing contacts

**Deliverables:**

1. ✅ **Fuzzy Matching Service**
   - Name similarity scoring
   - Email/phone matching
   - Confidence scoring

2. ✅ **Duplicate Detection Tool**

   ```typescript
   monica_contact_find_duplicates();
   ```

3. ✅ **Contact Merge Tool**

   ```typescript
   monica_contact_merge();
   ```

4. ✅ **Import with Deduplication**
   - Match before import
   - User confirmation workflow
   - Auto-merge or skip

**Estimated Effort:** 2 weeks  
**Priority:** HIGH

---

### Phase 4: Progress Reporting (Week 8)

**Goal:** Real-time visibility into import status

**Deliverables:**

1. ✅ **Progress Tracking Service**
   - Store progress state
   - Update in real-time

2. ✅ **Progress MCP Tools**

   ```typescript
   monica_import_get_progress();
   monica_import_get_status();
   ```

3. ✅ **Background Job Support**
   - Queue long-running imports
   - Poll for completion

**Estimated Effort:** 1 week  
**Priority:** MEDIUM

---

### Phase 5: Relationship Import (Weeks 9-10)

**Goal:** Import family/friend relationships

**Deliverables:**

1. ✅ **Reference Resolution Service**
   - Resolve contact by name/email
   - Fuzzy matching

2. ✅ **Relationship Import Tool**

   ```typescript
   monica_relationship_import_bulk();
   ```

3. ✅ **Circular Dependency Detection**
   - Validate relationship graph
   - Prevent invalid relationships

**Estimated Effort:** 1-2 weeks  
**Priority:** MEDIUM

---

### Phase 6: History Import (Weeks 11-12)

**Goal:** Import interaction history and notes

**Deliverables:**

1. ✅ **History Import Tool**

   ```typescript
   monica_history_import_bulk();
   ```

2. ✅ **Note Import Tool**

   ```typescript
   monica_note_import_bulk();
   ```

3. ✅ **Date Preservation**
   - Parse various date formats
   - Preserve original timestamps

**Estimated Effort:** 1-2 weeks  
**Priority:** LOW

---

### Phase 7: Polish & Testing (Weeks 13-14)

**Goal:** Production-ready quality

**Deliverables:**

1. ✅ **Comprehensive Testing**
   - Unit tests for all services
   - Integration tests for workflows
   - Performance testing (1000+ contacts)

2. ✅ **Documentation**
   - User guide for imports
   - API reference
   - Troubleshooting guide

3. ✅ **Error Messages**
   - Clear, actionable messages
   - Helpful suggestions
   - Links to documentation

4. ✅ **Performance Optimization**
   - Batch size tuning
   - Memory optimization
   - Query optimization

**Estimated Effort:** 2 weeks  
**Priority:** MEDIUM

---

## Total Timeline: 13-14 Weeks

**Critical Path:**

- Phase 1 (Foundation) → Phase 2 (Transactions) → Phase 3 (Deduplication)

**Can be Parallelized:**

- Phase 4 (Progress) can start after Phase 1
- Phase 5 (Relationships) can start after Phase 3
- Phase 6 (History) can start after Phase 1

**Minimum Viable Import:**

- Phase 1 + Phase 2 = 4-5 weeks
- Supports: Basic bulk import with validation and rollback
- Missing: Deduplication, relationships, history

**Full-Featured Import:**

- All phases = 13-14 weeks
- Supports: Complete migration workflow

---

## Risk Assessment

### Technical Risks

| Risk                                          | Probability | Impact | Mitigation                                             |
| --------------------------------------------- | ----------- | ------ | ------------------------------------------------------ |
| **Database deadlocks** during bulk operations | Medium      | High   | Use queue workers, batch processing, row-level locking |
| **Memory exhaustion** with 500+ contacts      | Medium      | High   | Streaming CSV parser, process in batches               |
| **Transaction timeout** for long imports      | High        | High   | Use background jobs, checkpoint system                 |
| **Duplicate detection accuracy**              | Medium      | Medium | Adjustable threshold, manual review option             |
| **Foreign key constraint failures**           | Low         | Medium | Pre-validate all references, detailed error messages   |
| **Race conditions** in progress tracking      | Low         | Low    | Use atomic operations (Redis INCR, database locks)     |

### User Experience Risks

| Risk                               | Probability | Impact | Mitigation                                               |
| ---------------------------------- | ----------- | ------ | -------------------------------------------------------- |
| **User imports invalid data**      | High        | High   | Dry run mode, clear validation errors                    |
| **User doesn't understand errors** | High        | Medium | Plain language messages, suggestions, examples           |
| **Import takes too long**          | Medium      | High   | Background jobs, progress reporting, email notification  |
| **User loses progress**            | Low         | High   | Checkpoints, resume capability                           |
| **Merging deletes wanted data**    | Low         | High   | Preview before merge, undo option, backup recommendation |

### Data Integrity Risks

| Risk                                         | Probability | Impact   | Mitigation                                     |
| -------------------------------------------- | ----------- | -------- | ---------------------------------------------- |
| **Partial import** leaves inconsistent state | High        | Critical | Transaction support, rollback mechanism        |
| **Duplicate contacts** created               | Medium      | Medium   | Fuzzy matching, duplicate detection            |
| **Wrong contact merged**                     | Low         | Critical | Confidence scoring, manual confirmation        |
| **Historical data** corrupted                | Low         | High     | Validate dates, preserve metadata, audit trail |
| **Relationships** pointing to wrong contacts | Medium      | High     | Reference validation, review step              |

---

## Success Criteria

### Functional Requirements ✅

- [ ] Import 500+ contacts from CSV
- [ ] Validate all data before import
- [ ] Match existing contacts (fuzzy)
- [ ] Merge duplicates with user confirmation
- [ ] Import relationships between contacts
- [ ] Import interaction history with dates
- [ ] Rollback on failure
- [ ] Resume from checkpoint
- [ ] Real-time progress updates
- [ ] Detailed error reporting

### Non-Functional Requirements ✅

- [ ] **Performance**: Import 500 contacts in < 5 minutes
- [ ] **Memory**: Use < 256MB RAM during import
- [ ] **Reliability**: 99% success rate for valid data
- [ ] **Accuracy**: 95%+ duplicate detection accuracy
- [ ] **Usability**: Clear error messages, actionable suggestions
- [ ] **Security**: All imports respect vault permissions
- [ ] **Auditability**: Full import log with timestamp and user

### User Experience Goals ✅

- [ ] User can preview import before committing
- [ ] User can fix errors and retry
- [ ] User receives clear progress updates
- [ ] User can cancel long-running import
- [ ] User can review duplicates before merge
- [ ] User can undo recent import (within 24 hours)

---

## Conclusion

### Current State Summary

The Monica MCP Server **currently does NOT support bulk import/migration workflows**. All proposed tools in EPIC_02 are designed for single-entity operations.

**Gaps:**

- ❌ No bulk import tools
- ❌ No transaction/rollback mechanism
- ❌ No deduplication tools
- ❌ No progress reporting
- ❌ No validation preview
- ❌ No relationship import
- ❌ No history import

### Required Work

To support the 500+ contact migration scenario, **approximately 13-14 weeks of development** is needed across 7 phases:

1. **Foundation** (3 weeks) - CSV parsing, validation, basic bulk import
2. **Transactions** (2 weeks) - Rollback capability
3. **Deduplication** (2 weeks) - Fuzzy matching, merge tools
4. **Progress** (1 week) - Real-time status updates
5. **Relationships** (2 weeks) - Import relationships
6. **History** (2 weeks) - Import notes/calls/events
7. **Polish** (2 weeks) - Testing, documentation, optimization

**Minimum viable:** Phases 1+2 = 5 weeks  
**Full-featured:** All phases = 14 weeks

### Strategic Recommendation

**Option A: Defer Bulk Import (Recommended for MVP)**

Focus on core CRUD tools first (Phase 1 of EPIC_02). Add bulk import in Phase 2+ based on user demand.

**Pros:**

- Faster to market with core features
- Validate MCP approach before investing heavily
- Learn from user feedback

**Cons:**

- Users migrating from other systems face friction
- Manual data entry required initially

---

**Option B: Prioritize Bulk Import (Recommended for Migration-Heavy Users)**

Build bulk import tools before other MCP features.

**Pros:**

- Enables seamless migration from other CRMs
- Differentiation: many competitors lack good import tools
- One-time effort benefits all future users

**Cons:**

- Delays other MCP features
- Complex to build and test

---

**Option C: Hybrid Approach (Recommended)**

Build Phase 1 (Foundation) + Phase 2 (Transactions) during EPIC_02 Phase 1, leaving advanced features (dedup, relationships, history) for later.

**Pros:**

- Basic bulk import available early
- Rollback prevents data corruption
- Can iterate based on feedback

**Cons:**

- Users must handle deduplication manually initially
- Relationships/history require separate import

---

### Next Steps

1. **Decide on strategy:** Defer, Prioritize, or Hybrid?
2. **If proceeding:** Start with Phase 1 (Foundation)
   - Build CSV parser service
   - Build validation engine
   - Build `monica_contact_import_bulk` tool
   - Build `monica_import_validate` tool
3. **Create user stories** for bulk import workflow
4. **Design database schema** for import tracking
5. **Prototype transaction coordinator**

---

**Document Status:** Draft for Review  
**Created:** 2026-02-08  
**Next Review:** TBD  
**Related:** EPIC_02_MCP_SERVER/EPIC.md
