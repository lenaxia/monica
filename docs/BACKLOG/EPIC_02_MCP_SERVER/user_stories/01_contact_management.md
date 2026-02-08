# Contact Management User Stories

**Category**: Contact Management  
**Phase**: 1 (MVP)  
**Story Count**: 12 stories

---

## Stories

### [CM-001] Create a Contact via AI

**Phase**: 1  
**Priority**: Critical  
**Effort**: M

**User Story**:
As a user  
I want to tell my AI assistant to create a new contact  
So that I can quickly add people I meet without using the UI

**Acceptance Criteria**:

- [ ] AI can create contact with first name only
- [ ] AI can create contact with first and last name
- [ ] AI can add email during creation
- [ ] AI can add phone number during creation
- [ ] AI can add job information during creation
- [ ] Contact is created in active vault
- [ ] User receives confirmation with contact ID
- [ ] Error handling for missing required fields
- [ ] Permission checks enforced (must be vault editor)

**Related Tools**: `monica_contact_create`

**Example Conversations**:

```
User: "Add Emma Thompson as a contact"
AI: "Created Emma Thompson in your Personal vault"

User: "Add John Smith, email john@example.com, works at Stripe as PM"
AI: "Created John Smith with email john@example.com, working as PM at Stripe"
```

**Dependencies**: None (foundational story)

**Notes**:

- Uses CreateContact service
- Must support partial information (name only)
- Should suggest adding more details after creation

---

### [CM-002] Update Contact Information

**Phase**: 1  
**Priority**: Critical  
**Effort**: M

**User Story**:
As a user  
I want to update contact details through conversation  
So that I can correct or add information without clicking through forms

**Acceptance Criteria**:

- [ ] Can update first name
- [ ] Can update last name
- [ ] Can update email
- [ ] Can update phone number
- [ ] Can update job title
- [ ] Can update company
- [ ] Context-aware (knows which contact from conversation)
- [ ] Optimistic locking check (expected_updated_at)
- [ ] Returns conflict error if concurrent modification
- [ ] Updates last_updated_at timestamp

**Related Tools**: `monica_contact_update`, `monica_context_resolve_entity`

**Example Conversations**:

```
User: "Emma got promoted to Senior PM"
AI: "Updated Emma Thompson's job title to Senior PM"

User: "Her new email is emma.t@stripe.com"
AI: "Updated Emma's email to emma.t@stripe.com"
```

**Dependencies**: CM-001, CTX-002

**Notes**:

- Must resolve "Emma" from context
- Should confirm changes with user
- Handle ambiguity if multiple Emmas

---

### [CM-003] Search for Contacts

**Phase**: 1  
**Priority**: Critical  
**Effort**: M

**User Story**:
As a user  
I want to search for contacts by name  
So that I can quickly find people in my network

**Acceptance Criteria**:

- [ ] Search by first name
- [ ] Search by last name
- [ ] Search by partial name ("Em" finds "Emma")
- [ ] Fuzzy matching for typos
- [ ] Results limited to active vault
- [ ] Results paginated (default 50)
- [ ] Results sorted by relevance
- [ ] Returns contact summary (name, email, last contact date)
- [ ] Performance: <1 second for 10,000 contacts

**Related Tools**: `monica_contact_search`

**Example Conversations**:

```
User: "Find contacts named Emma"
AI: "Found 2 contacts:
     1. Emma Thompson (emma@example.com) - last contacted 5 days ago
     2. Emma Watson (emma.w@company.com) - last contacted 3 months ago"

User: "Show me everyone at Stripe"
AI: "Found 5 contacts working at Stripe: [list]"
```

**Dependencies**: None

**Notes**:

- Uses Laravel Scout (Meilisearch/Typesense)
- Must handle no results gracefully
- Should suggest similar names if no exact match

---

### [CM-004] View Contact Details

**Phase**: 1  
**Priority**: Critical  
**Effort**: S

**User Story**:
As a user  
I want to view complete contact information  
So that I can review everything I know about a person

**Acceptance Criteria**:

- [ ] Returns contact name
- [ ] Returns all email addresses
- [ ] Returns all phone numbers
- [ ] Returns job information (title, company)
- [ ] Returns relationship information
- [ ] Returns last contact date
- [ ] Returns address information
- [ ] Respects vault permissions
- [ ] Progressive disclosure (can request more details)

**Related Tools**: `monica_contact_get`

**Example Conversations**:

```
User: "Show me Emma Thompson's details"
AI: "Emma Thompson
     Email: emma@example.com
     Phone: +1-555-1234
     Job: Senior PM at Stripe
     Last contacted: 5 days ago (phone call)
     Address: Seattle, WA
     Relationships: Friend, introduced by Sarah"
```

**Dependencies**: None

**Notes**:

- Use ContactShowViewHelper pattern
- Support include_sections parameter
- Avoid loading heavy data by default

---

### [CM-005] Delete a Contact

**Phase**: 1  
**Priority**: High  
**Effort**: S

**User Story**:
As a user  
I want to delete contacts I no longer need  
So that my contact list stays clean and relevant

**Acceptance Criteria**:

- [ ] Soft delete (recoverable for 30 days)
- [ ] Confirmation required
- [ ] Warning if contact has many interactions
- [ ] Cascade behavior explained to user
- [ ] Can undo within same session
- [ ] Permission check (vault editor)
- [ ] Returns success confirmation

**Related Tools**: `monica_contact_delete`, `monica_operation_undo`

**Example Conversations**:

```
User: "Delete John Smith"
AI: "This will delete John Smith and all associated data (5 notes, 3 calls, 2 reminders).
     Are you sure? This can be undone."
User: "Yes"
AI: "Deleted John Smith. You can undo this by saying 'undo that'"
```

**Dependencies**: CM-001, CTX-004

**Notes**:

- Must be undoable
- Consider cascade implications
- Log operation for audit

---

### [CM-006] List Contacts

**Phase**: 1  
**Priority**: High  
**Effort**: M

**User Story**:
As a user  
I want to see all my contacts or filter by criteria  
So that I can browse and discover people in my network

**Acceptance Criteria**:

- [ ] List all contacts in active vault
- [ ] Paginated results (50 per page)
- [ ] Sort by name (default)
- [ ] Sort by last contacted
- [ ] Filter by group
- [ ] Filter by label
- [ ] Returns contact summary
- [ ] Performance: <500ms for 10,000 contacts

**Related Tools**: `monica_contact_list`

**Example Conversations**:

```
User: "Show me all my contacts"
AI: "You have 247 contacts. Here are the first 50: [list]"

User: "Show me contacts I haven't talked to in 3 months"
AI: "Found 23 contacts not contacted in 90+ days: [list]"
```

**Dependencies**: None

**Notes**:

- Implement cursor-based pagination
- Cache results for 5 minutes
- Support various sort/filter combinations

---

### [CM-007] Add Contact Information (Email/Phone)

**Phase**: 1  
**Priority**: High  
**Effort**: M

**User Story**:
As a user  
I want to add email addresses and phone numbers to contacts  
So that I can reach people through multiple channels

**Acceptance Criteria**:

- [ ] Add email with type (personal, work)
- [ ] Add phone with type (mobile, home, work)
- [ ] Validate email format
- [ ] Validate phone format
- [ ] Support multiple emails per contact
- [ ] Support multiple phones per contact
- [ ] Context-aware (knows which contact)
- [ ] Returns confirmation

**Related Tools**: `monica_contact_information_add`

**Example Conversations**:

```
User: "Add emma.personal@gmail.com as Emma's personal email"
AI: "Added emma.personal@gmail.com (personal) to Emma Thompson"

User: "Her work phone is 555-1234"
AI: "Added +1-555-1234 (work) to Emma Thompson"
```

**Dependencies**: CM-001, CTX-002

**Notes**:

- Use CreateContactInformation service
- Auto-detect information type if not specified
- Normalize phone numbers

---

### [CM-008] Update Contact Information

**Phase**: 1  
**Priority**: High  
**Effort**: S

**User Story**:
As a user  
I want to update existing email addresses and phone numbers  
So that I can keep contact information current

**Acceptance Criteria**:

- [ ] Update email address
- [ ] Update phone number
- [ ] Update information type
- [ ] Context-aware selection
- [ ] Validation on update
- [ ] Confirmation of changes

**Related Tools**: `monica_contact_information_update`

**Example Conversations**:

```
User: "Emma's work email changed to emma@newcompany.com"
AI: "Updated Emma Thompson's work email to emma@newcompany.com"
```

**Dependencies**: CM-007

---

### [CM-009] Delete Contact Information

**Phase**: 1  
**Priority**: Medium  
**Effort**: S

**User Story**:
As a user  
I want to remove outdated contact information  
So that I don't try to reach people through invalid channels

**Acceptance Criteria**:

- [ ] Delete specific email
- [ ] Delete specific phone
- [ ] Confirmation if only contact method
- [ ] Returns success message

**Related Tools**: `monica_contact_information_delete`

**Example Conversations**:

```
User: "Remove Emma's old email address"
AI: "Which email? Emma has 2:
     1. emma@example.com (work)
     2. emma.personal@gmail.com (personal)"
User: "The first one"
AI: "Removed emma@example.com from Emma Thompson"
```

**Dependencies**: CM-007

---

### [CM-010] Set Contact Job Information

**Phase**: 1  
**Priority**: High  
**Effort**: M

**User Story**:
As a user  
I want to track where people work and their job titles  
So that I can remember professional context

**Acceptance Criteria**:

- [ ] Set job title
- [ ] Set company name
- [ ] Create company if doesn't exist
- [ ] Link to existing company if exists
- [ ] Context-aware
- [ ] Returns confirmation

**Related Tools**: `monica_contact_job_set`

**Example Conversations**:

```
User: "Emma works at Stripe as a Senior Product Manager"
AI: "Updated Emma Thompson: Senior Product Manager at Stripe"

User: "John got a new job at Google"
AI: "Updated John Smith's company to Google. What's his new role?"
```

**Dependencies**: CM-001

**Notes**:

- Use SetJobInformation service
- Company auto-creation
- Handle company name variations

---

### [CM-011] Add Contact Address

**Phase**: 1  
**Priority**: Medium  
**Effort**: M

**User Story**:
As a user  
I want to store contact addresses  
So that I can send mail or visit people

**Acceptance Criteria**:

- [ ] Add full address
- [ ] Add address type (home, work)
- [ ] Support multiple addresses
- [ ] Parse address components
- [ ] Geocode if possible
- [ ] Context-aware
- [ ] Returns confirmation

**Related Tools**: `monica_contact_address_add`

**Example Conversations**:

```
User: "Emma's address is 123 Main St, Seattle, WA 98101"
AI: "Added address for Emma Thompson: 123 Main St, Seattle, WA 98101"
```

**Dependencies**: CM-001

**Notes**:

- Use CreateAddress service
- Geocoding optional but recommended
- Parse unstructured addresses

---

### [CM-012] Update Contact Avatar

**Phase**: 1  
**Priority**: Low  
**Effort**: S

**User Story**:
As a user  
I want to set profile photos for contacts  
So that I can visually identify people

**Acceptance Criteria**:

- [ ] Upload photo URL
- [ ] Validation (image format, size)
- [ ] Thumbnail generation
- [ ] Context-aware
- [ ] Returns confirmation with avatar URL

**Related Tools**: `monica_contact_avatar_update`

**Example Conversations**:

```
User: "Set Emma's photo to https://example.com/photo.jpg"
AI: "Updated Emma Thompson's profile photo"
```

**Dependencies**: CM-001

**Notes**:

- Use UpdateAvatar service
- Support Uploadcare or local storage
- Image validation and processing

---

## Story Summary

**Total Stories**: 12  
**Critical**: 4 (CM-001 to CM-004)  
**High**: 5 (CM-005 to CM-007, CM-010)  
**Medium**: 2 (CM-009, CM-011)  
**Low**: 1 (CM-012)

**Estimated Effort**: 10-12 person-days  
**Dependencies**: Context Management (CTX stories) for natural conversation

---

**Next**: [Relationships & Social Stories](./02_relationships_social.md)
