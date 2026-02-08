# Gift Tracking User Stories

**Category**: Gift Tracking  
**Phase**: 1 (MVP) - Integrated from EPIC_01  
**Priority**: High (valuable feature with infrastructure ready)  
**Story Count**: 8 stories

---

## Overview

Gift tracking enables users to manage the complete gift lifecycle: capturing ideas, tracking purchases, recording gifts given/received, and managing thank you notes. This integrates EPIC_01 (Gift Tracking System) into the MCP server, allowing natural language gift management through AI assistants.

---

## Stories

### [GT-001] Record a Gift Idea

**Phase**: 1  
**Priority**: High  
**Effort**: M

**User Story**:
As a user  
I want to capture gift ideas when I think of them  
So that I remember good gifts to give later

**Acceptance Criteria**:

- [ ] Create gift with name/description
- [ ] Link to contact (recipient)
- [ ] Set gift occasion (birthday, Christmas, anniversary)
- [ ] Set status to "idea"
- [ ] Optional: Add estimated value
- [ ] Optional: Add photo URL
- [ ] Optional: Link to life event
- [ ] Context-aware (knows which contact)
- [ ] Returns confirmation with gift ID

**Related Tools**: `monica_gift_idea_record`, `monica_gift_create`

**Example Conversations**:

```
User: "Emma mentioned she likes coffee makers. Add that as a gift idea for her birthday"
AI: "Added gift idea: Coffee maker for Emma Thompson's birthday"

User: "For John's graduation, maybe a nice watch"
AI: "Added gift idea: Watch for John Smith's graduation.
     Would you like to set a budget?"
User: "Around $200"
AI: "Set budget: $200 for John's graduation gift"
```

**Technical Details**:

```php
CreateGift::execute([
  'contact_id' => $contactId,
  'name' => 'Coffee maker',
  'gift_occasion_id' => $occasionId, // birthday
  'gift_state_id' => $ideaStateId,
  'value' => 50.00,
  'currency_id' => $currencyId,
])
```

**Dependencies**: CM-001 (contact must exist), CTX-002 (context resolution)

**Notes**:

- Uses CreateGift service from EPIC_01
- GiftOccasion and GiftState already exist in Monica
- Photos optional (Uploadcare or local storage)

---

### [GT-002] Mark Gift as Purchased

**Phase**: 1  
**Priority**: High  
**Effort**: S

**User Story**:
As a user  
I want to mark gifts as purchased  
So that I don't accidentally buy the same thing twice

**Acceptance Criteria**:

- [ ] Change gift state from "idea" to "purchased"
- [ ] Record purchase date (optional)
- [ ] Update actual value (optional)
- [ ] Record purchase location (optional)
- [ ] Context-aware (knows which gift)
- [ ] Returns confirmation

**Related Tools**: `monica_gift_mark_purchased`, `monica_gift_update`

**Example Conversations**:

```
User: "I bought the coffee maker for Emma"
AI: "Marked as purchased: Coffee maker for Emma Thompson"

User: "Bought John's watch today at Best Buy for $189"
AI: "Marked as purchased: Watch for John Smith
     - Purchase date: Today
     - Amount: $189
     - Location: Best Buy"
```

**Technical Details**:

```php
ToggleGiftPurchased::execute([
  'gift_id' => $giftId,
  'purchased_at' => now(),
  'value' => 189.00,
  'purchased_from' => 'Best Buy',
])
```

**Dependencies**: GT-001

**Notes**:

- Simple state transition
- Can undo if accidentally marked
- Triggers notification if gift linked to reminder

---

### [GT-003] Record Gift Given

**Phase**: 1  
**Priority**: High  
**Effort**: M

**User Story**:
As a user  
I want to record when I give a gift  
So that I have a history of gifts given to each person

**Acceptance Criteria**:

- [ ] Change gift state to "offered"
- [ ] Record date given
- [ ] Link to life event (optional)
- [ ] Update recipient if changed (group gift)
- [ ] Record recipient's reaction (optional)
- [ ] Context-aware
- [ ] Returns confirmation

**Related Tools**: `monica_gift_mark_given`, `monica_gift_update`

**Example Conversations**:

```
User: "Gave Emma the coffee maker at her birthday party today"
AI: "Recorded: Gave Coffee maker to Emma Thompson on February 8, 2026
     Linked to: Emma's Birthday Party (life event)"

User: "She loved it!"
AI: "Added note to gift: Emma loved the coffee maker"
```

**Technical Details**:

```php
ToggleGiftOffered::execute([
  'gift_id' => $giftId,
  'offered_at' => now(),
  'life_event_id' => $eventId, // optional
  'reaction' => 'She loved it!', // optional
])
```

**Dependencies**: GT-001, GT-002 (typically purchased before given)

**Notes**:

- Can skip "purchased" state (direct to "offered")
- Linking to life event is important for context
- Triggers thank you reminder if "received" gift

---

### [GT-004] Record Gift Received

**Phase**: 1  
**Priority**: High  
**Effort**: M

**User Story**:
As a user  
I want to track gifts I receive from others  
So that I remember what people have given me

**Acceptance Criteria**:

- [ ] Create gift with giver (not recipient)
- [ ] Set status to "received"
- [ ] Record date received
- [ ] Link to life event (optional)
- [ ] Mark if thank you needed
- [ ] Context-aware (giver from context)
- [ ] Returns confirmation

**Related Tools**: `monica_gift_create` (with is_an_idea_of_mine=false)

**Example Conversations**:

```
User: "John gave me a nice bottle of wine for my birthday"
AI: "Recorded gift: Bottle of wine from John Smith
     Occasion: Your birthday (February 8, 2026)
     Thank you note needed? (yes/no)"
User: "Yes"
AI: "Created reminder: Send thank you note to John"
```

**Technical Details**:

```php
CreateGift::execute([
  'contact_id' => $userId, // Recipient (you)
  'giver_contact_id' => $giverContactId, // John
  'recipient_contact_id' => $userId,
  'name' => 'Bottle of wine',
  'gift_state_id' => $receivedStateId,
  'received_at' => now(),
  'is_an_idea_of_mine' => false,
  'has_been_thank_you_card_sent' => false,
])
```

**Dependencies**: CM-001 (giver must be a contact)

**Notes**:

- Different semantics: user is recipient, not giver
- Auto-create thank you reminder
- Links to life events important for context

---

### [GT-005] Send Thank You Note

**Phase**: 1  
**Priority**: Medium  
**Effort**: S

**User Story**:
As a user  
I want to record when I send a thank you note  
So that I track which gifts have been acknowledged

**Acceptance Criteria**:

- [ ] Mark gift as "thank you sent"
- [ ] Record thank you date
- [ ] Dismiss related reminder
- [ ] Context-aware (knows which gift)
- [ ] Returns confirmation

**Related Tools**: `monica_gift_thank_you_send`, `monica_gift_update`

**Example Conversations**:

```
User: "Sent thank you card to John for the wine"
AI: "Recorded: Thank you sent to John Smith for bottle of wine
     Dismissed reminder: Send thank you note to John"

User: "Thanked Emma for the book"
AI: "Recorded: Thank you sent to Emma Thompson for the book"
```

**Technical Details**:

```php
RecordThankYouNote::execute([
  'gift_id' => $giftId,
  'thanked_at' => now(),
])
```

**Dependencies**: GT-004 (received gifts need thank yous)

**Notes**:

- Simple flag update
- Integrates with reminder system
- Optional: Could generate thank you template

---

### [GT-006] List Gifts for Contact

**Phase**: 1  
**Priority**: Medium  
**Effort**: M

**User Story**:
As a user  
I want to see all gifts associated with a contact  
So that I can review gift history before occasions

**Acceptance Criteria**:

- [ ] List all gifts for contact (given + received)
- [ ] Filter by state (idea, purchased, offered)
- [ ] Filter by occasion
- [ ] Sort by date
- [ ] Include gift details and status
- [ ] Paginated results
- [ ] Context-aware (which contact)

**Related Tools**: `monica_gift_list`

**Example Conversations**:

```
User: "What gifts have I given Emma?"
AI: "Gifts given to Emma Thompson:
     1. Coffee maker (birthday 2026) - Given
     2. Book: Atomic Habits (Christmas 2025) - Given
     3. Scarf (Christmas 2025) - Idea (not purchased yet)"

User: "Show me gift ideas for John"
AI: "Gift ideas for John Smith:
     1. Watch (graduation) - Purchased, not given yet
     2. Bluetooth speaker (birthday) - Idea"
```

**Response Format**:

```json
{
  "gifts": [
    {
      "id": "gift-uuid",
      "name": "Coffee maker",
      "occasion": "Birthday",
      "state": "offered",
      "date_given": "2026-02-08",
      "value": 50.0,
      "currency": "USD"
    }
  ],
  "pagination": {
    "total": 15,
    "per_page": 50
  }
}
```

**Dependencies**: GT-001

**Notes**:

- Use GiftIndexViewHelper pattern
- Default: Show all states
- Performance: Cache gift counts per contact

---

### [GT-007] Update Gift Details

**Phase**: 1  
**Priority**: Medium  
**Effort**: S

**User Story**:
As a user  
I want to update gift information  
So that I can correct mistakes or add details

**Acceptance Criteria**:

- [ ] Update gift name
- [ ] Update description
- [ ] Update value
- [ ] Update occasion
- [ ] Update photo
- [ ] Context-aware
- [ ] Returns confirmation

**Related Tools**: `monica_gift_update`

**Example Conversations**:

```
User: "Change Emma's gift to 'Espresso maker' instead of coffee maker"
AI: "Updated gift name: Espresso maker for Emma Thompson"

User: "Set the value to $75"
AI: "Updated gift value: $75 for Emma's espresso maker"
```

**Technical Details**:

```php
UpdateGift::execute([
  'gift_id' => $giftId,
  'name' => 'Espresso maker',
  'value' => 75.00,
])
```

**Dependencies**: GT-001

**Notes**:

- Uses UpdateGift service
- Preserve state transitions (don't allow offered→idea)
- Validate value is positive

---

### [GT-008] Delete Gift

**Phase**: 1  
**Priority**: Low  
**Effort**: S

**User Story**:
As a user  
I want to delete gift records I no longer need  
So that my gift list stays relevant

**Acceptance Criteria**:

- [ ] Soft delete gift
- [ ] Confirmation required
- [ ] Can undo deletion
- [ ] Context-aware
- [ ] Returns confirmation

**Related Tools**: `monica_gift_delete`

**Example Conversations**:

```
User: "Delete the scarf gift idea for Emma"
AI: "Deleted gift idea: Scarf for Emma Thompson.
     You can undo this by saying 'undo that'"

User: "Undo"
AI: "Undone: Restored gift idea: Scarf for Emma Thompson"
```

**Technical Details**:

```php
DestroyGift::execute([
  'gift_id' => $giftId,
])
```

**Dependencies**: GT-001, CTX-004 (undo)

**Notes**:

- Uses DestroyGift service
- Soft delete (recoverable)
- Log operation for undo

---

## Story Summary

**Total Stories**: 8  
**High**: 4 (GT-001 to GT-004) - Core gift lifecycle  
**Medium**: 3 (GT-005 to GT-007) - Enhanced features  
**Low**: 1 (GT-008) - Nice to have

**Estimated Effort**: 8-10 person-days  
**Timeline**: Week 3 of Phase 1 (after core contact management)

---

## Integration with Monica

### Existing Infrastructure (from EPIC_01)

Monica already has:

- ✅ `gifts` table
- ✅ `gift_occasions` table (Christmas, Birthday, Anniversary, etc.)
- ✅ `gift_states` table (idea, purchased, offered, received)
- ✅ ManageGifts domain with 6 services
- ✅ Gift-LifeEvent linking

**Services Available**:

- `CreateGift`
- `UpdateGift`
- `DestroyGift`
- `ToggleGiftPurchased`
- `ToggleGiftOffered`
- `RecordThankYouNote` (NEW - needs to be added)

### Gift Data Model

```php
class Gift extends Model
{
    protected $fillable = [
        'contact_id',              // Owner of record
        'giver_contact_id',        // Who gave it
        'recipient_contact_id',    // Who received it
        'name',                    // Gift name
        'description',             // Details
        'gift_occasion_id',        // Birthday, etc.
        'gift_state_id',           // Idea, purchased, etc.
        'value',                   // Amount
        'currency_id',             // USD, EUR, etc.
        'photo',                   // Photo URL
        'life_event_id',           // Linked event
        'is_an_idea_of_mine',      // Given vs received
        'has_been_thank_you_card_sent', // Thank you status
        'purchased_at',            // When purchased
        'offered_at',              // When given
        'received_at',             // When received
    ];
}
```

### Semantic Relationships

```
Gift Semantics:
- For gifts I'm GIVING:
  - contact_id = recipient
  - giver_contact_id = null (implied: me)
  - recipient_contact_id = recipient
  - is_an_idea_of_mine = true

- For gifts I RECEIVED:
  - contact_id = me (record owner)
  - giver_contact_id = the giver
  - recipient_contact_id = me
  - is_an_idea_of_mine = false
```

---

## Example Workflows

### Workflow 1: Complete Gift Lifecycle (Given)

```
1. User: "Emma mentioned she likes espresso. Add that as a gift idea"
   → AI: monica_gift_idea_record(name='Espresso maker', recipient='Emma')
   → State: idea

2. User: "I bought the espresso maker for $75 at Williams Sonoma"
   → AI: monica_gift_mark_purchased(gift_id, value=75, location='Williams Sonoma')
   → State: purchased

3. User: "Gave Emma the espresso maker at her birthday"
   → AI: monica_gift_mark_given(gift_id, occasion='birthday')
   → State: offered
```

### Workflow 2: Gift Received & Thank You

```
1. User: "John gave me a bottle of wine for my birthday"
   → AI: monica_gift_create(giver='John', name='Wine', occasion='birthday', state='received')
   → Creates reminder: "Send thank you to John"

2. [3 days later]
   User: "Sent thank you card to John"
   → AI: monica_gift_thank_you_send(gift_id)
   → Dismisses reminder
```

### Workflow 3: Browse Gift History

```
User: "What have I given Emma over the years?"
   → AI: monica_gift_list(contact='Emma', filter='given')
   → Returns: 5 gifts spanning 3 years

User: "What should I get her for Christmas?"
   → AI: "Based on past gifts and her interests, here are ideas: [suggestions]"
```

---

## Testing Requirements

### Unit Tests

- ✅ Gift creation (given vs received semantics)
- ✅ State transitions (idea→purchased→offered)
- ✅ Context resolution for gifts
- ✅ Thank you note tracking
- ✅ Occasion and state lookups

### Integration Tests

- ✅ Complete gift lifecycle workflow
- ✅ Gift-LifeEvent linking
- ✅ Reminder integration (thank you notes)
- ✅ Multi-gift scenarios
- ✅ Undo/redo gift operations

### Edge Cases

- ✅ Group gifts (multiple recipients)
- ✅ Joint gifts (multiple givers)
- ✅ Gift exchanges
- ✅ Regifting tracking
- ✅ Occasion without specific date

---

## Future Enhancements (Phase 2+)

**Not in Phase 1, but could add later**:

- **Gift Budget Tracking**: Total spending per person/occasion
- **Gift Reminders**: "Emma's birthday in 2 weeks - you have a gift idea"
- **Gift Suggestions**: AI-powered gift recommendations
- **Gift Receipts**: Photo/document attachment
- **Gift Registry**: Track wish lists from others
- **Gift Analytics**: "Most expensive gift", "Most appreciated gift"
- **Gift Templates**: Common gift patterns (holiday, birthday, etc.)

---

## Key Design Notes

### Why High Priority?

1. **Infrastructure Ready**: EPIC_01 designed this thoroughly, services exist
2. **User Value**: Common use case for relationship management
3. **Low Risk**: Well-understood domain, clear requirements
4. **Quick Win**: Can implement in 1-2 weeks alongside other Phase 1 work

### Integration Points

- **Life Events**: Gifts link to birthdays, weddings, etc.
- **Reminders**: Thank you notes, gift deadlines
- **Context**: "Give Emma a gift" → resolves from recent context
- **Timeline**: Gifts appear in contact feed

### Privacy Considerations

- Gifts are vault-scoped (like all Monica data)
- Gift values are private (never shared)
- Photos stored locally or via Uploadcare (user choice)
- No external gift registry services (privacy-first)

---

**Next**: [Tasks & Reminders Stories](./05_tasks_reminders.md)
