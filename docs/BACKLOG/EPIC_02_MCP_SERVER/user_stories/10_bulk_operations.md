# Bulk Operations User Stories

**Category**: Bulk Operations  
**Phase**: 2 (Advanced Features)  
**Priority**: High (productivity multiplier)  
**Story Count**: 6 stories

---

## Overview

Bulk operations enable users to perform actions on multiple entities at once, dramatically improving productivity for power users and those with large contact lists. These operations require transaction support, progress tracking, and robust error handling.

---

## Stories

### [BULK-001] Bulk Contact Creation

**Phase**: 2  
**Priority**: High  
**Effort**: L

**User Story**:
As a user  
I want to import multiple contacts at once  
So that I can quickly populate Monica from other systems

**Acceptance Criteria**:

- [ ] Accept array of contact data (up to 100 at a time)
- [ ] Validate all contacts before creating any
- [ ] Create all contacts in single transaction
- [ ] Rollback all if any fail (atomic operation)
- [ ] Progress reporting during creation
- [ ] Duplicate detection before creation
- [ ] Return list of created contacts + errors
- [ ] Performance: <5 seconds for 100 contacts

**Related Tools**: `monica_contact_create_batch`

**Example Conversations**:

```
User: "Import these contacts from the conference:
       - Emma Thompson, emma@stripe.com, PM at Stripe
       - John Smith, john@google.com, Engineer at Google
       - Sarah Miller, sarah@meta.com, Designer at Meta"

AI: "Checking for duplicates... None found.
     Creating 3 contacts...
     ✓ Emma Thompson
     ✓ John Smith
     ✓ Sarah Miller

     Successfully imported 3 contacts to your Personal vault"
```

**Request Format**:

```json
{
  "tool": "monica_contact_create_batch",
  "params": {
    "vault_id": "uuid",
    "contacts": [
      {
        "first_name": "Emma",
        "last_name": "Thompson",
        "email": "emma@stripe.com",
        "job_title": "PM",
        "company": "Stripe"
      },
      {
        "first_name": "John",
        "last_name": "Smith",
        "email": "john@google.com",
        "job_title": "Engineer",
        "company": "Google"
      }
    ]
  }
}
```

**Response Format**:

```json
{
  "success": true,
  "summary": {
    "total": 3,
    "created": 3,
    "failed": 0,
    "duplicates_skipped": 0
  },
  "created": [
    {
      "id": "uuid-1",
      "name": "Emma Thompson",
      "email": "emma@stripe.com"
    }
  ],
  "errors": [],
  "duration_ms": 2341
}
```

**Technical Implementation**:

```php
class CreateContactBatch extends BaseService
{
    public function execute(array $data): array
    {
        // 1. Validate ALL contacts first (fail fast)
        foreach ($data['contacts'] as $contactData) {
            $this->validateContactData($contactData);
        }

        // 2. Check for duplicates
        $duplicates = $this->detectDuplicates($data['contacts']);
        if (!$data['allow_duplicates'] && $duplicates) {
            throw new DuplicateContactsException($duplicates);
        }

        // 3. Single transaction for all creates
        return DB::transaction(function () use ($data) {
            $created = [];
            foreach ($data['contacts'] as $contactData) {
                $created[] = (new CreateContact())->execute([
                    'account_id' => $data['account_id'],
                    'vault_id' => $data['vault_id'],
                    'author_id' => $data['author_id'],
                    ...$contactData
                ]);
            }

            // 4. Bulk Scout indexing (one API call)
            Contact::whereIn('id', array_column($created, 'id'))
                ->searchable();

            return $created;
        });
    }
}
```

**Dependencies**: CM-001 (single contact creation)

**Notes**:

- Batch size limit: 100 contacts (prevent memory issues)
- All-or-nothing transaction (atomicity)
- Bulk Scout indexing for performance
- Duplicate detection uses fuzzy matching

---

### [BULK-002] CSV Contact Import

**Phase**: 2  
**Priority**: High  
**Effort**: XL

**User Story**:
As a user  
I want to import contacts from a CSV file  
So that I can migrate from other contact management systems

**Acceptance Criteria**:

- [ ] Parse CSV file (up to 1000 rows)
- [ ] Auto-detect column headers
- [ ] Map columns to Monica fields
- [ ] Validate all rows before import
- [ ] Show preview before committing
- [ ] Duplicate detection with merge options
- [ ] Progress tracking with percentage
- [ ] Detailed error reporting per row
- [ ] Rollback on critical errors
- [ ] Generate import summary report

**Related Tools**: `monica_contact_import_csv`

**Example Conversation**:

```
User: "Import contacts from conference_attendees.csv"

AI: "Analyzing CSV... Found 127 contacts.
     Detected columns: First Name, Last Name, Email, Company

     Preview (first 3):
     1. Emma Thompson | emma@stripe.com | Stripe
     2. John Smith | john@google.com | Google
     3. Sarah Miller | sarah@meta.com | Meta

     Found 5 potential duplicates. How should I handle them?
     1. Skip duplicates
     2. Update existing contacts
     3. Create anyway (allow duplicates)"

User: "Skip duplicates"

AI: "Importing 122 contacts (5 skipped as duplicates)...
     Progress: [████████░░] 80% (98/122)

     Import complete!
     - Successfully imported: 120 contacts
     - Skipped (duplicates): 5 contacts
     - Failed: 2 contacts (invalid email format)

     Would you like to see the failed rows?"
```

**CSV Format Support**:

```csv
First Name,Last Name,Email,Phone,Company,Job Title,Address
Emma,Thompson,emma@stripe.com,555-1234,Stripe,PM,"123 Main St, Seattle"
John,Smith,john@google.com,555-5678,Google,Engineer,"456 Oak Ave, SF"
```

**Mapping Flexibility**:

- Auto-detect standard column names
- Allow custom mappings
- Support multiple email/phone columns
- Handle empty fields gracefully

**Technical Implementation**:

```php
class ImportContactsFromCSV extends BaseService
{
    public function execute(array $data): array
    {
        // 1. Parse CSV
        $rows = $this->parseCSV($data['file_path']);

        // 2. Auto-detect or use provided column mapping
        $mapping = $data['column_mapping'] ?? $this->detectMapping($rows[0]);

        // 3. Validate all rows
        $validRows = [];
        $errors = [];
        foreach ($rows as $index => $row) {
            try {
                $validated = $this->validateRow($row, $mapping);
                $validRows[] = $validated;
            } catch (ValidationException $e) {
                $errors[] = ['row' => $index + 1, 'errors' => $e->errors()];
            }
        }

        // 4. Duplicate detection
        $duplicates = $this->detectDuplicatesInBatch($validRows);

        // 5. Process based on duplicate strategy
        $toImport = $this->applyDuplicateStrategy(
            $validRows,
            $duplicates,
            $data['duplicate_strategy']
        );

        // 6. Batch create with progress tracking
        return $this->batchCreate($toImport, function($progress) {
            broadcast(new ImportProgressEvent($progress));
        });
    }
}
```

**Dependencies**: BULK-001, CM-003 (duplicate detection)

**Notes**:

- Stream large files (don't load all into memory)
- Progress events for real-time updates
- Generate downloadable error report
- Support common CSV formats (Excel, Google Sheets)

---

### [BULK-003] Batch Call Logging

**Phase**: 2  
**Priority**: High  
**Effort**: M

**User Story**:
As a user  
I want to log calls with multiple people at once  
So that I can quickly record group meetings or events

**Acceptance Criteria**:

- [ ] Accept array of call data (up to 50)
- [ ] Resolve all contact identifiers first
- [ ] Validate all before creating any
- [ ] Create all calls in single transaction
- [ ] Support different durations per contact
- [ ] Handle ambiguous contact names
- [ ] Return created call records
- [ ] Performance: <2 seconds for 20 calls

**Related Tools**: `monica_call_log_batch`

**Example Conversations**:

```
User: "Log a 30-minute team meeting with Emma, John, Sarah, and Mike"

AI: "Resolving contacts... Found all 4.
     Logging calls...
     ✓ Emma Thompson (30 min)
     ✓ John Smith (30 min)
     ✓ Sarah Miller (30 min)
     ✓ Mike Johnson (30 min)

     Logged 4 calls: 30-minute team meeting on February 8, 2026"

---

User: "I called Mom (20 min), Dad (15 min), and Sarah (30 min) today"

AI: "Logging 3 calls with different durations...
     ✓ Mom - 20 minutes
     ✓ Dad - 15 minutes
     ✓ Sarah Miller - 30 minutes

     Logged 3 calls for today"
```

**Request Format**:

```json
{
  "tool": "monica_call_log_batch",
  "params": {
    "vault_id": "uuid",
    "calls": [
      {
        "contact_identifier": "Emma Thompson",
        "called_at": "2026-02-08T10:00:00Z",
        "duration": 30,
        "type": "video",
        "description": "Team meeting"
      },
      {
        "contact_identifier": "John Smith",
        "called_at": "2026-02-08T10:00:00Z",
        "duration": 30,
        "type": "video",
        "description": "Team meeting"
      }
    ]
  }
}
```

**Technical Implementation**:

```php
class LogCallBatch extends BaseService
{
    public function execute(array $data): array
    {
        // 1. Resolve all contact identifiers in single query
        $contactIds = $this->resolveContactsBatch(
            array_column($data['calls'], 'contact_identifier')
        );

        // 2. Validate all calls
        foreach ($data['calls'] as $index => $callData) {
            if (!isset($contactIds[$callData['contact_identifier']])) {
                throw new ContactNotFoundException($callData['contact_identifier']);
            }
        }

        // 3. Single transaction
        return DB::transaction(function () use ($data, $contactIds) {
            $created = [];
            foreach ($data['calls'] as $callData) {
                $created[] = (new CreateCall())->execute([
                    'account_id' => $data['account_id'],
                    'vault_id' => $data['vault_id'],
                    'author_id' => $data['author_id'],
                    'contact_id' => $contactIds[$callData['contact_identifier']],
                    ...$callData
                ]);
            }
            return $created;
        });
    }
}
```

**Dependencies**: IT-001 (single call logging), CTX-002 (entity resolution)

**Notes**:

- Batch contact resolution (1 query vs N queries)
- All calls have same timestamp option
- Different durations per contact supported
- Context-aware contact resolution

---

### [BULK-004] Bulk Group Membership

**Phase**: 2  
**Priority**: Medium  
**Effort**: M

**User Story**:
As a user  
I want to add multiple contacts to a group at once  
So that I can quickly organize large sets of people

**Acceptance Criteria**:

- [ ] Accept array of contact identifiers (up to 100)
- [ ] Resolve all contacts first
- [ ] Add all to group in single transaction
- [ ] Skip already-members
- [ ] Handle ambiguous names
- [ ] Return summary (added, skipped)
- [ ] Performance: <3 seconds for 100 contacts

**Related Tools**: `monica_group_add_members_batch`

**Example Conversations**:

```
User: "Add Emma, John, Sarah, Mike, and Lisa to the Conference Attendees group"

AI: "Resolving 5 contacts... All found.
     Adding to Conference Attendees group...

     ✓ Added 4 new members
     ℹ Skipped 1 (John Smith already in group)

     Conference Attendees now has 47 members"

---

User: "Add everyone from Stripe to the Tech Contacts group"

AI: "Found 12 contacts working at Stripe.
     Adding to Tech Contacts group...

     ✓ Added 12 members

     Tech Contacts now has 89 members"
```

**Request Format**:

```json
{
  "tool": "monica_group_add_members_batch",
  "params": {
    "group_identifier": "Conference Attendees",
    "contact_identifiers": ["Emma Thompson", "John Smith", "Sarah Miller"]
  }
}
```

**Technical Implementation**:

```php
class AddContactsToGroupBatch extends BaseService
{
    public function execute(array $data): array
    {
        // 1. Resolve group
        $group = $this->resolveGroup($data['group_identifier']);

        // 2. Resolve all contacts
        $contacts = $this->resolveContactsBatch($data['contact_identifiers']);

        // 3. Get existing members
        $existingMembers = $group->contacts()->pluck('contacts.id');

        // 4. Filter out already-members
        $toAdd = collect($contacts)->reject(function($contact) use ($existingMembers) {
            return $existingMembers->contains($contact->id);
        });

        // 5. Single transaction
        DB::transaction(function () use ($group, $toAdd) {
            foreach ($toAdd as $contact) {
                $group->contacts()->attach($contact->id);
            }
        });

        return [
            'added' => $toAdd->count(),
            'skipped' => count($contacts) - $toAdd->count(),
            'total_members' => $group->contacts()->count(),
        ];
    }
}
```

**Dependencies**: REL-002 (group management), BULK-001 (batch patterns)

**Notes**:

- Batch contact resolution
- Skip duplicates gracefully
- Update group membership count
- Log operation for undo

---

### [BULK-005] Bulk Label Application

**Phase**: 2  
**Priority**: Medium  
**Effort**: M

**User Story**:
As a user  
I want to apply labels to multiple contacts at once  
So that I can quickly categorize groups of people

**Acceptance Criteria**:

- [ ] Accept array of contact identifiers
- [ ] Apply one or more labels to all
- [ ] Skip already-labeled contacts
- [ ] Create labels if don't exist
- [ ] Return summary
- [ ] Performance: <2 seconds for 50 contacts

**Related Tools**: `monica_label_apply_batch`

**Example Conversations**:

```
User: "Add the VIP label to Emma, John, and Sarah"

AI: "Applied VIP label to 3 contacts:
     ✓ Emma Thompson
     ✓ John Smith
     ✓ Sarah Miller"

---

User: "Tag everyone at Stripe with 'Tech' and 'Bay Area'"

AI: "Found 12 contacts at Stripe.
     Applied 2 labels to 12 contacts:
     ✓ Tech (12 contacts)
     ✓ Bay Area (12 contacts)"
```

**Request Format**:

```json
{
  "tool": "monica_label_apply_batch",
  "params": {
    "contact_identifiers": ["Emma", "John", "Sarah"],
    "labels": ["VIP", "Conference"]
  }
}
```

**Dependencies**: REL-002 (label management)

---

### [BULK-006] Bulk Contact Export

**Phase**: 2  
**Priority**: High  
**Effort**: L

**User Story**:
As a user  
I want to export multiple contacts at once  
So that I can backup data or use it in other systems

**Acceptance Criteria**:

- [ ] Export to JSON format
- [ ] Export to CSV format
- [ ] Export to vCard format
- [ ] Support filtered exports (by group, label, etc.)
- [ ] Include relationships (optional)
- [ ] Include interaction history (optional)
- [ ] Progress tracking for large exports
- [ ] Generate downloadable file
- [ ] Performance: <10 seconds for 1000 contacts

**Related Tools**: `monica_contact_export`

**Example Conversations**:

```
User: "Export all contacts from the Conference Attendees group as CSV"

AI: "Exporting 47 contacts from Conference Attendees...
     Progress: [██████████] 100%

     Export complete!
     Format: CSV
     Size: 12.5 KB
     Download: https://monica.local/exports/contacts-2026-02-08.csv"

---

User: "Export all my contacts with their full history as JSON"

AI: "This will export 247 contacts with interaction history.
     This may take a few minutes. Proceed?"

User: "Yes"

AI: "Exporting 247 contacts...
     Progress: [████████░░] 80% (197/247)

     Export complete!
     Format: JSON
     Size: 3.2 MB
     Includes: Contacts, notes, calls, relationships
     Download: https://monica.local/exports/full-export-2026-02-08.json"
```

**Export Formats**:

1. **CSV**: Basic contact info
2. **vCard**: Standard contact format (for import to other apps)
3. **JSON**: Full data with relationships and history

**Technical Implementation**:

```php
class ExportContacts extends BaseService
{
    public function execute(array $data): string
    {
        // 1. Query contacts with filters
        $contacts = $this->queryContacts($data['filters']);

        // 2. Eager load relationships if requested
        if ($data['include_relationships']) {
            $contacts->load(['relationships', 'calls', 'notes']);
        }

        // 3. Stream to file (don't load all in memory)
        $filePath = $this->streamToFile($contacts, $data['format'], function($progress) {
            broadcast(new ExportProgressEvent($progress));
        });

        // 4. Return download URL
        return Storage::temporaryUrl($filePath, now()->addHours(24));
    }
}
```

**Dependencies**: CM-006 (contact listing), CM-003 (search/filter)

**Notes**:

- Stream large exports (memory efficient)
- Temporary download URLs (expire in 24 hours)
- Background job for exports >1000 contacts
- Email download link when complete

---

## Story Summary

**Total Stories**: 6  
**High**: 3 (BULK-001, BULK-002, BULK-006)  
**Medium**: 3 (BULK-003, BULK-004, BULK-005)

**Estimated Effort**: 16-20 person-days  
**Timeline**: Week 5-6 of implementation

---

## Technical Requirements

### Transaction Management

All bulk operations MUST use database transactions:

```php
DB::transaction(function () {
    // All operations here
    // Rollback all if any fail
});
```

### Progress Tracking

For operations >50 items, implement progress events:

```php
broadcast(new BulkOperationProgress([
    'operation_id' => $operationId,
    'total' => $total,
    'completed' => $completed,
    'percentage' => ($completed / $total) * 100,
]));
```

### Error Handling

```typescript
interface BulkOperationResult {
  success: boolean;
  summary: {
    total: number;
    succeeded: number;
    failed: number;
    skipped: number;
  };
  results: Array<{
    item: any;
    success: boolean;
    error?: string;
  }>;
  duration_ms: number;
}
```

### Performance Targets

- Batch create (100 contacts): <5 seconds
- CSV import (1000 contacts): <30 seconds
- Batch call log (50 calls): <3 seconds
- Group add (100 members): <3 seconds
- Export (1000 contacts): <10 seconds

---

## Testing Requirements

### Unit Tests

- ✅ Transaction rollback on error
- ✅ Batch validation
- ✅ Duplicate detection
- ✅ Progress tracking
- ✅ Error reporting

### Integration Tests

- ✅ Full import workflow (CSV → contacts)
- ✅ Bulk operations across entities
- ✅ Large dataset performance (1000+ items)
- ✅ Concurrent bulk operations

### Load Tests

- ✅ 10 concurrent batch imports
- ✅ 1000-contact export
- ✅ Memory usage during large operations

---

**Next**: [Analytics Stories](./11_analytics.md)
