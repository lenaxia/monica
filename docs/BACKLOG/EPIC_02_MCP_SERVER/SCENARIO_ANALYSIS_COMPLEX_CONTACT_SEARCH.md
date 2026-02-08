# Complex Contact Search Scenario Analysis

**Scenario ID:** SCENARIO_17  
**Created:** 2026-02-08  
**Epic:** EPIC_02_MCP_SERVER  
**Status:** Analysis Complete  
**Priority:** High

---

## Executive Summary

This analysis evaluates Monica's current contact search capabilities against complex, real-world search scenarios that users would need when using an MCP-powered personal assistant. The findings reveal significant gaps in multi-criteria filtering, natural language query support, geographic search, and performance optimization—all critical for enabling conversational AI interactions.

**Key Findings:**

- ✅ Basic full-text search exists (via Laravel Scout)
- ❌ No multi-criteria filtering (groups + location + attributes)
- ❌ No natural language query parsing
- ❌ No geographic/distance-based search
- ❌ No temporal filtering (last contacted, interaction frequency)
- ❌ No relationship-based queries (colleagues at Company X)

---

## Usage Scenarios

### Scenario 1: Workplace Relationship Query

**User Request:** _"Find all colleagues I worked with at Company X"_

**Required Capabilities:**

- Filter by company relationship
- Distinguish past vs. current employment
- Include relationship type filtering (colleague, manager, report)
- Temporal context (when did we work together?)

**Current State:** ❌ Not Supported

- Contact model has `company_id` and `job_position` fields
- No built-in filtering by company across contacts
- Relationship types exist but not queryable by work context

**Gap Analysis:**

```
Missing:
1. Company-based contact filtering service
2. Relationship type categorization (work relationships)
3. Employment timeline tracking (start/end dates)
4. Multi-contact company queries
```

---

### Scenario 2: Geographic + Interest Search

**User Request:** _"Show me friends who like hiking and live within 50 miles"_

**Required Capabilities:**

- Geographic distance calculation
- Interest/hobby filtering
- Group filtering (friends)
- Combined AND logic across dimensions

**Current State:** ❌ Partially Supported

- Address model has `latitude` and `longitude` fields
- Groups exist (can identify "friends")
- No interest/hobby tracking in current schema
- No distance calculation service

**Gap Analysis:**

```
Missing:
1. Geographic distance calculation (Haversine formula)
2. Interest/hobby data model
3. Multi-criteria filtering service (groups + location + attributes)
4. Spatial indexing for performance
```

**Database Schema:**

```sql
-- Addresses table (EXISTS)
CREATE TABLE addresses (
    id BIGINT PRIMARY KEY,
    vault_id BIGINT,
    latitude DOUBLE,      -- ✓ Present
    longitude DOUBLE,     -- ✓ Present
    city VARCHAR(255),
    country VARCHAR(255),
    ...
);

-- contact_address pivot (EXISTS)
CREATE TABLE contact_address (
    contact_id BIGINT,
    address_id BIGINT,
    is_past_address BOOLEAN,  -- Can distinguish current location
    ...
);

-- Missing: interests/hobbies table
-- Quick Facts exist but not structured for querying
```

---

### Scenario 3: Temporal Relationship Query

**User Request:** _"Find contacts I haven't talked to in 6+ months who I met at conferences"_

**Required Capabilities:**

- Last contact date calculation
- Interaction frequency analysis
- Group filtering (conference attendees)
- Time-range queries
- Combined filters (temporal + group + context)

**Current State:** ❌ Not Supported

- `Contact.last_updated_at` exists but not interaction-specific
- Calls model exists but no aggregate "last interaction" field
- Groups can tag "conference contacts"
- No temporal filtering service

**Gap Analysis:**

```
Missing:
1. Computed field: last_contact_date (from calls, notes, events)
2. Temporal query filters (> 6 months, < 1 year, etc.)
3. Multi-dimensional filtering (time + group + context)
4. Interaction frequency metrics
5. Neglected contacts analytics
```

**Implementation Needs:**

```php
// Need to compute across multiple tables
- calls (called_at)
- notes (created_at)
- life_events (happened_at)
- contact_reminders (last_triggered_at)
```

---

### Scenario 4: Relationship Context Query

**User Request:** _"List all parents of kids in my daughter's class"_

**Required Capabilities:**

- Relationship graph traversal
- Multi-hop relationships (my child → classmate → parent)
- Group-based filtering ("daughter's class")
- Relationship type awareness (parent, child)

**Current State:** ❌ Partially Supported

- Relationships table supports bidirectional links
- Relationship types exist
- No graph traversal services
- No multi-hop query support

**Gap Analysis:**

```
Missing:
1. Graph traversal service (find all X related to Y via Z)
2. Multi-hop relationship queries
3. Relationship type semantic understanding
4. Group-to-relationship mapping
```

**Data Model:**

```php
// Contact.relationships() - EXISTS
public function relationships(): BelongsToMany
{
    return $this->belongsToMany(
        Contact::class,
        'relationships',
        'contact_id',
        'related_contact_id'
    );
}

// Missing:
- Relationship path finding
- Semantic relationship types (family, work, social)
- Group-based relationship queries
```

---

### Scenario 5: Fuzzy Natural Language Search

**User Request:** _"Find Jennifer from Portland who works in tech"_

**Required Capabilities:**

- Fuzzy name matching (Jennifer = Jenifer, Jenny, Jen)
- Multi-attribute filtering (name + location + job)
- Natural language parsing
- Confidence scoring
- Disambiguation when multiple matches

**Current State:** ⚠️ Partially Supported

- Scout provides fuzzy text search on names
- Location exists in addresses
- Job position exists in contact
- No unified multi-criteria search

**Gap Analysis:**

```
Missing:
1. Natural language query parser
2. Fuzzy matching across multiple fields
3. Confidence scoring for matches
4. Disambiguation service
5. Combined fuzzy + exact filtering
```

---

## Current System Analysis

### 1. Search Infrastructure

**Laravel Scout Integration:**

```php
// Contact.php - Full-text search on names
#[SearchUsingFullText([
    'first_name', 'last_name', 'middle_name',
    'nickname', 'maiden_name'
], ['expanded' => true])]
public function toSearchableArray(): array
{
    return [
        'first_name' => $this->first_name ?? '',
        'last_name' => $this->last_name ?? '',
        'middle_name' => $this->middle_name ?? '',
        'nickname' => $this->nickname ?? '',
        'maiden_name' => $this->maiden_name ?? '',
    ];
}
```

**Strengths:**

- ✅ Fast full-text search via Meilisearch/Typesense
- ✅ Name fuzzy matching
- ✅ Vault-scoped queries
- ✅ Integration with Note and Group models

**Limitations:**

- ❌ Only searches name fields
- ❌ No attribute filtering (job, location, groups)
- ❌ No relationship-based queries
- ❌ No temporal queries
- ❌ No geographic queries

### 2. Current Search Tools

**VaultContactSearchViewHelper:**

```php
public static function data(Vault $vault, string $term): Collection
{
    $contacts = Contact::search($term)
        ->where('vault_id', $vault->id)
        ->orderBy('first_name')
        ->orderBy('last_name')
        ->take(5)
        ->get();

    return $contacts->map(/* format results */);
}
```

**Capabilities:**

- ✅ Simple text search
- ✅ Vault isolation
- ✅ Name ordering
- ✅ Limit results

**Limitations:**

- ❌ No filtering beyond name
- ❌ No sorting options
- ❌ Fixed result limit (5)
- ❌ No pagination
- ❌ No faceted search

### 3. Contact Data Model

**Available Relationships:**

```php
Contact::class
    ->vault()           // Vault relationship
    ->gender()          // Gender
    ->pronoun()         // Pronouns
    ->company()         // Company (single)
    ->labels()          // Tags (many-to-many)
    ->groups()          // Groups (many-to-many)
    ->addresses()       // Addresses (many-to-many)
    ->relationships()   // Contact relationships
    ->contactInformations()  // Email, phone, social
    ->notes()           // Notes
    ->calls()           // Call logs
    ->tasks()           // Tasks
    ->reminders()       // Reminders
    ->importantDates()  // Birthdays, anniversaries
    ->pets()            // Pet information
    ->goals()           // Goals
    ->files()           // Documents, photos
```

**Strengths:**

- ✅ Rich relationship graph
- ✅ Geographic data (addresses with lat/long)
- ✅ Temporal data (calls, notes, events)
- ✅ Grouping and labeling

**Gaps for Complex Search:**

- ❌ No computed fields for last_contact_date
- ❌ No interest/hobby structured data
- ❌ No employment timeline
- ❌ No interaction frequency metrics
- ❌ No relationship semantics (work, family, hobby)

### 4. Address & Geographic Data

**Schema:**

```php
// addresses table
- latitude: DOUBLE (nullable)
- longitude: DOUBLE (nullable)
- city: VARCHAR(255)
- province: VARCHAR(255)
- country: VARCHAR(255)
- postal_code: VARCHAR(255)

// contact_address pivot
- is_past_address: BOOLEAN (default false)
```

**Capabilities:**

- ✅ Stores coordinates for geocoding
- ✅ Distinguishes past vs. current addresses
- ✅ Multiple addresses per contact

**Missing for Geographic Search:**

- ❌ Distance calculation service
- ❌ Radius/bounding box queries
- ❌ Spatial indexing
- ❌ Proximity sorting
- ❌ Integration with search system

---

## Gap Analysis by Category

### 1. Multi-Criteria Filtering

**Current State:** Basic Scout search + manual Eloquent filtering

**Missing Capabilities:**

| Criterion           | Current Support | Gap                    |
| ------------------- | --------------- | ---------------------- |
| Name (fuzzy)        | ✅ Full         | -                      |
| Groups              | ⚠️ Manual query | No Scout integration   |
| Labels              | ⚠️ Manual query | No Scout integration   |
| Company             | ⚠️ Manual query | No company-wide search |
| Job Title           | ❌ None         | Not indexed            |
| Location (city)     | ❌ None         | Not indexed            |
| Location (distance) | ❌ None         | No service             |
| Relationship type   | ❌ None         | No semantic queries    |
| Last contacted      | ❌ None         | No computed field      |
| Interaction freq    | ❌ None         | No analytics           |
| Age/Birthday        | ⚠️ Manual query | Complex calculation    |
| Custom attributes   | ❌ None         | No extensibility       |

**Implementation Needs:**

```php
// Proposed: Advanced search service
class SearchContactsAdvanced extends BaseService
{
    public function execute(array $criteria): Collection
    {
        $query = Contact::query();

        // Text search (existing)
        if ($term = $criteria['search_term'] ?? null) {
            $contacts = Contact::search($term);
        }

        // Multi-criteria filters (NEW)
        if ($groups = $criteria['groups'] ?? null) {
            $query->whereHas('groups', fn($q) =>
                $q->whereIn('groups.id', $groups)
            );
        }

        if ($labels = $criteria['labels'] ?? null) {
            $query->whereHas('labels', fn($q) =>
                $q->whereIn('labels.id', $labels)
            );
        }

        if ($company = $criteria['company_id'] ?? null) {
            $query->where('company_id', $company);
        }

        if ($location = $criteria['location'] ?? null) {
            $query->whereHas('addresses', fn($q) =>
                $q->where('city', 'LIKE', "%{$location}%")
                  ->where('is_past_address', false)
            );
        }

        if ($radius = $criteria['radius_miles'] ?? null) {
            // Geographic search (NEW SERVICE NEEDED)
            $query = $this->applyGeographicFilter(
                $query,
                $criteria['center_lat'],
                $criteria['center_lng'],
                $radius
            );
        }

        if ($lastContactDays = $criteria['last_contact_days'] ?? null) {
            // Temporal search (NEW SERVICE NEEDED)
            $query->where('last_contact_date', '<=',
                now()->subDays($lastContactDays)
            );
        }

        return $query->get();
    }
}
```

---

### 2. Natural Language Query Support

**Current State:** ❌ None

**Required Components:**

1. **Query Parser:**
   - Extract entities (names, places, dates, attributes)
   - Identify intent (find, filter, count, list)
   - Handle ambiguity (multiple interpretations)

2. **Entity Resolution:**
   - Contact name matching (fuzzy)
   - Location normalization (Portland, OR = Portland)
   - Company name matching
   - Relationship type mapping (colleague → work relationship)

3. **Query Translation:**
   - Natural language → structured filters
   - Date expressions (6 months ago, last year)
   - Distance expressions (within 50 miles, nearby)
   - Relationship expressions (colleagues at X, friends who Y)

**Example Translations:**

```javascript
// Input: "Find Jennifer from Portland who works in tech"
{
  search_term: "Jennifer",
  filters: {
    location_city: "Portland",
    job_category: "tech"  // Requires job categorization
  }
}

// Input: "Show me friends who like hiking and live within 50 miles"
{
  filters: {
    groups: ["friends"],
    interests: ["hiking"],  // Requires interest data model
    location_radius: {
      center: "user_address",  // Requires context
      miles: 50
    }
  }
}

// Input: "Contacts I haven't talked to in 6+ months from conferences"
{
  filters: {
    groups: ["conference_contacts"],
    last_contact: {
      operator: ">=",
      days: 180
    }
  }
}
```

**MCP Server Responsibilities:**

The MCP server should handle:

- ✅ Named entity recognition (via LLM)
- ✅ Intent classification (via LLM)
- ✅ Date parsing ("6 months ago" → ISO date)
- ✅ Distance normalization (50 miles → meters)

Monica's responsibility:

- ✅ Execute structured queries
- ✅ Return filtered results
- ✅ Provide metadata for query building

---

### 3. Geographic/Spatial Search

**Current State:** ⚠️ Data exists, no search service

**Available Data:**

```sql
-- addresses table has coordinates
SELECT latitude, longitude
FROM addresses
WHERE id IN (
    SELECT address_id
    FROM contact_address
    WHERE contact_id = ?
    AND is_past_address = false
);
```

**Missing Services:**

1. **Distance Calculation:**

```php
// Haversine formula needed
class GeographicSearchService
{
    public function calculateDistance(
        float $lat1, float $lng1,
        float $lat2, float $lng2
    ): float {
        // Haversine formula implementation
        $earthRadius = 3959; // miles

        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2 +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLng / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }
}
```

2. **Radius Queries:**

```php
public function findContactsWithinRadius(
    Vault $vault,
    float $centerLat,
    float $centerLng,
    float $radiusMiles
): Collection {
    // Bounding box filter (efficient pre-filter)
    $latDelta = $radiusMiles / 69; // rough miles per degree
    $lngDelta = $radiusMiles / (69 * cos(deg2rad($centerLat)));

    $contacts = Contact::query()
        ->where('vault_id', $vault->id)
        ->whereHas('addresses', function ($query) use (
            $centerLat, $centerLng, $latDelta, $lngDelta
        ) {
            $query->where('is_past_address', false)
                ->whereBetween('latitude', [
                    $centerLat - $latDelta,
                    $centerLat + $latDelta
                ])
                ->whereBetween('longitude', [
                    $centerLng - $lngDelta,
                    $centerLng + $lngDelta
                ]);
        })
        ->get();

    // Precise distance filtering (after bounding box)
    return $contacts->filter(function ($contact) use (
        $centerLat, $centerLng, $radiusMiles
    ) {
        $address = $contact->addresses
            ->where('is_past_address', false)
            ->first();

        if (!$address) return false;

        $distance = $this->calculateDistance(
            $centerLat, $centerLng,
            $address->latitude, $address->longitude
        );

        return $distance <= $radiusMiles;
    });
}
```

3. **Geocoding Integration:**

```php
// Already uses LocationIQ for geocoding addresses
// Need to expose for MCP queries with partial locations
```

**Performance Considerations:**

- ⚠️ No spatial indexing (MySQL/PostgreSQL spatial extensions)
- ⚠️ Bounding box pre-filter required for large datasets
- ⚠️ Consider caching user's primary address
- ⚠️ Distance calculation in application layer (not DB)

**Recommended:**

```sql
-- Add spatial index (PostgreSQL)
CREATE INDEX idx_addresses_point ON addresses
USING GIST (point(longitude, latitude));

-- Or use computed column (MySQL 8.0+)
ALTER TABLE addresses
ADD COLUMN location POINT GENERATED ALWAYS AS (
    POINT(longitude, latitude)
) STORED;
CREATE SPATIAL INDEX idx_addresses_location ON addresses(location);
```

---

### 4. Performance Optimization

**Current Bottlenecks:**

1. **N+1 Query Problem:**

```php
// Current implementation
$contacts = Contact::search($term)->get();
foreach ($contacts as $contact) {
    $contact->groups;     // N queries
    $contact->addresses;  // N queries
    $contact->company;    // N queries
}
```

**Solution: Eager Loading**

```php
$contacts = Contact::search($term)
    ->with([
        'groups:id,name',
        'addresses' => fn($q) => $q->where('is_past_address', false),
        'company:id,name',
        'labels:id,name'
    ])
    ->get();
```

2. **Computed Fields Performance:**

Current: Calculate on every query

```php
// Every search must join and aggregate
$contact->calls()->max('called_at');
$contact->notes()->max('created_at');
```

**Solution: Cached Computed Fields**

```php
// Add to contacts table
ALTER TABLE contacts
ADD COLUMN last_contact_date TIMESTAMP NULL,
ADD COLUMN interaction_count INT DEFAULT 0;

// Update via observers
class ContactObserver
{
    public function created(Call $call): void
    {
        $call->contact()->update([
            'last_contact_date' => max(
                $call->called_at,
                $call->contact->last_contact_date
            ),
            'interaction_count' => DB::raw('interaction_count + 1')
        ]);
    }
}
```

3. **Scout Performance:**

- ✅ Already uses Meilisearch/Typesense (fast)
- ⚠️ Not indexed: groups, labels, location, job
- ⚠️ No faceted search support

**Recommendations:**

```php
// Expand searchable fields
public function toSearchableArray(): array
{
    return [
        'first_name' => $this->first_name,
        'last_name' => $this->last_name,
        // Add structured attributes for filtering
        'groups' => $this->groups->pluck('name')->toArray(),
        'labels' => $this->labels->pluck('name')->toArray(),
        'city' => $this->addresses
            ->where('is_past_address', false)
            ->pluck('city')
            ->first(),
        'company_name' => $this->company?->name,
        'job_position' => $this->job_position,
        // Add computed fields
        'last_contact_date' => $this->last_contact_date?->timestamp,
        'interaction_count' => $this->interaction_count,
    ];
}
```

4. **Caching Strategy:**

```php
// Cache expensive queries
class ContactSearchService
{
    public function search(array $criteria): Collection
    {
        $cacheKey = 'search:' . md5(json_encode($criteria));

        return Cache::remember($cacheKey, 300, function () use ($criteria) {
            return $this->executeSearch($criteria);
        });
    }
}
```

**Performance Targets:**

| Operation                       | Current | Target |
| ------------------------------- | ------- | ------ |
| Simple name search              | <100ms  | <50ms  |
| Multi-criteria (3 filters)      | N/A     | <200ms |
| Geographic search (50 miles)    | N/A     | <300ms |
| Relationship traversal (2 hops) | N/A     | <500ms |
| Result set (100 contacts)       | ~200ms  | <150ms |

---

## Proposed MCP Tools

Based on gap analysis, these tools are needed:

### 1. Advanced Contact Search

**Tool:** `monica_search_contacts_advanced`

**Parameters:**

```typescript
{
  vault_id: string,              // Required: vault context
  search_term?: string,          // Optional: name fuzzy search
  filters?: {
    groups?: string[],           // Group IDs
    labels?: string[],           // Label IDs
    company_id?: string,         // Company ID
    job_title?: string,          // Job title (fuzzy)
    city?: string,               // City name (fuzzy)
    country?: string,            // Country
    location_radius?: {          // Geographic search
      center_lat: number,
      center_lng: number,
      miles: number
    },
    relationship_type?: string[], // Work, family, friend
    last_contact_days?: number,  // Haven't contacted in X days
    min_interactions?: number,   // Minimum interaction count
    age_range?: {                // Age filtering
      min?: number,
      max?: number
    },
    has_birthday_soon?: number   // Birthday within X days
  },
  sort?: {
    field: string,               // name, last_contact, interactions
    direction: 'asc' | 'desc'
  },
  limit?: number,                // Default: 50
  offset?: number                // For pagination
}
```

**Response:**

```typescript
{
  contacts: [
    {
      id: string,
      name: string,
      avatar_url?: string,
      company?: string,
      job_position?: string,
      groups: string[],
      labels: string[],
      current_address?: {
        city: string,
        country: string,
        distance_miles?: number  // If radius search
      },
      last_contact_date?: string,
      interaction_count: number,
      url: string
    }
  ],
  total: number,
  filters_applied: string[],
  suggestions?: string[]  // For no results
}
```

### 2. Geographic Contact Search

**Tool:** `monica_contacts_nearby`

**Parameters:**

```typescript
{
  vault_id: string,
  center: {
    latitude: number,
    longitude: number
  } | 'user_address' | {contact_id: string},
  radius_miles: number,          // Default: 25
  filters?: {                    // Same as advanced search
    groups?: string[],
    labels?: string[]
  }
}
```

### 3. Relationship Query

**Tool:** `monica_contacts_by_relationship`

**Parameters:**

```typescript
{
  vault_id: string,
  relationship_path: {
    from_contact_id: string,     // Starting contact
    relationship_type: string[],  // Path: ['child', 'parent']
    max_hops: number             // Default: 2
  } | {
    // Predefined queries
    query_type: 'colleagues_at_company' |
                'family_of_type' |
                'friends_of_friends',
    company_id?: string,
    relationship_type?: string
  }
}
```

### 4. Neglected Contacts

**Tool:** `monica_contacts_neglected`

**Parameters:**

```typescript
{
  vault_id: string,
  min_days_since_contact: number,  // Default: 90
  groups?: string[],               // Filter by groups
  exclude_labels?: string[],       // Exclude (e.g., "archived")
  sort_by: 'last_contact' | 'interaction_frequency',
  limit?: number
}
```

### 5. Contact Analytics

**Tool:** `monica_contact_analytics`

**Parameters:**

```typescript
{
  vault_id: string,
  analytics_type: 'summary' |
                  'by_group' |
                  'by_location' |
                  'by_company' |
                  'interaction_trends',
  time_range?: {
    start: string,  // ISO date
    end: string
  }
}
```

---

## Implementation Roadmap

### Phase 1: Foundation (2-3 weeks)

**Goals:**

- Add computed fields to Contact model
- Create basic multi-criteria search service
- Implement geographic distance calculation

**Tasks:**

1. Add database fields:

   ```sql
   ALTER TABLE contacts
   ADD COLUMN last_contact_date TIMESTAMP NULL,
   ADD COLUMN interaction_count INT DEFAULT 0;
   ```

2. Create observers to maintain computed fields:
   - `CallObserver`, `NoteObserver`, `LifeEventObserver`

3. Create `SearchContactsAdvanced` service:
   - Support groups, labels, company filtering
   - Pagination and sorting

4. Create `GeographicSearchService`:
   - Haversine distance calculation
   - Radius filtering
   - Bounding box optimization

**MCP Tools:**

- `monica_search_contacts_advanced` (basic version)

---

### Phase 2: Indexing & Performance (2 weeks)

**Goals:**

- Expand Scout indexing to support filtering
- Add spatial indexes
- Optimize queries with eager loading

**Tasks:**

1. Update `Contact::toSearchableArray()`:
   - Include groups, labels, location, job
   - Include computed fields

2. Add spatial indexes (database-specific):
   - PostgreSQL: GIST index
   - MySQL: SPATIAL index

3. Optimize search services:
   - Eager load relationships
   - Use query caching
   - Batch processing for large results

4. Performance testing:
   - Test with 10,000+ contacts
   - Profile slow queries
   - Add database indexes

**MCP Tools:**

- `monica_contacts_nearby`
- `monica_contact_analytics` (basic)

---

### Phase 3: Advanced Queries (2-3 weeks)

**Goals:**

- Relationship graph traversal
- Temporal queries
- Natural language support (MCP layer)

**Tasks:**

1. Create `RelationshipGraphService`:
   - Multi-hop traversal
   - Semantic relationship types
   - Path finding algorithms

2. Create `TemporalSearchService`:
   - Neglected contacts
   - Interaction trends
   - Time-range filtering

3. Add interest/hobby data model (optional):
   - `contact_interests` table
   - Integration with quick facts

4. MCP server enhancements:
   - Natural language query parser
   - Confidence scoring
   - Disambiguation logic

**MCP Tools:**

- `monica_contacts_by_relationship`
- `monica_contacts_neglected`
- `monica_contact_analytics` (full)

---

### Phase 4: Polish & Optimization (1-2 weeks)

**Goals:**

- Caching strategy
- Error handling
- Documentation and examples

**Tasks:**

1. Implement caching:
   - Query result caching (5-15 minutes)
   - Metadata caching (groups, labels, types)

2. Enhanced error handling:
   - No results suggestions
   - Query correction (typo detection)
   - Alternative filters

3. Comprehensive testing:
   - Unit tests for all services
   - Integration tests for MCP tools
   - Performance benchmarks

4. Documentation:
   - API documentation
   - Usage examples
   - Best practices guide

---

## Success Metrics

### Functional Metrics

- ✅ Support all 5 example scenarios
- ✅ 95%+ accuracy for name fuzzy matching
- ✅ Geographic search within 1% distance accuracy
- ✅ Multi-criteria filters (up to 5 dimensions)
- ✅ Relationship queries (up to 3 hops)

### Performance Metrics

| Metric                     | Target | Measurement       |
| -------------------------- | ------ | ----------------- |
| Simple search              | <100ms | P95 response time |
| Multi-criteria (3 filters) | <200ms | P95 response time |
| Geographic search          | <300ms | P95 response time |
| Relationship traversal     | <500ms | P95 response time |
| Large result sets (100+)   | <500ms | P95 response time |

### User Experience Metrics

- 90%+ query success rate (no errors)
- 80%+ query satisfaction (found desired contacts)
- <3 refinement attempts per search on average
- 95%+ disambiguation success rate

---

## Risk Assessment

### High Risk: Performance at Scale

**Risk:** Geographic and relationship queries may be slow with 10,000+ contacts

**Mitigation:**

- Implement spatial indexing
- Use bounding box pre-filtering
- Cache expensive calculations
- Add pagination to all queries

**Fallback:**

- Limit radius searches to reasonable distances (<500 miles)
- Limit relationship traversal depth (max 3 hops)
- Background processing for analytics

---

### Medium Risk: Data Quality

**Risk:** Missing or incomplete address data affects geographic search

**Mitigation:**

- Graceful handling of missing coordinates
- Fallback to city/country matching
- Suggest geocoding to users
- Clear error messages

---

### Medium Risk: Complexity

**Risk:** Natural language parsing may misinterpret queries

**Mitigation:**

- Confidence scoring on all resolutions
- Disambiguation prompts
- Suggest query refinements
- Allow manual filter specification

---

### Low Risk: Privacy

**Risk:** Relationship queries might expose unintended connections

**Mitigation:**

- All queries respect vault permissions
- No cross-vault queries
- Audit logging for sensitive queries
- Clear privacy documentation

---

## Recommendations

### Immediate (Phase 1)

1. **Add computed fields to Contact model:**
   - `last_contact_date`
   - `interaction_count`
   - Essential for temporal queries

2. **Create multi-criteria search service:**
   - Support groups, labels, company filtering
   - Foundation for all advanced searches

3. **Implement geographic distance calculation:**
   - Haversine formula
   - Bounding box optimization
   - Critical for location-based queries

### Near-term (Phase 2-3)

4. **Expand Scout indexing:**
   - Include groups, labels, location, job
   - Enables faceted search
   - Improves performance

5. **Create relationship graph service:**
   - Multi-hop traversal
   - Semantic relationship types
   - Enables workplace/family queries

6. **Add interest/hobby data model:**
   - Structured interest tracking
   - Integration with quick facts
   - Enables hobby-based searches

### Long-term (Phase 4+)

7. **Advanced analytics:**
   - Interaction trends
   - Relationship insights
   - Predictive suggestions

8. **ML-powered features:**
   - Automatic interest extraction from notes
   - Relationship type inference
   - Duplicate detection

9. **Voice-optimized:**
   - Natural language query understanding
   - Conversational refinement
   - Proactive suggestions

---

## Conclusion

Monica has a solid foundation for basic contact search, but significant gaps exist for the complex, multi-dimensional queries that users would naturally express through a conversational AI assistant.

**Key Takeaways:**

1. **Data is Rich, Access is Limited:**
   - Monica stores comprehensive contact data
   - Current search only accesses name fields
   - Need services to query across relationships, location, time

2. **Performance Foundation is Strong:**
   - Laravel Scout provides fast text search
   - Eloquent ORM with proper indexes is efficient
   - Main need: expand indexed fields, add computed columns

3. **Clear Implementation Path:**
   - 4 phases over 8-10 weeks
   - Incremental delivery (MVP → full features)
   - Low risk, high value

4. **MCP Integration is Straightforward:**
   - Services provide structured queries
   - MCP handles natural language parsing
   - Clear separation of concerns

**Next Steps:**

1. Review and approve this analysis
2. Prioritize Phase 1 implementation
3. Create detailed user stories for:
   - `monica_search_contacts_advanced`
   - `monica_contacts_nearby`
   - `monica_contacts_neglected`
4. Begin database schema updates (computed fields)
5. Implement `SearchContactsAdvanced` service

---

**Document Status:** Complete  
**Last Updated:** 2026-02-08  
**Next Review:** After Phase 1 completion
