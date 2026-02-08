# Relationship Network Analysis Scenario

**Analysis Date:** 2026-02-08  
**Epic:** EPIC_02 - Monica MCP Server  
**Scenario:** Exploring Relationship Networks  
**Status:** Analysis Complete

---

## Executive Summary

This analysis examines Monica's capabilities for **relationship network exploration and analysis** - a critical use case for understanding social connections, finding common friends, mapping professional networks, and identifying relationship clusters. The goal is to enable natural language queries like "Show me how Alice and Bob are connected" or "Find common friends between two people" through the MCP server.

**Key Finding:** Monica has a **basic relationship system** but lacks advanced graph traversal, network analysis, and multi-hop connection discovery capabilities. Significant enhancements are needed to support sophisticated relationship network queries.

---

## User Scenarios

### Scenario 1: Direct Connection Discovery

**User Query:** "Show me how Alice and Bob are connected"

**Expected Behavior:**

- Find shortest path between two contacts
- Display relationship chain (Alice → Carol → Bob)
- Show relationship types for each link (friend, colleague, family)
- Indicate relationship strength/quality

### Scenario 2: Common Friends/Connections

**User Query:** "Find common friends between me and Sarah"

**Expected Behavior:**

- Identify mutual connections between two contacts
- Group by relationship type (mutual friends vs mutual colleagues)
- Show connection strength or frequency of interaction
- Suggest potential introductions

### Scenario 3: Network Mapping by Attribute

**User Query:** "Map my professional network by company"

**Expected Behavior:**

- Filter relationships by attribute (company, location, profession)
- Visualize clusters (all people at Google, all in Seattle)
- Show cross-cluster connections
- Identify key connectors

### Scenario 4: Relationship Clustering

**User Query:** "Identify my relationship groups/clusters"

**Expected Behavior:**

- Detect communities using graph algorithms
- Name clusters based on common attributes (college friends, work team)
- Show inter-cluster bridges
- Measure cluster cohesion

### Scenario 5: Friend-of-Friend Discovery

**User Query:** "Who could introduce me to people at Microsoft?"

**Expected Behavior:**

- Find 2nd-degree connections matching criteria
- Show introduction path (You → Friend → Target)
- Rank by relationship strength
- Suggest best introducer

### Scenario 6: Relationship Timeline

**User Query:** "Visualize relationship strength with Emma over time"

**Expected Behavior:**

- Show interaction frequency timeline
- Plot calls, meetings, notes, gifts over time
- Identify relationship trends (growing closer, drifting apart)
- Highlight important events

---

## Current System Analysis

### 1. Existing Data Model

Monica has a **three-tier relationship system**:

#### Level 1: Relationship Group Types

```php
// Table: relationship_group_types
{
    id: integer (PK)
    account_id: foreign key → accounts
    name: string (nullable)
    name_translation_key: string (e.g., "account.relationship_type_group_love")
    type: string (TYPE_LOVE, TYPE_FAMILY, TYPE_WORK, TYPE_FRIEND)
    can_be_deleted: boolean
}
```

**Purpose:** High-level categorization (Family, Love, Work, Friends)

#### Level 2: Relationship Types

```php
// Table: relationship_types
{
    id: integer (PK)
    relationship_group_type_id: foreign key → relationship_group_types
    name: string (nullable, e.g., "Father")
    name_translation_key: string
    name_reverse_relationship: string (e.g., "Son")
    name_reverse_relationship_translation_key: string
    type: string (TYPE_LOVE = "family", TYPE_CHILD = "child")
    can_be_deleted: boolean
}
```

**Purpose:** Specific relationship labels with bidirectional names (Father ↔ Son)

#### Level 3: Relationships

```php
// Table: relationships
{
    id: integer (PK)
    relationship_type_id: foreign key → relationship_types
    contact_id: foreign key → contacts
    related_contact_id: foreign key → contacts
}
```

**Purpose:** Actual relationships between contacts

**Key Insight:** Relationships are stored as **directed edges** in a graph structure.

### 2. Existing Services

#### SetRelationship Service

**File:** `app/Domains/Contact/ManageRelationships/Services/SetRelationship.php`

**Capabilities:**

- Create relationship between two contacts
- Requires explicit relationship type
- Syncs without detaching (allows multiple relationships)
- **No automatic inverse relationship** (must be created separately)

**Limitations:**

- ❌ No relationship strength/quality metrics
- ❌ No validation for relationship cycles
- ❌ No duplicate relationship detection
- ❌ No relationship history tracking

#### UnsetRelationship Service

**File:** `app/Domains/Contact/ManageRelationships/Services/UnsetRelationship.php`

**Capabilities:**

- Remove relationship between contacts
- Requires relationship ID

### 3. Existing ViewHelpers

#### ModuleRelationshipViewHelper

**File:** `app/Domains/Contact/ManageRelationships/Web/ViewHelpers/ModuleRelationshipViewHelper.php`

**Capabilities:**

- Display all relationships for a contact
- Groups by relationship type
- Shows bidirectional relationships correctly
- Filters out soft-deleted contacts

**Query Pattern:**

```php
// Direct relationships only - NO graph traversal
DB::table('relationships')
    ->where(function ($query) use ($contact) {
        $query->where('relationships.contact_id', $contact->id)
            ->orWhere('relationships.related_contact_id', $contact->id);
    })
```

**Limitations:**

- ❌ Only shows direct (1-hop) relationships
- ❌ No multi-hop traversal (friends-of-friends)
- ❌ No path-finding between contacts
- ❌ No common connection discovery

#### ModuleFamilySummaryViewHelper

**File:** `app/Domains/Contact/ManageRelationships/Web/ViewHelpers/ModuleFamilySummaryViewHelper.php`

**Capabilities:**

- Shows spouse/partner relationships
- Shows children relationships
- Specialized for family tree visualization

**Limitations:**

- ❌ Limited to 2 relationship types (love + child)
- ❌ No multi-generation family tree (grandparents, cousins)
- ❌ No sibling relationship inference

### 4. Relationship Model

**File:** `app/Models/Contact.php`

**Eloquent Relationship:**

```php
public function relationships(): BelongsToMany
{
    return $this->belongsToMany(
        Contact::class,
        'relationships',  // pivot table
        'contact_id',     // foreign key
        'related_contact_id' // related key
    );
}
```

**Key Insight:** Uses `BelongsToMany` but **not using pivot data** for relationship metadata (strength, notes, start date, etc.)

---

## Gap Analysis

### 🔴 Critical Gaps

#### 1. **No Graph Traversal Capabilities**

**Problem:** Cannot find paths between contacts beyond 1 hop

**Missing:**

- Breadth-First Search (BFS) for shortest path
- Depth-First Search (DFS) for all paths
- Dijkstra's algorithm for weighted paths
- Graph database or recursive CTE queries

**Impact:** Cannot answer queries like:

- "How am I connected to X?"
- "Find shortest path between A and B"
- "Show all paths connecting these two people"

#### 2. **No Common Connection Discovery**

**Problem:** Cannot find mutual friends/contacts

**Missing:**

- Set intersection queries
- Common neighbor algorithms
- Relationship overlap detection

**Impact:** Cannot answer:

- "Who do Sarah and I both know?"
- "Find common connections between teams"

#### 3. **No Relationship Strength Metrics**

**Problem:** All relationships are binary (exists or doesn't exist)

**Missing:**

- Interaction frequency tracking
- Relationship quality scoring
- Closeness metrics
- Temporal relationship strength

**Impact:** Cannot:

- Rank connections by importance
- Identify strong vs weak ties
- Track relationship health over time

#### 4. **No Network Analysis Algorithms**

**Problem:** Cannot detect communities or clusters

**Missing:**

- Community detection (Louvain, Modularity)
- Centrality measures (betweenness, degree, closeness)
- Clustering coefficient
- Network density calculations

**Impact:** Cannot:

- Identify relationship groups automatically
- Find key connectors/influencers
- Measure network cohesion

### 🟡 Moderate Gaps

#### 5. **Limited Relationship Metadata**

**Current:** Only stores relationship type  
**Missing:**

- Start date (when relationship began)
- End date (for past relationships)
- Relationship notes/context
- Confidence level (how certain is this relationship?)
- Source (how was this relationship recorded?)

#### 6. **No Relationship History**

**Current:** No audit trail for relationships  
**Missing:**

- Relationship change history
- Temporal relationship queries ("who was my boss in 2022?")
- Relationship lifecycle tracking

#### 7. **No Multi-Vault Relationship Support**

**Current:** Relationships limited to single vault  
**Missing:**

- Cross-vault relationships (work contacts linked to personal contacts)
- Vault-aware path finding
- Permission-scoped network queries

### 🟢 Minor Gaps

#### 8. **No Relationship Visualization Data**

**Current:** No graph layout/coordinates  
**Missing:**

- Graph layout algorithms (force-directed, hierarchical)
- Node positioning data
- Visual clustering data

#### 9. **No Relationship Inference**

**Current:** All relationships must be manually created  
**Missing:**

- Transitive relationship inference (siblings via parents)
- Relationship suggestion based on patterns
- Conflicting relationship detection

---

## Proposed MCP Tools

### 🔍 Tool Category 1: Relationship Graph Queries (5 tools)

#### Tool 1: `monica_relationship_find_path`

**Purpose:** Find connection path(s) between two contacts

**Parameters:**

```json
{
  "vault_id": "uuid",
  "contact_id_from": "uuid",
  "contact_id_to": "uuid",
  "max_hops": 5,
  "algorithm": "shortest|all|strongest",
  "relationship_types": ["friend", "family", "colleague"]
}
```

**Returns:**

```json
{
  "paths": [
    {
      "length": 3,
      "strength": 0.85,
      "path": [
        {
          "contact": { "id": "...", "name": "Alice" },
          "relationship": { "type": "friend", "since": "2020-01-15" }
        },
        {
          "contact": { "id": "...", "name": "Bob" },
          "relationship": { "type": "colleague", "since": "2021-03-10" }
        },
        {
          "contact": { "id": "...", "name": "Carol" }
        }
      ]
    }
  ],
  "total_paths": 3,
  "no_path_found": false
}
```

**Implementation:**

- Use recursive CTE queries (PostgreSQL/MySQL 8+) or iterative BFS
- Cache frequently queried paths
- Limit max depth to prevent infinite loops

---

#### Tool 2: `monica_relationship_find_common`

**Purpose:** Find common connections between two contacts

**Parameters:**

```json
{
  "vault_id": "uuid",
  "contact_id_1": "uuid",
  "contact_id_2": "uuid",
  "relationship_types": ["friend", "colleague"],
  "min_strength": 0.5,
  "limit": 50
}
```

**Returns:**

```json
{
  "common_contacts": [
    {
      "contact": { "id": "...", "name": "David" },
      "relationship_to_contact_1": {
        "type": "friend",
        "strength": 0.9,
        "since": "2019-05-20"
      },
      "relationship_to_contact_2": {
        "type": "colleague",
        "strength": 0.7,
        "since": "2020-08-15"
      }
    }
  ],
  "total": 12
}
```

**SQL Pattern:**

```sql
SELECT DISTINCT c.*
FROM relationships r1
JOIN relationships r2 ON r1.related_contact_id = r2.related_contact_id
WHERE r1.contact_id = :contact_1
  AND r2.contact_id = :contact_2
```

---

#### Tool 3: `monica_relationship_network_expand`

**Purpose:** Get all contacts within N degrees of separation

**Parameters:**

```json
{
  "vault_id": "uuid",
  "contact_id": "uuid",
  "degrees": 2,
  "relationship_types": [],
  "include_metadata": true
}
```

**Returns:**

```json
{
  "network": {
    "nodes": [
      {
        "contact": { "id": "...", "name": "Alice" },
        "degree": 0
      },
      {
        "contact": { "id": "...", "name": "Bob" },
        "degree": 1
      }
    ],
    "edges": [
      {
        "from": "alice-id",
        "to": "bob-id",
        "relationship_type": "friend",
        "strength": 0.8
      }
    ]
  },
  "statistics": {
    "total_nodes": 45,
    "total_edges": 78,
    "average_degree": 3.5
  }
}
```

---

#### Tool 4: `monica_relationship_filter_network`

**Purpose:** Filter relationship network by attributes

**Parameters:**

```json
{
  "vault_id": "uuid",
  "contact_id": "uuid",
  "filters": {
    "company": "Google",
    "location": "Seattle",
    "has_label": ["VIP", "Tech"],
    "relationship_type": "colleague"
  },
  "degrees": 2
}
```

**Returns:** Same structure as `network_expand` but filtered

**Use Cases:**

- "Show my network at Microsoft"
- "Find all friends in Seattle"
- "Map my professional network by company"

---

#### Tool 5: `monica_relationship_suggest_introduction`

**Purpose:** Find 2nd-degree connections matching criteria

**Parameters:**

```json
{
  "vault_id": "uuid",
  "contact_id": "uuid",
  "criteria": {
    "company": "Microsoft",
    "job_title_contains": "Engineer",
    "has_skill": "Machine Learning"
  },
  "limit": 20
}
```

**Returns:**

```json
{
  "suggestions": [
    {
      "target_contact": { "id": "...", "name": "Sarah" },
      "introducer": { "id": "...", "name": "Tom" },
      "path": "You → Tom (colleague) → Sarah (friend)",
      "match_score": 0.92,
      "introducer_relationship_strength": 0.85
    }
  ]
}
```

---

### 📊 Tool Category 2: Network Analysis (4 tools)

#### Tool 6: `monica_relationship_detect_clusters`

**Purpose:** Identify relationship communities/groups

**Parameters:**

```json
{
  "vault_id": "uuid",
  "contact_id": "uuid",
  "algorithm": "modularity|louvain|label_propagation",
  "min_cluster_size": 3
}
```

**Returns:**

```json
{
  "clusters": [
    {
      "id": 1,
      "name": "College Friends",
      "size": 15,
      "cohesion": 0.78,
      "members": [{ "id": "...", "name": "Alice" }],
      "common_attributes": {
        "education": "MIT",
        "age_range": "28-32"
      }
    }
  ],
  "inter_cluster_bridges": [
    {
      "contact": { "id": "...", "name": "Bob" },
      "bridges_clusters": [1, 3],
      "betweenness_centrality": 0.65
    }
  ]
}
```

**Algorithm Options:**

- **Modularity optimization:** Maximizes within-cluster density
- **Louvain method:** Multi-resolution community detection
- **Label propagation:** Fast, approximate clustering

---

#### Tool 7: `monica_relationship_centrality_analysis`

**Purpose:** Identify key connectors in network

**Parameters:**

```json
{
  "vault_id": "uuid",
  "contact_id": "uuid",
  "metrics": ["degree", "betweenness", "closeness", "eigenvector"],
  "limit": 20
}
```

**Returns:**

```json
{
  "centrality_scores": [
    {
      "contact": { "id": "...", "name": "Alice" },
      "degree_centrality": 0.45,
      "betweenness_centrality": 0.32,
      "closeness_centrality": 0.67,
      "role": "connector"
    }
  ],
  "network_summary": {
    "average_degree": 5.2,
    "diameter": 6,
    "density": 0.15
  }
}
```

**Metrics:**

- **Degree:** Number of direct connections
- **Betweenness:** How often contact appears on shortest paths (bridge)
- **Closeness:** Average distance to all other contacts
- **Eigenvector:** Connections to well-connected people

---

#### Tool 8: `monica_relationship_strength_timeline`

**Purpose:** Track relationship strength over time

**Parameters:**

```json
{
  "vault_id": "uuid",
  "contact_id": "uuid",
  "other_contact_id": "uuid",
  "start_date": "2020-01-01",
  "end_date": "2023-12-31",
  "granularity": "month"
}
```

**Returns:**

```json
{
  "timeline": [
    {
      "period": "2020-01",
      "strength_score": 0.65,
      "interaction_count": 12,
      "interactions": {
        "calls": 5,
        "notes": 4,
        "meetings": 3
      }
    }
  ],
  "trend": "increasing",
  "average_strength": 0.72,
  "significant_events": [
    {
      "date": "2020-06-15",
      "type": "life_event",
      "description": "Attended wedding together"
    }
  ]
}
```

**Strength Calculation:**

```
strength = (
  call_frequency * 0.3 +
  note_frequency * 0.2 +
  meeting_frequency * 0.3 +
  recency * 0.2
) normalized to [0, 1]
```

---

#### Tool 9: `monica_relationship_network_summary`

**Purpose:** Get high-level network statistics

**Parameters:**

```json
{
  "vault_id": "uuid",
  "contact_id": "uuid"
}
```

**Returns:**

```json
{
  "network_size": {
    "total_contacts": 234,
    "direct_connections": 45,
    "2nd_degree": 189
  },
  "relationship_distribution": {
    "family": 12,
    "friends": 28,
    "colleagues": 35,
    "acquaintances": 159
  },
  "network_health": {
    "average_relationship_strength": 0.68,
    "active_relationships": 32,
    "dormant_relationships": 13,
    "density": 0.18
  },
  "top_connectors": [{ "name": "Alice", "connections": 23 }]
}
```

---

### 🔗 Tool Category 3: Relationship Strength (2 tools)

#### Tool 10: `monica_relationship_calculate_strength`

**Purpose:** Calculate relationship strength based on interactions

**Parameters:**

```json
{
  "vault_id": "uuid",
  "contact_id": "uuid",
  "other_contact_id": "uuid",
  "time_window_days": 365
}
```

**Returns:**

```json
{
  "strength_score": 0.78,
  "components": {
    "interaction_frequency": 0.82,
    "recency": 0.68,
    "diversity": 0.85,
    "emotional_closeness": 0.75
  },
  "interactions_summary": {
    "calls": 24,
    "notes": 15,
    "meetings": 8,
    "gifts": 2,
    "last_interaction": "2023-11-15"
  },
  "recommendation": "Strong relationship - maintain regular contact"
}
```

---

#### Tool 11: `monica_relationship_rank_by_strength`

**Purpose:** Rank all relationships by strength

**Parameters:**

```json
{
  "vault_id": "uuid",
  "contact_id": "uuid",
  "relationship_types": ["friend", "family"],
  "limit": 50
}
```

**Returns:**

```json
{
  "ranked_relationships": [
    {
      "contact": { "id": "...", "name": "Alice" },
      "strength": 0.92,
      "rank": 1,
      "relationship_type": "friend",
      "trend": "stable"
    }
  ]
}
```

---

## Implementation Strategy

### Phase 1: Foundation (2-3 weeks)

**Goal:** Basic graph traversal capabilities

**Tasks:**

1. **Implement BFS/DFS algorithms** for path finding
   - Create `RelationshipGraphService` class
   - Support both PostgreSQL recursive CTEs and iterative approaches
   - Handle vault permissions correctly

2. **Add `monica_relationship_find_path` tool**
   - Shortest path between two contacts
   - All paths with max depth limit

3. **Add `monica_relationship_find_common` tool**
   - Common connections discovery
   - Set intersection queries

4. **Add relationship strength calculation**
   - Create `RelationshipStrengthCalculator` helper
   - Formula: `strength = f(calls, notes, meetings, recency)`
   - Cache strength scores in Redis

**Deliverables:**

- ✅ Can answer "How are Alice and Bob connected?"
- ✅ Can answer "Who do Sarah and I both know?"
- ✅ Basic relationship strength metrics

---

### Phase 2: Network Expansion (2 weeks)

**Goal:** Multi-degree network exploration

**Tasks:**

1. **Implement `monica_relationship_network_expand` tool**
   - N-degree network expansion
   - Graph data structure output (nodes + edges)

2. **Implement `monica_relationship_filter_network` tool**
   - Attribute-based filtering (company, location, labels)
   - Combined with network expansion

3. **Add `monica_relationship_suggest_introduction` tool**
   - 2nd-degree connection matching
   - Ranking by match criteria + relationship strength

**Deliverables:**

- ✅ Can map extended networks (2-3 degrees)
- ✅ Can filter networks by attributes
- ✅ Can find introduction opportunities

---

### Phase 3: Network Analytics (3 weeks)

**Goal:** Advanced graph algorithms

**Tasks:**

1. **Implement clustering algorithms**
   - Community detection (Louvain method)
   - Label propagation for fast approximate clustering
   - Create `monica_relationship_detect_clusters` tool

2. **Implement centrality measures**
   - Degree, betweenness, closeness, eigenvector centrality
   - Identify bridges and connectors
   - Create `monica_relationship_centrality_analysis` tool

3. **Add network summary statistics**
   - Create `monica_relationship_network_summary` tool
   - Calculate density, diameter, clustering coefficient

**Deliverables:**

- ✅ Automatic relationship group detection
- ✅ Key connector identification
- ✅ Network health metrics

---

### Phase 4: Temporal Analysis (2 weeks)

**Goal:** Relationship dynamics over time

**Tasks:**

1. **Implement temporal relationship strength**
   - Track interaction frequency over time
   - Create `monica_relationship_strength_timeline` tool

2. **Add relationship ranking**
   - Create `monica_relationship_rank_by_strength` tool
   - Sort by current strength + trend

3. **Detect relationship changes**
   - Identify strengthening/weakening relationships
   - Alert on dormant relationships

**Deliverables:**

- ✅ Relationship strength over time
- ✅ Trend detection
- ✅ Dormant relationship alerts

---

## Technical Considerations

### 1. Graph Traversal Performance

**Challenge:** Graph queries can be slow on large networks

**Solutions:**

#### Option A: Recursive CTEs (PostgreSQL/MySQL 8+)

```sql
WITH RECURSIVE relationship_path AS (
  -- Base case: direct relationships
  SELECT
    contact_id,
    related_contact_id,
    relationship_type_id,
    ARRAY[contact_id] AS path,
    1 AS depth
  FROM relationships
  WHERE contact_id = :start_contact_id

  UNION

  -- Recursive case: follow relationships
  SELECT
    r.contact_id,
    r.related_contact_id,
    r.relationship_type_id,
    path || r.contact_id,
    depth + 1
  FROM relationships r
  JOIN relationship_path rp ON r.contact_id = rp.related_contact_id
  WHERE depth < :max_depth
    AND NOT (r.related_contact_id = ANY(path)) -- prevent cycles
)
SELECT * FROM relationship_path
WHERE related_contact_id = :target_contact_id;
```

**Pros:**

- Database-native solution
- Good performance for small-medium graphs
- Works with existing schema

**Cons:**

- Limited by database recursion depth
- Can be slow on large graphs (1000+ nodes)
- MySQL 8.0+ or PostgreSQL only (not SQLite)

#### Option B: Graph Database (Neo4j, ArangoDB)

```cypher
// Find path between contacts
MATCH path = shortestPath(
  (alice:Contact {id: $alice_id})-[:RELATIONSHIP*..5]-(bob:Contact {id: $bob_id})
)
RETURN path
```

**Pros:**

- Blazing fast for graph queries
- Native graph algorithms (PageRank, community detection)
- Scales to millions of nodes

**Cons:**

- Additional infrastructure (separate database)
- Data sync complexity
- Steeper learning curve

#### Option C: In-Memory Graph (Recommended for MVP)

```php
class RelationshipGraphService
{
    private array $adjacencyList = [];

    public function buildGraph(string $vaultId): void
    {
        $relationships = DB::table('relationships')
            ->join('contacts', 'relationships.contact_id', '=', 'contacts.id')
            ->where('contacts.vault_id', $vaultId)
            ->get();

        foreach ($relationships as $rel) {
            $this->adjacencyList[$rel->contact_id][] = [
                'target' => $rel->related_contact_id,
                'type' => $rel->relationship_type_id,
            ];
        }
    }

    public function findShortestPath(string $from, string $to): ?array
    {
        // BFS implementation
        $queue = [[$from]];
        $visited = [$from => true];

        while (!empty($queue)) {
            $path = array_shift($queue);
            $node = end($path);

            if ($node === $to) {
                return $path;
            }

            foreach ($this->adjacencyList[$node] ?? [] as $neighbor) {
                if (!isset($visited[$neighbor['target']])) {
                    $visited[$neighbor['target']] = true;
                    $newPath = array_merge($path, [$neighbor['target']]);
                    $queue[] = $newPath;
                }
            }
        }

        return null; // No path found
    }
}
```

**Pros:**

- Simple implementation
- Fast for small-medium graphs (<1000 nodes)
- No additional dependencies
- Works with all databases

**Cons:**

- Memory intensive for large graphs
- Requires graph rebuild for each query
- Need caching strategy

**Recommendation:** Start with **Option C (In-Memory)** for MVP, evaluate **Option A (Recursive CTE)** for production, consider **Option B (Graph DB)** for scale.

---

### 2. Caching Strategy

**Key Metrics to Cache:**

- Frequently queried paths (TTL: 1 hour)
- Relationship strength scores (TTL: 1 day)
- Network statistics (TTL: 1 week)

**Implementation:**

```php
// Cache path queries
Cache::remember(
    "relationship_path:{$vaultId}:{$fromId}:{$toId}",
    3600,
    fn() => $this->findPath($fromId, $toId)
);

// Invalidate on relationship changes
Event::listen(RelationshipCreated::class, function ($event) {
    Cache::tags(['relationships', "vault:{$event->vaultId}"])->flush();
});
```

---

### 3. Permission Handling

**Challenge:** Relationship queries must respect vault permissions

**Solution:**

```php
// Every relationship query MUST filter by vault
$relationships = DB::table('relationships')
    ->join('contacts as c1', 'relationships.contact_id', '=', 'c1.id')
    ->join('contacts as c2', 'relationships.related_contact_id', '=', 'c2.id')
    ->where('c1.vault_id', $vaultId)
    ->where('c2.vault_id', $vaultId)
    ->get();

// Validate user has vault access
if (!$user->vaults()->where('vaults.id', $vaultId)->exists()) {
    throw new NotEnoughPermissionException();
}
```

**Cross-Vault Considerations:**

- **Future enhancement:** Allow cross-vault relationship queries for account admins
- **Privacy:** Never expose relationships from vaults user can't access

---

### 4. Relationship Strength Calculation

**Proposed Formula:**

```php
class RelationshipStrengthCalculator
{
    public function calculate(Contact $contact1, Contact $contact2, int $windowDays = 365): float
    {
        $endDate = now();
        $startDate = now()->subDays($windowDays);

        // 1. Interaction Frequency (40%)
        $calls = Call::whereBetween('called_at', [$startDate, $endDate])
            ->where(function ($q) use ($contact1, $contact2) {
                $q->where('contact_id', $contact1->id)
                  ->orWhere('contact_id', $contact2->id);
            })
            ->count();

        $notes = Note::whereBetween('created_at', [$startDate, $endDate])
            ->where('contact_id', $contact1->id)
            ->where('body', 'like', "%{$contact2->name}%")
            ->count();

        $interactionScore = min(($calls * 5 + $notes * 2) / 100, 1.0);

        // 2. Recency (30%)
        $lastInteraction = max(
            Call::where('contact_id', $contact1->id)->max('called_at'),
            Note::where('contact_id', $contact1->id)->max('created_at')
        );
        $daysSince = now()->diffInDays($lastInteraction);
        $recencyScore = max(1 - ($daysSince / 365), 0);

        // 3. Relationship Type Weight (20%)
        $relationshipType = DB::table('relationships')
            ->where('contact_id', $contact1->id)
            ->where('related_contact_id', $contact2->id)
            ->first();

        $typeWeight = match($relationshipType?->type) {
            'family' => 1.0,
            'love' => 1.0,
            'friend' => 0.8,
            'colleague' => 0.6,
            default => 0.5,
        };

        // 4. Interaction Diversity (10%)
        $diversityScore = min((bool)$calls + (bool)$notes + (bool)$meetings, 1.0);

        // Weighted sum
        return (
            $interactionScore * 0.4 +
            $recencyScore * 0.3 +
            $typeWeight * 0.2 +
            $diversityScore * 0.1
        );
    }
}
```

---

## Success Metrics

### User Experience Metrics

- **Query Success Rate:** 95%+ of relationship queries return useful results
- **Response Time:** < 2 seconds for 90th percentile queries
- **Discovery Rate:** 30%+ of users discover new connections via tools

### Technical Metrics

- **Path Finding Accuracy:** 99%+ correct shortest paths
- **Cache Hit Rate:** 60%+ for relationship queries
- **Scalability:** Support networks up to 1,000 contacts with <2s response time

### Adoption Metrics

- **Tool Usage:** 40% of users use relationship tools monthly
- **Value Perception:** 8/10 user rating for "usefulness of relationship insights"

---

## Risks & Mitigations

### Risk 1: Performance on Large Networks

**Risk:** Slow queries on users with 1000+ contacts

**Mitigation:**

- Implement query timeouts (5 seconds max)
- Add pagination for large result sets
- Cache frequently queried paths
- Consider graph database for power users

### Risk 2: Privacy Concerns

**Risk:** Users worry about exposing their network structure

**Mitigation:**

- Clear documentation: all processing is local
- Vault-scoped queries only
- Opt-in for relationship insights
- Audit logs for all network queries

### Risk 3: Relationship Data Quality

**Risk:** Incomplete relationship data leads to poor insights

**Mitigation:**

- Relationship import tools (LinkedIn, Facebook)
- Relationship suggestions based on interactions
- Easy bulk relationship creation
- Data quality scoring and prompts

### Risk 4: Algorithm Complexity

**Risk:** Graph algorithms are complex to implement correctly

**Mitigation:**

- Start with simple BFS/DFS
- Use well-tested libraries (e.g., `graphp/graph` for PHP)
- Comprehensive unit tests
- Gradual rollout with beta users

---

## Alternative Approaches

### Option A: Pre-computed Graph Analytics

**Approach:** Compute network metrics offline (daily job)

**Pros:**

- Fast queries (read from cache)
- Lower real-time computational load

**Cons:**

- Stale data (max 24 hours old)
- Storage overhead
- Complexity in managing cache invalidation

### Option B: External Graph Service

**Approach:** Use dedicated graph database (Neo4j, ArangoDB)

**Pros:**

- Best performance for complex queries
- Native graph algorithms
- Scales to millions of relationships

**Cons:**

- Additional infrastructure cost
- Data sync complexity
- Increased operational burden

### Option C: Simplified Relationship Tools

**Approach:** Only implement direct relationship queries (no multi-hop)

**Pros:**

- Simple implementation
- Fast queries
- Low risk

**Cons:**

- Limited value for users
- Misses key use cases (friend-of-friend, network mapping)

**Recommendation:** Start with **in-memory graph** for MVP, evaluate **pre-computed analytics** for scale, consider **external graph service** for power users.

---

## Dependencies

### Monica Core

- **Required:** Existing relationship system (RelationshipType, Relationship models)
- **Optional enhancements:**
  - Relationship metadata fields (start_date, end_date, notes, strength_override)
  - Cross-vault relationship support
  - Relationship change audit log

### External Libraries

- **Graph library:** `graphp/graph` or custom implementation
- **Community detection:** Custom Louvain algorithm implementation
- **Caching:** Redis for relationship query cache

### Database Requirements

- **Minimum:** SQLite 3.8+ (existing)
- **Recommended:** PostgreSQL 12+ for recursive CTEs
- **Optional:** Neo4j/ArangoDB for advanced graph analytics

---

## Future Enhancements

### Phase 5+: Advanced Features

1. **Relationship Import:** LinkedIn, Facebook, Google Contacts sync
2. **Relationship Suggestions:** ML-based relationship inference
3. **Network Visualization:** Interactive graph UI component
4. **Relationship Health Dashboard:** Track relationship trends over time
5. **Multi-Vault Network:** Cross-vault relationship queries
6. **Collaborative Networks:** Shared relationship graphs between users
7. **Network-Based Recommendations:** Suggest contacts to reconnect with

---

## Conclusion

**Current State:** Monica has a basic relationship system that supports **direct (1-hop) relationships** but lacks advanced network analysis capabilities.

**Required Enhancements:**

1. ✅ **Graph Traversal:** BFS/DFS algorithms for path finding
2. ✅ **Common Connection Discovery:** Set intersection queries
3. ✅ **Relationship Strength Metrics:** Interaction-based scoring
4. ✅ **Network Analysis:** Clustering, centrality, network statistics
5. ✅ **Temporal Analysis:** Relationship strength over time

**Effort Estimate:** 9-11 weeks for full implementation

- Phase 1 (Foundation): 2-3 weeks
- Phase 2 (Network Expansion): 2 weeks
- Phase 3 (Analytics): 3 weeks
- Phase 4 (Temporal): 2 weeks
- Testing & Polish: 2 weeks

**Strategic Value:** **HIGH** - Relationship network analysis is a differentiating feature for Monica's Personal Relationship Management value proposition. Enables unique use cases (common friends, introduction paths, network mapping) that competitors don't offer.

---

**Next Steps:**

1. Review and approve this analysis
2. Create detailed tool specifications for Phase 1 tools
3. Prototype in-memory graph traversal service
4. Build MVP with `find_path` and `find_common` tools
5. User testing with beta group

---

**Document Status:** Complete  
**Last Updated:** 2026-02-08  
**Author:** OpenCode AI Assistant
