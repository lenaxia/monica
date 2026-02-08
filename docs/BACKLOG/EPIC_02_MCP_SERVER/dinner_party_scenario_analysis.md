# Dinner Party Planning Scenario Analysis

**Scenario ID:** MCP-USE-CASE-17  
**Created:** 2026-02-08  
**Status:** Analysis  
**Complexity:** High (Multi-domain, complex relationship queries)

---

## Scenario Summary

User wants to plan a dinner party and needs AI assistance to:

- Find 6-8 friends who all get along well (relationship compatibility)
- Check who hasn't been contacted recently (recency tracking)
- Avoid dietary conflicts (preference tracking)
- Schedule around everyone's preferences (calendar coordination)
- Create reminders for follow-up (reminder management)

---

## 1. Tool Sequence Analysis

### Phase 1: Identify Potential Guests

#### Step 1.1: Find Compatible Friends

**Tool:** `monica_search_contacts_advanced`

**Query Parameters:**

```json
{
  "vault_id": "user-primary-vault",
  "filters": {
    "groups": ["Friends"],
    "labels": ["Close Friends"],
    "exclude_groups": ["Acquaintances"]
  },
  "limit": 20
}
```

**Expected Output:**

```json
{
  "contacts": [
    {
      "id": "uuid-1",
      "name": "Sarah Chen",
      "last_contact_date": "2026-01-15",
      "days_since_contact": 24,
      "groups": ["Friends", "Book Club"],
      "labels": ["Close Friends"],
      "dietary_restrictions": null
    }
    // ... more contacts
  ],
  "total": 20
}
```

**Gap Identified:** ❌ No dietary restriction field in current design
**Gap Identified:** ❌ No relationship compatibility/conflict data

---

#### Step 1.2: Check Relationship Compatibility

**Tool:** `monica_relationship_graph` (proposed enhancement)

**Current Capability:**

- Returns family tree relationships
- Shows bidirectional connections

**Missing Capability:**

```json
{
  "contact_ids": ["uuid-1", "uuid-2", "uuid-3"],
  "include_interactions": true,
  "include_conflicts": true // NEW FIELD NEEDED
}
```

**Expected Enhancement:**

```json
{
  "graph": {
    "nodes": [...],
    "edges": [...],
    "compatibility_matrix": {  // NEW DATA STRUCTURE
      "uuid-1": {
        "uuid-2": "high",  // Based on shared events, mutual friends
        "uuid-3": "medium"
      }
    },
    "known_conflicts": []  // From notes mentioning conflicts
  }
}
```

**Gap Identified:** ❌ No explicit conflict tracking
**Gap Identified:** ❌ No compatibility scoring

---

#### Step 1.3: Filter by Recent Contact

**Tool:** `monica_neglected_contacts`

**Query Parameters:**

```json
{
  "vault_id": "user-primary-vault",
  "days_threshold": 30,
  "contact_ids": ["uuid-1", "uuid-2", ...],  // From Step 1.1
  "include_last_interaction": true
}
```

**Expected Output:**

```json
{
  "contacts": [
    {
      "id": "uuid-4",
      "name": "Mike Johnson",
      "last_contact_date": "2025-11-20",
      "days_since_contact": 80,
      "last_interaction": {
        "type": "call",
        "date": "2025-11-20",
        "duration_minutes": 15
      },
      "priority_score": 85 // Higher = more neglected
    }
  ]
}
```

**Current Tool Status:** ✅ Exists in EPIC design (Category 7, tool #4)

---

### Phase 2: Check Dietary Restrictions

#### Step 2.1: Get Contact Details

**Tool:** `monica_contact_get`

**Query:** Call for each potential guest

```json
{
  "contact_id": "uuid-1",
  "include_sections": ["notes", "quick_facts", "custom_fields"]
}
```

**Expected Output:**

```json
{
  "contact": {
    "id": "uuid-1",
    "name": "Sarah Chen",
    "quick_facts": [{ "label": "Dietary Restriction", "value": "Vegetarian" }],
    "notes": [{ "content": "Allergic to shellfish, mentioned at last dinner" }],
    "custom_fields": {
      "food_preferences": "Loves Italian, dislikes spicy food"
    }
  }
}
```

**Gap Identified:** ❌ No structured dietary restriction field
**Workaround:** Could parse from notes/quick_facts, but unreliable

---

### Phase 3: Scheduling & Availability

#### Step 3.1: Check Important Dates

**Tool:** `monica_upcoming_events` (NEW TOOL NEEDED)

**Current Tool:** `monica_upcoming_birthdays` (only for birthdays)

**Needed Enhancement:**

```json
{
  "vault_id": "user-primary-vault",
  "contact_ids": ["uuid-1", "uuid-2", ...],
  "date_range": {
    "start": "2026-02-15",
    "end": "2026-03-15"
  },
  "event_types": ["birthday", "anniversary", "important_date", "life_event"]
}
```

**Expected Output:**

```json
{
  "events": [
    {
      "contact_id": "uuid-3",
      "contact_name": "Emma Wilson",
      "event_type": "birthday",
      "date": "2026-02-20",
      "description": "30th birthday"
    },
    {
      "contact_id": "uuid-5",
      "contact_name": "David Lee",
      "event_type": "important_date",
      "date": "2026-02-18",
      "description": "Business trip to Tokyo"
    }
  ]
}
```

**Gap Identified:** ❌ No unified calendar query tool
**Gap Identified:** ❌ No availability/busy status tracking

---

#### Step 3.2: Suggest Optimal Date

**Tool:** `monica_contact_analytics` (proposed enhancement)

**Current Capability:**

- Interaction frequency
- Pattern detection

**Needed Capability:**

```json
{
  "analysis_type": "group_availability",
  "contact_ids": ["uuid-1", "uuid-2", ...],
  "date_range": {
    "start": "2026-02-15",
    "end": "2026-03-15"
  },
  "preferred_days": ["Friday", "Saturday"],
  "exclude_dates": ["2026-02-20"]  // Emma's birthday
}
```

**Expected Output:**

```json
{
  "suggested_dates": [
    {
      "date": "2026-02-22",
      "day_of_week": "Saturday",
      "availability_score": 85,
      "conflicts": [],
      "reasoning": "No known conflicts, preferred weekend day"
    },
    {
      "date": "2026-02-28",
      "day_of_week": "Friday",
      "availability_score": 70,
      "conflicts": [{ "contact_id": "uuid-5", "reason": "Recent travel, may be tired" }]
    }
  ]
}
```

**Gap Identified:** ❌ No availability analysis tool
**Gap Identified:** ❌ No group scheduling intelligence

---

### Phase 4: Send Invitations & Track RSVPs

#### Step 4.1: Create Life Event

**Tool:** `monica_life_event_create`

**Query:**

```json
{
  "vault_id": "user-primary-vault",
  "author_id": "user-id",
  "timeline_event": {
    "label": "Dinner Party",
    "date": "2026-02-22"
  },
  "life_event": {
    "summary": "Dinner party at my place",
    "description": "Italian dinner with friends",
    "location": "123 Main St",
    "participants": ["uuid-1", "uuid-2", "uuid-3", ...]
  },
  "emotion_id": "happy",
  "costs": 15000  // $150.00 in cents
}
```

**Current Tool Status:** ✅ Exists in EPIC design (Category 2, tool #6)

**Gap Identified:** ❌ No RSVP tracking capability
**Gap Identified:** ❌ No invitation status (invited, confirmed, declined)

---

#### Step 4.2: Create Reminders

**Tool:** `monica_reminder_create`

**Multiple Reminder Creation:**

```json
[
  {
    "contact_id": "uuid-1",
    "label": "Follow up on dinner party RSVP - Sarah",
    "due_at": "2026-02-10T12:00:00Z",
    "frequency_type": "once",
    "notification_channel": "email"
  },
  {
    "contact_id": "uuid-2",
    "label": "Follow up on dinner party RSVP - Mike",
    "due_at": "2026-02-10T12:00:00Z",
    "frequency_type": "once"
  },
  // ... more reminders
  {
    "contact_id": null, // Vault-level reminder
    "label": "Buy groceries for dinner party",
    "due_at": "2026-02-21T10:00:00Z",
    "frequency_type": "once"
  }
]
```

**Current Tool Status:** ✅ Exists in EPIC design (Category 3, tool #4)

**Gap Identified:** ❌ No batch reminder creation
**Workaround:** Call tool multiple times (inefficient)

---

#### Step 4.3: Log RSVP Responses

**Tool:** `monica_note_create`

**Current Approach (Workaround):**

```json
{
  "contact_id": "uuid-1",
  "body": "RSVP: Confirmed for dinner party on Feb 22. Bringing wine.",
  "is_favorited": false
}
```

**Ideal Approach (NEW TOOL):** `monica_event_rsvp_update`

```json
{
  "life_event_id": "event-uuid",
  "contact_id": "uuid-1",
  "rsvp_status": "confirmed",
  "rsvp_notes": "Bringing wine",
  "dietary_restrictions": "Vegetarian"
}
```

**Gap Identified:** ❌ No structured RSVP tracking
**Gap Identified:** ❌ Event participants are static, not status-aware

---

### Phase 5: Pre-Event Preparation

#### Step 5.1: Review Guest Preferences

**Tool:** `monica_timeline_get` (for each guest)

**Query:**

```json
{
  "contact_id": "uuid-1",
  "types": ["notes", "calls", "life_events"],
  "limit": 10,
  "search_keywords": ["food", "dinner", "restaurant", "likes", "dislikes"]
}
```

**Expected Output:**

```json
{
  "timeline": [
    {
      "type": "note",
      "date": "2025-12-15",
      "content": "Mentioned loving Thai food at last meetup"
    },
    {
      "type": "call",
      "date": "2025-11-20",
      "description": "Discussed her new vegetarian diet"
    }
  ]
}
```

**Current Tool Status:** ✅ Exists in EPIC design (Category 2, tool #8)

**Gap Identified:** ⚠️ No semantic search on timeline (relies on LLM context)

---

#### Step 5.2: Create Shopping List Task

**Tool:** `monica_task_create`

**Query:**

```json
{
  "vault_id": "user-primary-vault",
  "label": "Buy groceries for dinner party",
  "description": "- Pasta (gluten-free for Mike)\n- Vegetables\n- Wine\n- Dessert",
  "due_at": "2026-02-21",
  "contact_id": null // Vault-level task
}
```

**Current Tool Status:** ✅ Exists in EPIC design (Category 3, tool #1)

---

### Phase 6: Post-Event Follow-Up

#### Step 6.1: Log Event Completion

**Tool:** `monica_life_event_update` (NEW TOOL NEEDED)

**Current Capability:** Only create life events
**Needed Capability:**

```json
{
  "life_event_id": "event-uuid",
  "status": "completed",
  "actual_date": "2026-02-22",
  "notes": "Great evening! Everyone loved the pasta.",
  "photos": ["photo-uuid-1", "photo-uuid-2"]
}
```

**Gap Identified:** ❌ No life event update tool
**Workaround:** Create a note on each participant

---

#### Step 6.2: Update Contact Interaction

**Tool:** `monica_call_log` (repurposed for in-person meeting)

**Query (per guest):**

```json
{
  "contact_id": "uuid-1",
  "called_at": "2026-02-22T19:00:00Z",
  "type": "in_person", // NEW TYPE NEEDED
  "duration_minutes": 180,
  "description": "Dinner party at my place. Great conversation about travel plans."
}
```

**Gap Identified:** ❌ No "in_person" call type (only audio/video)
**Gap Identified:** ❌ No group interaction logging

---

#### Step 6.3: Create Thank You Reminders

**Tool:** `monica_reminder_create`

**Batch Creation (same as Phase 4):**

```json
[
  {
    "contact_id": "uuid-1",
    "label": "Send thank you message to Sarah for wine",
    "due_at": "2026-02-23T10:00:00Z"
  }
  // ... more reminders
]
```

---

## 2. Tool Design Gaps

### Critical Gaps (Must Fix)

#### Gap 2.1: No Structured Dietary Restrictions

**Current State:** Users must manually add to notes or quick facts  
**Problem:** Unreliable, not queryable, requires LLM parsing  
**Impact:** High - Core feature for dinner planning

**Proposed Solution:**
Add `dietary_restrictions` field to Contact model:

```php
// Migration
Schema::table('contacts', function (Blueprint $table) {
    $table->json('dietary_restrictions')->nullable();
});

// Example data
{
  "dietary_restrictions": [
    {"type": "allergy", "item": "shellfish", "severity": "severe"},
    {"type": "preference", "item": "vegetarian"},
    {"type": "dislike", "item": "spicy food"}
  ]
}
```

**New Tool:** `monica_contact_dietary_update`

```json
{
  "contact_id": "uuid-1",
  "add_restrictions": [{ "type": "allergy", "item": "peanuts", "severity": "severe" }],
  "remove_restrictions": ["shellfish"]
}
```

---

#### Gap 2.2: No Relationship Conflict Tracking

**Current State:** Only positive relationships (family, friends)  
**Problem:** Can't track "these two don't get along"  
**Impact:** High - Critical for group event planning

**Proposed Solution:**
Add `relationship_quality` field to Relationship model:

```php
// Migration
Schema::table('relationships', function (Blueprint $table) {
    $table->enum('quality', ['positive', 'neutral', 'conflict', 'unknown'])->default('positive');
    $table->text('quality_notes')->nullable();
});
```

**Enhanced Tool:** `monica_relationship_create`

```json
{
  "contact_id": "uuid-1",
  "related_contact_id": "uuid-2",
  "relationship_type_id": "acquaintance",
  "quality": "conflict", // NEW FIELD
  "quality_notes": "Had disagreement about politics, avoid inviting both"
}
```

**New Tool:** `monica_group_compatibility_check`

```json
{
  "contact_ids": ["uuid-1", "uuid-2", "uuid-3", ...],
  "analysis_type": "conflicts"
}
```

**Returns:**

```json
{
  "compatible": false,
  "conflicts": [
    {
      "contact_a": "uuid-1",
      "contact_b": "uuid-5",
      "relationship_quality": "conflict",
      "notes": "Had disagreement about politics"
    }
  ],
  "warnings": [
    {
      "contact_a": "uuid-2",
      "contact_b": "uuid-6",
      "reason": "Never interacted, unknown compatibility"
    }
  ]
}
```

---

#### Gap 2.3: No Event RSVP Tracking

**Current State:** Life events have static participant lists  
**Problem:** Can't track who confirmed, declined, or hasn't responded  
**Impact:** High - Essential for event planning

**Proposed Solution:**
Create `event_participants` pivot table:

```php
Schema::create('event_participants', function (Blueprint $table) {
    $table->uuid('life_event_id');
    $table->uuid('contact_id');
    $table->enum('status', ['invited', 'confirmed', 'declined', 'maybe', 'no_response'])->default('invited');
    $table->timestamp('responded_at')->nullable();
    $table->text('response_notes')->nullable();
    $table->timestamps();

    $table->primary(['life_event_id', 'contact_id']);
});
```

**New Tools:**

- `monica_event_invite_send` - Invite contacts to event
- `monica_event_rsvp_update` - Update RSVP status
- `monica_event_rsvp_list` - Query RSVP statuses

```json
// monica_event_rsvp_update
{
  "life_event_id": "event-uuid",
  "contact_id": "uuid-1",
  "status": "confirmed",
  "response_notes": "Excited! Bringing wine.",
  "dietary_restrictions": "Vegetarian" // Optional override
}
```

---

#### Gap 2.4: No Unified Calendar Query

**Current State:** `monica_upcoming_birthdays` only shows birthdays  
**Problem:** Can't query all important dates in range  
**Impact:** Medium-High - Needed for scheduling

**Proposed Solution:**
**New Tool:** `monica_calendar_query`

```json
{
  "vault_id": "user-primary-vault",
  "date_range": {
    "start": "2026-02-01",
    "end": "2026-03-31"
  },
  "event_types": ["birthday", "anniversary", "important_date", "life_event", "reminder", "task"],
  "contact_ids": ["uuid-1", "uuid-2", ...]  // Optional filter
}
```

**Returns:**

```json
{
  "events": [
    {
      "date": "2026-02-20",
      "type": "birthday",
      "contact_id": "uuid-3",
      "contact_name": "Emma Wilson",
      "title": "Emma's 30th birthday",
      "all_day": true
    },
    {
      "date": "2026-02-22",
      "type": "life_event",
      "contact_id": null,
      "title": "Dinner party",
      "participants": ["uuid-1", "uuid-2", "uuid-3"],
      "all_day": false,
      "time": "19:00"
    },
    {
      "date": "2026-02-25",
      "type": "task",
      "title": "Follow up with Sarah about project",
      "due_time": "14:00"
    }
  ],
  "total": 15
}
```

---

#### Gap 2.5: No Batch Operations

**Current State:** Must call tools individually for each contact  
**Problem:** Inefficient for group operations (8 guests = 8 API calls)  
**Impact:** Medium - Performance and UX issue

**Proposed Solution:**
**New Tool:** `monica_reminder_create_batch`

```json
{
  "vault_id": "user-primary-vault",
  "author_id": "user-id",
  "reminders": [
    {
      "contact_id": "uuid-1",
      "label": "Follow up on dinner RSVP - Sarah",
      "due_at": "2026-02-10T12:00:00Z"
    },
    {
      "contact_id": "uuid-2",
      "label": "Follow up on dinner RSVP - Mike",
      "due_at": "2026-02-10T12:00:00Z"
    }
    // ... up to 50 reminders
  ]
}
```

**Similar Tools Needed:**

- `monica_note_create_batch` - Add same note to multiple contacts
- `monica_call_log_batch` - Log group interaction
- `monica_task_create_batch` - Create multiple tasks

---

### Medium Priority Gaps

#### Gap 2.6: No Group Interaction Logging

**Current State:** Calls are one-to-one only  
**Problem:** Dinner party involves 8 people, but no way to log as single event  
**Impact:** Medium - Data duplication issue

**Proposed Solution:**
Add `participants` field to Call model:

```php
Schema::table('calls', function (Blueprint $table) {
    $table->json('participant_ids')->nullable();
    $table->boolean('is_group_call')->default(false);
});
```

**Enhanced Tool:** `monica_call_log`

```json
{
  "contact_id": "uuid-1", // Primary contact (or null for vault-level)
  "participant_ids": ["uuid-2", "uuid-3", "uuid-4"], // NEW FIELD
  "is_group_call": true, // NEW FIELD
  "type": "in_person",
  "duration_minutes": 180,
  "description": "Dinner party at my place"
}
```

---

#### Gap 2.7: No Contact Compatibility Scoring

**Current State:** No way to measure how well contacts know each other  
**Problem:** Can't suggest optimal guest combinations  
**Impact:** Medium - Nice-to-have feature

**Proposed Solution:**
**New Tool:** `monica_group_compatibility_analyze`

```json
{
  "contact_ids": ["uuid-1", "uuid-2", "uuid-3", ...],
  "analysis_depth": "deep"  // "shallow" | "deep"
}
```

**Returns:**

```json
{
  "compatibility_score": 78, // 0-100
  "analysis": {
    "shared_groups": ["Book Club", "College Friends"],
    "shared_events": 5,
    "mutual_connections": 3,
    "interaction_frequency": "medium",
    "known_conflicts": 0
  },
  "recommendations": [
    "Sarah and Mike have attended 3 events together",
    "Emma and David are both in the Book Club group",
    "Consider inviting Jane - she knows 5 out of 6 guests"
  ]
}
```

---

#### Gap 2.8: No Availability/Busy Status

**Current State:** No way to mark contacts as busy or unavailable  
**Problem:** Can't filter out people who are traveling or busy  
**Impact:** Low-Medium - Workaround via notes

**Proposed Solution:**
Add `availability` field to Contact model (or separate table):

```php
Schema::create('contact_availability', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->uuid('contact_id');
    $table->date('start_date');
    $table->date('end_date');
    $table->string('status');  // 'busy', 'away', 'unavailable'
    $table->text('reason')->nullable();
    $table->timestamps();
});
```

**New Tools:**

- `monica_availability_set` - Mark contact busy
- `monica_availability_query` - Check if contacts available

---

### Low Priority Gaps

#### Gap 2.9: No Food Preference Tracking

**Current State:** Must use notes or quick facts  
**Problem:** Not structured, hard to query  
**Impact:** Low - Workaround exists

**Proposed Solution:**
Add to `dietary_restrictions` JSON field:

```json
{
  "dietary_restrictions": [...],
  "food_preferences": {
    "favorite_cuisines": ["Italian", "Thai", "Japanese"],
    "dislikes": ["spicy food", "mushrooms"],
    "allergies_severity": {
      "peanuts": "severe",
      "lactose": "mild"
    }
  }
}
```

---

#### Gap 2.10: No Event Budget Tracking

**Current State:** Life events have single `costs` field  
**Problem:** Can't track per-guest costs or split bills  
**Impact:** Low - Not critical for MVP

**Proposed Solution:**
Add `budget` JSON field to LifeEvent model:

```json
{
  "total_budget": 20000, // $200
  "actual_cost": 18500,
  "breakdown": [
    { "category": "groceries", "amount": 12000 },
    { "category": "wine", "amount": 4500 },
    { "category": "decorations", "amount": 2000 }
  ],
  "per_person_cost": 2312 // $23.12
}
```

---

## 3. New Tools & Modifications Needed

### New Tools (13 total)

#### 3.1 Dietary Restrictions

**Tool:** `monica_contact_dietary_update`  
**Priority:** Critical  
**Phase:** 1 (MVP)

**Parameters:**

```json
{
  "contact_id": "uuid",
  "add_restrictions": [{ "type": "allergy|preference|dislike", "item": "string", "severity": "mild|moderate|severe" }],
  "remove_restrictions": ["item_name"]
}
```

---

#### 3.2 Relationship Quality

**Tool:** `monica_relationship_quality_update`  
**Priority:** Critical  
**Phase:** 1 (MVP)

**Parameters:**

```json
{
  "relationship_id": "uuid",
  "quality": "positive|neutral|conflict|unknown",
  "notes": "string"
}
```

---

#### 3.3 Group Compatibility

**Tool:** `monica_group_compatibility_check`  
**Priority:** High  
**Phase:** 2

**Parameters:**

```json
{
  "contact_ids": ["uuid1", "uuid2", ...],
  "analysis_type": "conflicts|compatibility|both"
}
```

---

#### 3.4 Calendar Query

**Tool:** `monica_calendar_query`  
**Priority:** Critical  
**Phase:** 1 (MVP)

**Parameters:**

```json
{
  "vault_id": "uuid",
  "date_range": {"start": "date", "end": "date"},
  "event_types": ["birthday", "important_date", "life_event", "reminder", "task"],
  "contact_ids": ["uuid1", "uuid2", ...]  // optional
}
```

---

#### 3.5 Event RSVP Management

**Tools (3):**

- `monica_event_invite_send`
- `monica_event_rsvp_update`
- `monica_event_rsvp_list`

**Priority:** Critical  
**Phase:** 2

**Example:** `monica_event_rsvp_update`

```json
{
  "life_event_id": "uuid",
  "contact_id": "uuid",
  "status": "invited|confirmed|declined|maybe|no_response",
  "response_notes": "string",
  "dietary_restrictions": "string" // optional
}
```

---

#### 3.6 Batch Reminder Creation

**Tool:** `monica_reminder_create_batch`  
**Priority:** High  
**Phase:** 2

**Parameters:**

```json
{
  "vault_id": "uuid",
  "author_id": "uuid",
  "reminders": [
    { "contact_id": "uuid", "label": "string", "due_at": "datetime" }
    // ... up to 50 reminders
  ]
}
```

---

#### 3.7 Group Call Logging

**Tool:** `monica_call_log_group`  
**Priority:** Medium  
**Phase:** 3

**Parameters:**

```json
{
  "vault_id": "uuid",
  "primary_contact_id": "uuid",  // optional
  "participant_ids": ["uuid1", "uuid2", ...],
  "type": "in_person|video|audio",
  "duration_minutes": 180,
  "description": "string"
}
```

---

#### 3.8 Life Event Update

**Tool:** `monica_life_event_update`  
**Priority:** High  
**Phase:** 2

**Parameters:**

```json
{
  "life_event_id": "uuid",
  "status": "planned|completed|cancelled",
  "actual_date": "date",
  "notes": "string",
  "costs": 15000 // optional update
}
```

---

#### 3.9 Availability Management

**Tools (2):**

- `monica_availability_set`
- `monica_availability_query`

**Priority:** Low-Medium  
**Phase:** 4

**Example:** `monica_availability_set`

```json
{
  "contact_id": "uuid",
  "start_date": "2026-02-15",
  "end_date": "2026-02-20",
  "status": "busy|away|unavailable",
  "reason": "Business trip to Tokyo"
}
```

---

#### 3.10 Compatibility Analysis

**Tool:** `monica_group_compatibility_analyze`  
**Priority:** Medium  
**Phase:** 3

**Parameters:**

```json
{
  "contact_ids": ["uuid1", "uuid2", ...],
  "analysis_depth": "shallow|deep"
}
```

---

### Modified Tools (5 total)

#### 3.11 Enhanced Contact Search

**Tool:** `monica_search_contacts_advanced`  
**Modification:** Add dietary restriction filter

**New Parameters:**

```json
{
  // ... existing parameters
  "dietary_restrictions": {
    "exclude_allergies": ["peanuts", "shellfish"],
    "include_preferences": ["vegetarian", "vegan"],
    "exclude_dislikes": ["spicy"]
  }
}
```

---

#### 3.12 Enhanced Relationship Creation

**Tool:** `monica_relationship_create`  
**Modification:** Add relationship quality field

**New Parameters:**

```json
{
  // ... existing parameters
  "quality": "positive|neutral|conflict|unknown",
  "quality_notes": "string"
}
```

---

#### 3.13 Enhanced Call Logging

**Tool:** `monica_call_log`  
**Modification:** Add group call support

**New Parameters:**

```json
{
  // ... existing parameters
  "participant_ids": ["uuid1", "uuid2", ...],  // NEW
  "is_group_call": true,  // NEW
  "type": "in_person|video|audio"  // Add "in_person"
}
```

---

#### 3.14 Enhanced Life Event Creation

**Tool:** `monica_life_event_create`  
**Modification:** Add RSVP-aware participants

**Changed Structure:**

```json
{
  // ... existing parameters
  "participants": [
    {
      "contact_id": "uuid1",
      "status": "invited|confirmed", // NEW - default "invited"
      "role": "host|guest|organizer" // NEW - optional
    }
  ]
}
```

---

#### 3.15 Enhanced Contact Get

**Tool:** `monica_contact_get`  
**Modification:** Add dietary restrictions to output

**New Output Fields:**

```json
{
  "contact": {
    // ... existing fields
    "dietary_restrictions": [{ "type": "allergy", "item": "peanuts", "severity": "severe" }],
    "food_preferences": {
      "favorite_cuisines": ["Italian"],
      "dislikes": ["spicy food"]
    }
  }
}
```

---

## 4. Permission/Privacy Considerations

### 4.1 Dietary Restriction Privacy

**Issue:** Dietary restrictions may reveal medical conditions  
**Sensitivity Level:** High  
**Recommendation:**

- Mark `dietary_restrictions` field as sensitive
- Require VIEW permission minimum to read
- Log all access to dietary data
- Consider vault-level privacy setting: "Hide dietary restrictions from viewers"

**Permission Check:**

```json
{
  "permissions": [
    "author_must_belong_to_account",
    "vault_must_belong_to_account",
    "author_must_be_in_vault" // VIEW permission minimum
  ]
}
```

---

### 4.2 Relationship Conflict Privacy

**Issue:** Conflict data is sensitive and could damage relationships if exposed  
**Sensitivity Level:** Critical  
**Recommendation:**

- Require EDIT permission minimum to view conflict relationships
- Never expose in CardDAV export
- Add audit log for conflict data access
- Consider "private notes" field visible only to author

**Permission Check:**

```json
{
  "permissions": [
    "author_must_belong_to_account",
    "vault_must_belong_to_account",
    "author_must_be_vault_editor", // EDIT permission minimum
    "relationship_must_belong_to_vault"
  ]
}
```

---

### 4.3 Group Compatibility Analysis

**Issue:** Revealing who doesn't get along could be awkward  
**Sensitivity Level:** High  
**Recommendation:**

- Require EDIT permission
- Only author who created relationship can see conflict details
- Other vault editors see "Unknown compatibility" instead of "Conflict"

**Permission Check:**

```json
{
  "permissions": ["author_must_belong_to_account", "vault_must_belong_to_account", "author_must_be_vault_editor"]
}
```

---

### 4.4 RSVP Data Privacy

**Issue:** Contact response to events may be private  
**Sensitivity Level:** Medium  
**Recommendation:**

- Require VIEW permission to see who was invited
- Require EDIT permission to see RSVP status
- Contact-specific dietary restrictions in RSVP visible to EDIT only

**Permission Check:**

```json
{
  "permissions": [
    "author_must_belong_to_account",
    "vault_must_belong_to_account",
    "author_must_be_vault_editor", // To see RSVP status
    "life_event_must_belong_to_vault"
  ]
}
```

---

### 4.5 Calendar Query Privacy

**Issue:** Calendar reveals all activities, tasks, and relationships  
**Sensitivity Level:** High  
**Recommendation:**

- Require VIEW permission for vault-level calendar
- Filter results based on contact-level permissions
- Hide tasks/reminders from VIEW users (only EDIT+)
- Option to exclude certain event types from query results

**Permission Check:**

```json
{
  "permissions": [
    "author_must_belong_to_account",
    "vault_must_belong_to_account",
    "author_must_be_in_vault" // VIEW minimum
  ]
}
```

**Result Filtering:**

```json
{
  "events": [
    // Only show events for contacts user has access to
    // Only show tasks if user has EDIT permission
    // Only show life_events with appropriate visibility
  ]
}
```

---

### 4.6 Batch Operations Privacy

**Issue:** Batch operations could expose unauthorized data if not filtered  
**Sensitivity Level:** High  
**Recommendation:**

- Validate permissions for EACH item in batch
- Return partial success if some items fail permission check
- Log all batch operations with contact IDs
- Limit batch size (e.g., max 50 items)

**Permission Check Example:**

```php
// monica_reminder_create_batch
foreach ($data['reminders'] as $reminder) {
    if (!$this->hasPermission($reminder['contact_id'], 'EDIT')) {
        $failures[] = [
            'contact_id' => $reminder['contact_id'],
            'error' => 'Insufficient permissions'
        ];
        continue;
    }
    // Create reminder
}

return [
    'created' => $successCount,
    'failed' => $failures
];
```

---

## 5. Error Handling Needs

### 5.1 Contact Not Found Errors

**Scenario:** User asks to invite "Chris" but no contact found

**Current Behavior:** Generic error

```json
{ "error": "Contact not found" }
```

**Improved Behavior:**

```json
{
  "error": "contact_not_found",
  "message": "I couldn't find a contact named 'Chris' in your vault.",
  "suggestions": [
    {
      "type": "similar_contacts",
      "contacts": [
        { "id": "uuid-1", "name": "Christopher Brown", "similarity": 0.85 },
        { "id": "uuid-2", "name": "Christine Lee", "similarity": 0.72 }
      ]
    },
    {
      "type": "action",
      "action": "create_contact",
      "message": "Would you like me to create a new contact named 'Chris'?"
    }
  ]
}
```

---

### 5.2 Relationship Conflict Errors

**Scenario:** User tries to invite two contacts who have a conflict

**Behavior:**

```json
{
  "error": "relationship_conflict_detected",
  "message": "I noticed a potential issue with your guest list.",
  "conflicts": [
    {
      "contact_a": "Sarah Chen",
      "contact_b": "Mike Johnson",
      "relationship_quality": "conflict",
      "notes": "Had disagreement about politics at last dinner",
      "severity": "medium"
    }
  ],
  "suggestions": [
    {
      "type": "action",
      "action": "exclude_contact",
      "message": "Consider excluding Sarah or Mike from this dinner party."
    },
    {
      "type": "action",
      "action": "proceed_anyway",
      "message": "Proceed anyway and invite both (you can handle it)."
    }
  ]
}
```

---

### 5.3 Dietary Restriction Conflicts

**Scenario:** Menu conflicts with guest dietary restrictions

**Behavior:**

```json
{
  "error": "dietary_restriction_conflict",
  "message": "Some guests have dietary restrictions that may conflict with your menu.",
  "conflicts": [
    {
      "contact_name": "Emma Wilson",
      "restrictions": [{ "type": "allergy", "item": "shellfish", "severity": "severe" }],
      "menu_conflict": "Your menu includes seafood pasta"
    },
    {
      "contact_name": "David Lee",
      "restrictions": [{ "type": "preference", "item": "vegetarian" }],
      "menu_conflict": "Your menu includes meat dishes"
    }
  ],
  "suggestions": [
    "Prepare a vegetarian alternative for David",
    "Remove shellfish from all dishes (Emma has severe allergy)",
    "Ask guests to bring their own meals if needed"
  ]
}
```

---

### 5.4 Scheduling Conflict Errors

**Scenario:** Proposed date conflicts with guest availability

**Behavior:**

```json
{
  "error": "scheduling_conflict_detected",
  "message": "The date you suggested (Feb 22) has conflicts.",
  "conflicts": [
    {
      "contact_name": "Sarah Chen",
      "conflict_type": "birthday",
      "conflict_date": "2026-02-22",
      "details": "Her daughter's birthday party"
    },
    {
      "contact_name": "David Lee",
      "conflict_type": "unavailable",
      "conflict_date_range": { "start": "2026-02-20", "end": "2026-02-25" },
      "details": "Business trip to Tokyo"
    }
  ],
  "alternative_dates": [
    {
      "date": "2026-02-28",
      "day_of_week": "Friday",
      "conflicts": 0,
      "score": 95
    },
    {
      "date": "2026-03-01",
      "day_of_week": "Saturday",
      "conflicts": 0,
      "score": 90
    }
  ]
}
```

---

### 5.5 Permission Denied Errors

**Scenario:** User tries to view contact in vault without permission

**Current Behavior:**

```json
{ "error": "Insufficient permissions" }
```

**Improved Behavior:**

```json
{
  "error": "permission_denied",
  "message": "You don't have permission to access Sarah Chen's contact details.",
  "details": {
    "required_permission": "VIEW",
    "current_permission": "NONE",
    "vault_name": "Work Contacts",
    "contact_name": "Sarah Chen"
  },
  "suggestions": [
    {
      "type": "action",
      "action": "request_access",
      "message": "Request access to the 'Work Contacts' vault from vault manager."
    },
    {
      "type": "info",
      "message": "Contact your vault manager (John Doe) for access."
    }
  ]
}
```

---

### 5.6 RSVP Not Responded Errors

**Scenario:** User asks for final headcount but guests haven't responded

**Behavior:**

```json
{
  "error": "incomplete_rsvp_data",
  "message": "Not all guests have responded to your dinner party invitation.",
  "statistics": {
    "total_invited": 8,
    "confirmed": 4,
    "declined": 1,
    "maybe": 1,
    "no_response": 2
  },
  "pending_responses": [
    {
      "contact_name": "Mike Johnson",
      "invited_at": "2026-02-01T10:00:00Z",
      "days_since_invite": 7,
      "last_contact_date": "2026-01-25"
    },
    {
      "contact_name": "Emma Wilson",
      "invited_at": "2026-02-01T10:00:00Z",
      "days_since_invite": 7,
      "last_contact_date": "2026-01-30"
    }
  ],
  "suggestions": [
    {
      "type": "action",
      "action": "send_reminder",
      "message": "Send follow-up reminders to Mike and Emma."
    },
    {
      "type": "info",
      "message": "You have 4 confirmed guests. Should I proceed with that headcount?"
    }
  ]
}
```

---

### 5.7 Batch Operation Partial Failure

**Scenario:** Batch reminder creation fails for some contacts

**Behavior:**

```json
{
  "status": "partial_success",
  "message": "Created 6 out of 8 reminders. 2 failed due to errors.",
  "summary": {
    "total": 8,
    "succeeded": 6,
    "failed": 2
  },
  "successes": [
    { "contact_id": "uuid-1", "contact_name": "Sarah Chen", "reminder_id": "rem-1" },
    { "contact_id": "uuid-2", "contact_name": "Mike Johnson", "reminder_id": "rem-2" }
    // ... 4 more
  ],
  "failures": [
    {
      "contact_id": "uuid-7",
      "contact_name": "Jane Smith",
      "error": "permission_denied",
      "message": "You don't have EDIT permission for this contact."
    },
    {
      "contact_id": "uuid-8",
      "contact_name": "Bob Williams",
      "error": "contact_not_in_vault",
      "message": "This contact doesn't belong to the current vault."
    }
  ],
  "suggestions": ["Review the failed reminders and fix permission issues.", "Should I retry the failed reminders?"]
}
```

---

### 5.8 Data Integrity Errors

**Scenario:** Life event update conflicts with existing data

**Behavior:**

```json
{
  "error": "data_integrity_error",
  "message": "Cannot update life event: data conflict detected.",
  "details": {
    "conflict_type": "date_mismatch",
    "existing_date": "2026-02-22",
    "new_date": "2026-02-28",
    "reason": "3 guests have already confirmed for Feb 22"
  },
  "affected_entities": [
    { "type": "rsvp", "contact_name": "Sarah Chen", "status": "confirmed" },
    { "type": "rsvp", "contact_name": "Mike Johnson", "status": "confirmed" },
    { "type": "reminder", "label": "Buy groceries for dinner", "due_date": "2026-02-21" }
  ],
  "suggestions": [
    {
      "type": "action",
      "action": "cascade_update",
      "message": "Update all related RSVPs and reminders to new date (Feb 28)."
    },
    {
      "type": "action",
      "action": "cancel_original",
      "message": "Cancel original event and create a new one for Feb 28."
    },
    {
      "type": "action",
      "action": "keep_original",
      "message": "Keep original date and notify guests of no change."
    }
  ]
}
```

---

## 6. Summary & Recommendations

### Critical Path Tools (Must Have for MVP)

1. **Dietary Restriction Management**
   - `monica_contact_dietary_update`
   - Modify `monica_contact_get` to include dietary data
   - Priority: P0 (Blocker)

2. **Calendar Query**
   - `monica_calendar_query`
   - Unified view of all date-related events
   - Priority: P0 (Blocker)

3. **Relationship Quality**
   - `monica_relationship_quality_update`
   - `monica_group_compatibility_check`
   - Priority: P0 (Blocker for group planning)

4. **Event RSVP System**
   - `monica_event_invite_send`
   - `monica_event_rsvp_update`
   - `monica_event_rsvp_list`
   - Priority: P1 (High)

5. **Batch Operations**
   - `monica_reminder_create_batch`
   - Priority: P1 (High - Performance)

---

### Phase 1 (MVP) - 6-8 weeks

**Focus:** Core dinner party planning

**Tools to Build:**

- `monica_contact_dietary_update`
- `monica_relationship_quality_update`
- `monica_calendar_query`
- `monica_group_compatibility_check`

**Modifications:**

- Add `dietary_restrictions` field to Contact model
- Add `quality` field to Relationship model
- Enhance `monica_contact_get` to include dietary data
- Enhance `monica_search_contacts_advanced` with dietary filters

**Database Changes:**

```sql
-- contacts table
ALTER TABLE contacts ADD COLUMN dietary_restrictions JSON;

-- relationships table
ALTER TABLE relationships ADD COLUMN quality ENUM('positive', 'neutral', 'conflict', 'unknown') DEFAULT 'positive';
ALTER TABLE relationships ADD COLUMN quality_notes TEXT;
```

---

### Phase 2 (Advanced Planning) - 4-6 weeks

**Focus:** RSVP tracking and group interactions

**Tools to Build:**

- `monica_event_invite_send`
- `monica_event_rsvp_update`
- `monica_event_rsvp_list`
- `monica_reminder_create_batch`
- `monica_life_event_update`

**Database Changes:**

```sql
CREATE TABLE event_participants (
    life_event_id UUID NOT NULL,
    contact_id UUID NOT NULL,
    status ENUM('invited', 'confirmed', 'declined', 'maybe', 'no_response') DEFAULT 'invited',
    responded_at TIMESTAMP NULL,
    response_notes TEXT,
    dietary_restrictions JSON,
    PRIMARY KEY (life_event_id, contact_id),
    FOREIGN KEY (life_event_id) REFERENCES life_events(id) ON DELETE CASCADE,
    FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE CASCADE
);
```

---

### Phase 3 (Polish) - 2-4 weeks

**Focus:** Group interactions and compatibility analysis

**Tools to Build:**

- `monica_call_log_group`
- `monica_group_compatibility_analyze`
- `monica_availability_set`
- `monica_availability_query`

**Database Changes:**

```sql
-- calls table
ALTER TABLE calls ADD COLUMN participant_ids JSON;
ALTER TABLE calls ADD COLUMN is_group_call BOOLEAN DEFAULT false;

-- New table
CREATE TABLE contact_availability (
    id UUID PRIMARY KEY,
    contact_id UUID NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    status VARCHAR(50) NOT NULL,
    reason TEXT,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW(),
    FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE CASCADE
);
```

---

### Key Metrics for Success

**User Experience:**

- Time to plan dinner party: < 5 minutes (vs 30+ minutes manually)
- RSVP tracking accuracy: 95%+
- Conflict detection rate: 100% for known conflicts

**Technical:**

- Calendar query response time: < 500ms for 100+ events
- Batch operation efficiency: 10x faster than individual calls
- Permission validation: 0% bypass rate

**Adoption:**

- 70%+ users use dietary restriction feature within 1 month
- 50%+ users use RSVP tracking for events
- 80%+ users prefer calendar query over manual checking

---

## 7. Conclusion

The dinner party planning scenario reveals **significant gaps** in the current MCP tool design, particularly around:

1. **Structured data for dietary restrictions** (Critical gap)
2. **Relationship quality/conflict tracking** (Critical gap)
3. **Event RSVP management** (Critical gap)
4. **Unified calendar queries** (High priority)
5. **Batch operations for efficiency** (High priority)

**Recommendation:** Implement Phase 1 tools before GA launch. The scenario demonstrates that real-world use cases require more sophisticated relationship intelligence and event management than initially designed.

**Estimated Total Effort:**

- Phase 1: 6-8 weeks
- Phase 2: 4-6 weeks
- Phase 3: 2-4 weeks
- **Total: 12-18 weeks** (aligned with EPIC estimate)

---

**Next Steps:**

1. Review and approve this analysis
2. Create detailed user stories for Phase 1 tools
3. Design database schema changes
4. Implement Phase 1 tools with test coverage
5. Validate with real users planning events

---

**Document Status:** Draft for Review  
**Last Updated:** 2026-02-08  
**Next Review:** 2026-02-15
