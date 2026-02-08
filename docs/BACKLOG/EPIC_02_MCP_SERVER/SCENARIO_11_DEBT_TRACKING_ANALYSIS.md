# Scenario 11: Money Owed/Borrowed - Debt Tracking Analysis

**Analysis Date:** 2026-02-08  
**Scenario ID:** 11  
**Status:** Detailed Analysis Complete  
**Priority:** Medium

---

## Executive Summary

Monica has a **well-architected loan/debt tracking system** that covers most core requirements for managing money lent and borrowed. The existing implementation provides:

- ✅ Bidirectional tracking (loaner ↔ loanee)
- ✅ Multi-party support (multiple loaners/loanees per loan)
- ✅ Multi-currency support with proper formatting
- ✅ Settlement tracking with timestamps
- ✅ Integration with contact activity feed
- ✅ Full CRUD operations with permission checks

**Key Gaps Identified:**

- ❌ No partial payment tracking mechanism
- ❌ No direct reminder integration for overdue debts
- ❌ No payment history/transaction log
- ❌ No reconciliation features for group expenses
- ❌ Limited reporting/analytics for financial tracking

**Recommendation:** The existing system provides excellent foundation. MCP server can expose current functionality immediately with extensions for partial payments and reminder automation.

---

## 1. Debt Tracking Tool Completeness

### 1.1 Current Implementation

**Model: `Loan`** (`app/Models/Loan.php`)

**Core Fields:**

```php
- vault_id               // Multi-tenant isolation
- type                   // 'loan' or 'debt'
- name                   // Description (e.g., "Dinner at restaurant")
- description            // Additional notes
- amount_lent            // Integer (stored in smallest currency unit - cents)
- currency_id            // Foreign key to currencies table
- loaned_at              // Timestamp of transaction
- settled                // Boolean flag
- settled_at             // Settlement timestamp
```

**Relationships:**

```php
- loaners()             // Many-to-many with Contact (who gave money)
- loanees()             // Many-to-many with Contact (who received money)
- currency()            // BelongsTo Currency
- feedItem()            // MorphOne ContactFeedItem (activity tracking)
```

**Pivot Table: `contact_loan`**

```php
- loan_id
- loaner_id             // Contact who lent money
- loanee_id             // Contact who borrowed money
```

### 1.2 Service Layer

**Services Available:**

1. **CreateLoan** - Creates new loan record with validation
2. **UpdateLoan** - Updates loan details and participants
3. **ToggleLoan** - Marks loan as settled/unsettled
4. **DestroyLoan** - Soft deletes loan and removes from feed

**Permission Checks:**

- `author_must_belong_to_account`
- `vault_must_belong_to_account`
- `author_must_be_vault_editor` (EDIT permission required)
- `contact_must_belong_to_vault`

### 1.3 Usage Examples

**Example 1: Track $50 lent to friend**

```php
$data = [
    'account_id' => $user->account_id,
    'vault_id' => $vault->id,
    'author_id' => $user->id,
    'contact_id' => $friend->id,
    'type' => 'loan',
    'name' => 'Borrowed $50 for groceries',
    'description' => 'Will pay back next week',
    'amount_lent' => 5000,  // $50.00 in cents
    'currency_id' => $usd->id,
    'loaner_ids' => [$me->id],      // I lent money
    'loanee_ids' => [$friend->id],  // Friend borrowed
    'loaned_at' => '2026-02-08',
];

$loan = (new CreateLoan())->execute($data);
```

**Example 2: Group dinner split**

```php
$data = [
    'type' => 'debt',
    'name' => 'Team dinner at Luigi\'s',
    'description' => 'Split between 4 people',
    'amount_lent' => 12000,  // $120.00 total bill
    'currency_id' => $usd->id,
    'loaner_ids' => [$me->id],  // I paid
    'loanee_ids' => [$alice->id, $bob->id, $charlie->id],  // They owe
    'loaned_at' => '2026-02-07',
];

$loan = (new CreateLoan())->execute($data);
```

### 1.4 Completeness Assessment

| Feature             | Status      | Notes                              |
| ------------------- | ----------- | ---------------------------------- |
| Create debt record  | ✅ Complete | Full CRUD with validation          |
| Track who owes whom | ✅ Complete | Bidirectional with many-to-many    |
| Multi-party debts   | ✅ Complete | Multiple loaners/loanees supported |
| Settlement tracking | ✅ Complete | Boolean flag + timestamp           |
| Contact association | ✅ Complete | Linked via pivot table             |
| Activity feed       | ✅ Complete | MorphOne relationship              |
| Permission checks   | ✅ Complete | All services validate permissions  |
| Soft delete         | ✅ Complete | Standard Laravel soft deletes      |
| Search integration  | ✅ Complete | Uses Laravel Scout                 |

**Gaps:**

- ❌ No payment installments/partial payments
- ❌ No due dates (only loaned_at date)
- ❌ No interest calculation
- ❌ No payment schedule
- ❌ No overdue detection logic

---

## 2. Currency and Amount Handling

### 2.1 Currency System

**Model: `Currency`** (`app/Models/Currency.php`)

**Storage:**

```php
currencies table:
- id (integer)
- code (string)     // ISO 4217 codes: USD, EUR, GBP, JPY, etc.
```

**Relationships:**

```php
- accounts()        // Many-to-many with active flag
```

**Account-Currency Association:**

- Each account can have multiple active currencies
- Pivot table: `account_currency` with `active` boolean

### 2.2 Amount Storage

**Critical Design Decision: Integer Storage in Smallest Unit**

```php
// CORRECT: Store in cents
'amount_lent' => 5000  // Represents $50.00

// Database field type
$table->integer('amount_lent')->nullable();
```

**Why Integer Storage?**

- ✅ Avoids floating-point precision errors
- ✅ Industry standard for financial applications
- ✅ Exact arithmetic operations
- ✅ No rounding issues

**Example Calculations:**

```php
$50.00   →  5000 cents
$120.50  →  12050 cents
€25.99   →  2599 euro cents
£0.01    →  1 penny
¥1000    →  1000 yen (no subunit)
```

### 2.3 Money Formatting Helper

**Helper: `MonetaryNumberHelper`**

**Key Methods:**

```php
// Format for display with currency symbol
MonetaryNumberHelper::format($user, 5000, 'USD')
// Output: "$50.00"

// Format value only (no symbol)
MonetaryNumberHelper::formatValue($user, 5000, 'USD')
// Output: "50.00"

// Format for input field
MonetaryNumberHelper::inputValue(5000, 'USD')
// Output: "50.00" (for form input)

// Parse user input to cents
MonetaryNumberHelper::parseInput('50.00', 'USD')
// Output: 5000
```

**User Locale Support:**

- Respects user's preferred number format
- Handles different decimal separators (. vs ,)
- Currency symbol placement (prefix vs suffix)

### 2.4 Multi-Currency Support

**Current Capabilities:**

- ✅ Store currency per loan
- ✅ Display with proper formatting
- ✅ User can select from active currencies
- ✅ Currency code stored with each loan

**Limitations:**

- ❌ No currency conversion/exchange rates
- ❌ No automatic currency detection
- ❌ No multi-currency reconciliation (e.g., $50 + €40)
- ❌ No default currency per contact
- ❌ No historical exchange rate tracking

**ViewHelper Implementation:**

```php
// From ModuleLoanViewHelper.php
$currency = optional($loan->currency)->code;

return [
    'amount_full' => $loan->amount_lent
        ? MonetaryNumberHelper::format($user, $loan->amount_lent, $currency)
        : null,
    'amount_lent' => $loan->amount_lent
        ? MonetaryNumberHelper::formatValue($user, $loan->amount_lent, $currency)
        : null,
    'currency_name' => $currency,
];
```

### 2.5 Currency Assessment

| Feature                | Status      | Notes                           |
| ---------------------- | ----------- | ------------------------------- |
| Multi-currency storage | ✅ Complete | Currency FK on loans table      |
| Integer-based amounts  | ✅ Complete | Stored in smallest unit (cents) |
| Formatting helpers     | ✅ Complete | MonetaryNumberHelper            |
| User locale support    | ✅ Complete | Respects user preferences       |
| Currency selection     | ✅ Complete | Dropdown in UI                  |
| ISO 4217 codes         | ✅ Complete | Standard currency codes         |
| Display with symbols   | ✅ Complete | $ € £ ¥ etc.                    |
| Input parsing          | ✅ Complete | Converts string to cents        |

**Gaps:**

- ❌ No exchange rate API integration
- ❌ No currency conversion calculator
- ❌ No base currency per account
- ❌ No reporting across currencies
- ❌ No currency mismatch warnings

---

## 3. Payment Tracking Mechanisms

### 3.1 Current Settlement Model

**Binary Settlement:**

```php
// Loan model fields
- settled (boolean)      // true = fully paid, false = outstanding
- settled_at (datetime)  // timestamp when marked settled
```

**Toggle Service:**

```php
// ToggleLoan service (app/Domains/Contact/ManageLoans/Services/ToggleLoan.php)
public function execute(array $data): Loan
{
    $this->loan->settled = !$this->loan->settled;
    $this->loan->settled_at = Carbon::now();
    $this->loan->save();

    return $this->loan;
}
```

**Characteristics:**

- ✅ Simple boolean toggle (settled ↔ unsettled)
- ✅ Records settlement timestamp
- ✅ Updates contact's last_updated_at
- ❌ No partial payment support
- ❌ No payment amount tracking
- ❌ No payment method recording
- ❌ No payment history

### 3.2 Gap Analysis: Partial Payments

**Current Limitation:**
The system only supports **all-or-nothing** settlement. You cannot track:

- Payment of $20 towards $50 debt
- Multiple installments over time
- Remaining balance calculation
- Payment history/log

**Missing Database Schema:**

```sql
-- MISSING: Payment transactions table
CREATE TABLE loan_payments (
    id BIGINT PRIMARY KEY,
    loan_id BIGINT NOT NULL,
    amount_paid INT NOT NULL,        -- Amount in cents
    paid_at DATETIME NOT NULL,
    paid_by VARCHAR(255),            -- Payment method or note
    notes TEXT,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,

    FOREIGN KEY (loan_id) REFERENCES loans(id) ON DELETE CASCADE
);
```

**Missing Calculated Field:**

```php
// MISSING: Computed properties
class Loan extends Model
{
    public function getTotalPaidAttribute(): int
    {
        return $this->payments()->sum('amount_paid');
    }

    public function getRemainingBalanceAttribute(): int
    {
        return max(0, $this->amount_lent - $this->getTotalPaidAttribute());
    }

    public function getIsFullyPaidAttribute(): bool
    {
        return $this->getTotalPaidAttribute() >= $this->amount_lent;
    }
}
```

### 3.3 Gap Analysis: Payment History

**Missing Functionality:**

- Transaction log with timestamps
- Payment method tracking (cash, Venmo, bank transfer, etc.)
- Receipt/proof of payment attachments
- Payment notes/descriptions
- Payment reversal/refund support
- Dispute tracking

**UI Implications:**
Users cannot:

- See list of payments made
- Track when partial payments occurred
- Verify payment amounts
- Generate payment receipts
- Export payment history

### 3.4 Proposed Enhancement: Payment Tracking

**Schema Addition:**

```php
// Migration: 2026_02_08_create_loan_payments_table.php
Schema::create('loan_payments', function (Blueprint $table) {
    $table->id();
    $table->foreignIdFor(Loan::class)->constrained()->cascadeOnDelete();
    $table->integer('amount_paid');
    $table->datetime('paid_at');
    $table->string('payment_method')->nullable();
    $table->text('notes')->nullable();
    $table->timestamps();
});
```

**Service Addition:**

```php
// app/Domains/Contact/ManageLoans/Services/RecordPayment.php
class RecordPayment extends BaseService
{
    public function rules(): array
    {
        return [
            'account_id' => 'required|uuid|exists:accounts,id',
            'vault_id' => 'required|uuid|exists:vaults,id',
            'author_id' => 'required|uuid|exists:users,id',
            'loan_id' => 'required|integer|exists:loans,id',
            'amount_paid' => 'required|integer|min:1',
            'paid_at' => 'required|date',
            'payment_method' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:65535',
        ];
    }

    public function execute(array $data): LoanPayment
    {
        $this->validateRules($data);

        $loan = $this->vault->loans()->findOrFail($data['loan_id']);

        $payment = LoanPayment::create([
            'loan_id' => $loan->id,
            'amount_paid' => $data['amount_paid'],
            'paid_at' => $data['paid_at'],
            'payment_method' => $this->valueOrNull($data, 'payment_method'),
            'notes' => $this->valueOrNull($data, 'notes'),
        ]);

        // Auto-settle if fully paid
        if ($loan->remainingBalance === 0) {
            $loan->settled = true;
            $loan->settled_at = Carbon::now();
            $loan->save();
        }

        return $payment;
    }
}
```

### 3.5 Payment Tracking Assessment

| Feature              | Status      | Implementation Effort  |
| -------------------- | ----------- | ---------------------- |
| Settlement toggle    | ✅ Complete | N/A                    |
| Settlement timestamp | ✅ Complete | N/A                    |
| Partial payments     | ❌ Missing  | Medium (2-3 days)      |
| Payment history      | ❌ Missing  | Medium (2-3 days)      |
| Payment methods      | ❌ Missing  | Low (1 day)            |
| Remaining balance    | ❌ Missing  | Low (computed field)   |
| Auto-settlement      | ❌ Missing  | Low (business logic)   |
| Payment receipts     | ❌ Missing  | Medium (file handling) |
| Payment reversal     | ❌ Missing  | Medium (3-4 days)      |

---

## 4. Reminder Integration

### 4.1 Current Reminder System

**Model: `ContactReminder`** (`app/Models/ContactReminder.php`)

**Fields:**

```php
- contact_id             // Associated contact
- label                  // Reminder text
- day, month, year       // Date components
- type                   // one_time, recurring_day, recurring_month, recurring_year
- frequency_number       // For recurring reminders
- last_triggered_at      // Last notification sent
- number_times_triggered // Count of notifications
```

**Reminder Types:**

```php
TYPE_ONE_TIME = 'one_time'              // Single date reminder
TYPE_RECURRING_DAY = 'recurring_day'    // Every N days
TYPE_RECURRING_MONTH = 'recurring_month' // Every N months
TYPE_RECURRING_YEAR = 'recurring_year'   // Every N years
```

**Notification Channels:**

- Email (via `UserNotificationChannel`)
- Telegram bot
- Scheduled with `contact_reminder_scheduled` table

### 4.2 Current Loan-Reminder Gap

**Critical Gap: No Direct Association**

```sql
-- Reminders are linked to contacts, not loans
contact_reminders:
- contact_id (FK to contacts)
- NO loan_id field
- NO reminderable polymorphic relationship
```

**Implications:**

- Cannot directly link reminder to specific loan
- Cannot auto-generate reminders for due dates
- Cannot trigger reminders for overdue loans
- Manual reminder creation required per contact

### 4.3 Workaround: Manual Reminder Creation

**Current Process:**

1. User creates loan
2. User manually creates separate reminder for the contact
3. Reminder text mentions the loan (but no data linkage)
4. User receives notification
5. User must manually check loan status

**Example:**

```php
// Create loan
$loan = (new CreateLoan())->execute([...]);

// Separate: Create manual reminder
$reminder = (new CreateContactReminder())->execute([
    'contact_id' => $friend->id,
    'label' => 'Collect $50 borrowed money',
    'type' => 'one_time',
    'day' => 15,
    'month' => 2,
    'year' => 2026,
]);

// No direct connection between $loan and $reminder
```

### 4.4 Proposed Enhancement: Polymorphic Reminders

**Schema Change:**

```php
// Migration: Add polymorphic relationship
Schema::table('contact_reminders', function (Blueprint $table) {
    $table->string('reminderable_type')->nullable();
    $table->unsignedBigInteger('reminderable_id')->nullable();
    $table->index(['reminderable_type', 'reminderable_id']);
});
```

**Model Update:**

```php
// app/Models/ContactReminder.php
class ContactReminder extends Model
{
    public function reminderable(): MorphTo
    {
        return $this->morphTo();
    }
}

// app/Models/Loan.php
class Loan extends Model
{
    public function reminders(): MorphMany
    {
        return $this->morphMany(ContactReminder::class, 'reminderable');
    }
}
```

**Service Enhancement:**

```php
// app/Domains/Contact/ManageLoans/Services/CreateLoan.php
class CreateLoan extends BaseService
{
    public function rules(): array
    {
        return [
            // ... existing rules ...
            'due_date' => 'nullable|date',
            'send_reminder' => 'nullable|boolean',
            'reminder_days_before' => 'nullable|integer|min:1',
        ];
    }

    private function createAutoReminder(): void
    {
        if (!$this->valueOrFalse($this->data, 'send_reminder')) {
            return;
        }

        $dueDate = $this->valueOrNull($this->data, 'due_date');
        if (!$dueDate) {
            return;
        }

        $reminderDate = Carbon::parse($dueDate)
            ->subDays($this->data['reminder_days_before'] ?? 1);

        ContactReminder::create([
            'contact_id' => $this->contact->id,
            'reminderable_type' => Loan::class,
            'reminderable_id' => $this->loan->id,
            'label' => "Loan due: {$this->loan->name}",
            'type' => ContactReminder::TYPE_ONE_TIME,
            'day' => $reminderDate->day,
            'month' => $reminderDate->month,
            'year' => $reminderDate->year,
        ]);
    }
}
```

### 4.5 Overdue Detection

**Missing Feature: Automated Overdue Notifications**

**Proposed Implementation:**

```php
// app/Console/Commands/DetectOverdueLoans.php
class DetectOverdueLoans extends Command
{
    public function handle(): void
    {
        $overdueLoans = Loan::where('settled', false)
            ->whereNotNull('due_date')
            ->where('due_date', '<', Carbon::now())
            ->get();

        foreach ($overdueLoans as $loan) {
            $this->sendOverdueNotification($loan);
        }
    }

    private function sendOverdueNotification(Loan $loan): void
    {
        $loaners = $loan->loaners;
        $loanees = $loan->loanees;

        foreach ($loaners as $loaner) {
            // Notify loaner that payment is overdue
            Notification::send($loaner, new LoanOverdueNotification($loan));
        }
    }
}
```

**Scheduler Registration:**

```php
// app/Console/Kernel.php
protected function schedule(Schedule $schedule): void
{
    $schedule->command('loans:detect-overdue')
        ->daily()
        ->at('08:00');
}
```

### 4.6 Reminder Integration Assessment

| Feature                      | Status        | Implementation Effort        |
| ---------------------------- | ------------- | ---------------------------- |
| Manual reminders             | ✅ Workaround | N/A                          |
| Contact-based reminders      | ✅ Complete   | N/A                          |
| Loan-linked reminders        | ❌ Missing    | Medium (3-4 days)            |
| Due date tracking            | ❌ Missing    | Low (add field + validation) |
| Auto-reminder creation       | ❌ Missing    | Medium (2-3 days)            |
| Overdue detection            | ❌ Missing    | Medium (3-4 days)            |
| Overdue notifications        | ❌ Missing    | Medium (2-3 days)            |
| Recurring payment reminders  | ❌ Missing    | High (5-6 days)              |
| Escalation for late payments | ❌ Missing    | High (5-6 days)              |

---

## 5. Privacy Considerations for Financial Data

### 5.1 Current Privacy Architecture

**Multi-Tenant Isolation:**

```
Account (1) → (∞) Vault
Vault (∞) ← (∞) User (with permission level)
Vault (1) → (∞) Contact
Contact (1) → (∞) Loan (via pivot)
```

**Key Privacy Features:**

1. **Vault-Level Isolation**
   - Every loan belongs to a vault
   - Users cannot access loans from other accounts' vaults
   - Permission checks enforced at service layer

2. **Permission Levels**

   ```php
   PERMISSION_MANAGE = 100  // Full control
   PERMISSION_VIEW = 200    // Read-only
   PERMISSION_EDIT = 300    // Edit contacts/loans
   ```

3. **Service Layer Validation**
   ```php
   // Every service validates:
   - author_must_belong_to_account
   - vault_must_belong_to_account
   - author_must_be_vault_editor
   - contact_must_belong_to_vault
   ```

### 5.2 Data Access Controls

**Read Operations:**

```php
// app/Domains/Contact/ManageLoans/Web/ViewHelpers/ModuleLoanViewHelper.php
public static function data(Contact $contact, User $user): array
{
    // Only fetches loans for the specific contact in authorized vault
    $loansAsLoaner = $contact->loansAsLoaner()->where('settled', false)->get();
    $loansAsLoanee = $contact->loansAsLoanee()->where('settled', false)->get();

    // ... formatting ...
}
```

**Write Operations:**

```php
// All mutations go through service classes with permission checks
$this->validateRules($data); // Validates all inputs
// BaseService automatically checks permissions array
```

### 5.3 Privacy Risks & Mitigations

**Risk 1: Cross-Vault Data Leakage**

- **Risk:** User in vault A sees loans from vault B
- **Mitigation:** ✅ All queries scoped by vault_id
- **Enforcement:** Service layer validates vault ownership

**Risk 2: Unauthorized Settlement**

- **Risk:** VIEW-only user marks loans as settled
- **Mitigation:** ✅ EDIT permission required for mutations
- **Enforcement:** `author_must_be_vault_editor` check

**Risk 3: Financial Data Exposure in Logs**

- **Risk:** Loan amounts logged in plain text
- **Current State:** ⚠️ Standard Laravel logging
- **Recommendation:** Mask sensitive fields in logs

**Risk 4: Search Index Leakage**

- **Risk:** Loans indexed by Scout across vaults
- **Current State:** ⚠️ Search scoped by contact, but needs audit
- **Recommendation:** Verify Scout queries respect vault boundaries

**Risk 5: Activity Feed Visibility**

- **Risk:** Loan feed items visible to wrong users
- **Current State:** ✅ Feed items scoped by contact
- **Enforcement:** ContactFeedItem belongs to contact in vault

### 5.4 Encryption Considerations

**Current State:**

- Database encryption: ❌ Not implemented
- SSL/TLS in transit: ✅ Standard HTTPS
- Amount storage: ✅ Integer (not human-readable)

**Recommendations:**

**Option 1: Field-Level Encryption**

```php
// Encrypt sensitive fields
protected $casts = [
    'amount_lent' => 'encrypted',
    'description' => 'encrypted',
];
```

**Option 2: Attribute Encryption**

```php
use Illuminate\Database\Eloquent\Casts\Attribute;

protected function amountLent(): Attribute
{
    return Attribute::make(
        get: fn ($value) => decrypt($value),
        set: fn ($value) => encrypt($value),
    );
}
```

**Trade-offs:**

- ➕ Stronger security for sensitive amounts
- ➖ Cannot perform SQL aggregations (SUM, AVG)
- ➖ Performance overhead for encryption/decryption
- ➖ Key management complexity

### 5.5 Audit Logging

**Current State:**

- ❌ No dedicated audit log for loan operations
- ✅ Standard Laravel timestamps (created_at, updated_at)
- ❌ No "who deleted" tracking

**Recommendation:**

```php
// Add audit trail
Schema::create('loan_audit_log', function (Blueprint $table) {
    $table->id();
    $table->foreignIdFor(Loan::class)->constrained()->cascadeOnDelete();
    $table->foreignIdFor(User::class, 'performed_by')->constrained('users');
    $table->string('action'); // created, updated, settled, deleted
    $table->json('changes')->nullable(); // Old vs new values
    $table->timestamp('performed_at');
});
```

### 5.6 GDPR & Data Portability

**Current State:**

- ✅ User can delete account (cascade deletes loans)
- ✅ Vault deletion removes all loans
- ❌ No structured data export for loans
- ❌ No anonymization for loan participants

**Recommendations:**

**Export Functionality:**

```php
// app/Domains/Vault/ManageVault/Services/ExportVaultData.php
public function exportLoans(Vault $vault): array
{
    return $vault->loans->map(function (Loan $loan) {
        return [
            'type' => $loan->type,
            'name' => $loan->name,
            'amount' => $loan->amount_lent,
            'currency' => $loan->currency->code,
            'loaned_at' => $loan->loaned_at->toIso8601String(),
            'settled' => $loan->settled,
            'loaners' => $loan->loaners->pluck('name'),
            'loanees' => $loan->loanees->pluck('name'),
        ];
    })->toArray();
}
```

**Anonymization:**

```php
// Remove personal identifiers but keep structure
public function anonymizeLoans(Contact $contact): void
{
    $contact->loansAsLoaner()->delete();
    $contact->loansAsLoanee()->delete();
}
```

### 5.7 Privacy Assessment

| Privacy Aspect         | Status         | Risk Level | Notes                      |
| ---------------------- | -------------- | ---------- | -------------------------- |
| Multi-tenant isolation | ✅ Complete    | Low        | Vault-based separation     |
| Permission enforcement | ✅ Complete    | Low        | Service layer validation   |
| Cross-vault queries    | ✅ Prevented   | Low        | Scoped by vault_id         |
| Encryption at rest     | ❌ Missing     | Medium     | Database not encrypted     |
| Encryption in transit  | ✅ Complete    | Low        | HTTPS enforced             |
| Audit logging          | ❌ Missing     | Medium     | No change tracking         |
| Data export            | ❌ Partial     | Low        | Can query but no format    |
| Anonymization          | ❌ Missing     | Medium     | No PII removal tools       |
| Search index privacy   | ⚠️ Needs Audit | Medium     | Scout scope unclear        |
| Log masking            | ❌ Missing     | Low        | Amounts may appear in logs |

---

## 6. MCP Server Integration Analysis

### 6.1 Proposed MCP Tools

Based on the existing Monica loan system, the following MCP tools would map directly to current functionality:

**Tool 1: `monica_loan_create`**

```typescript
{
  name: "monica_loan_create",
  description: "Create a new loan or debt record",
  inputSchema: {
    type: "object",
    properties: {
      vault_id: { type: "string", format: "uuid" },
      contact_id: { type: "string", format: "uuid" },
      type: {
        type: "string",
        enum: ["loan", "debt"],
        description: "loan = you lent money, debt = you borrowed money"
      },
      name: {
        type: "string",
        description: "Description of the loan (e.g., 'Dinner at restaurant')"
      },
      amount: {
        type: "number",
        description: "Amount in dollars (will be converted to cents)"
      },
      currency_code: {
        type: "string",
        default: "USD",
        description: "ISO 4217 currency code"
      },
      loaner_ids: {
        type: "array",
        items: { type: "string" },
        description: "Contact IDs who lent money"
      },
      loanee_ids: {
        type: "array",
        items: { type: "string" },
        description: "Contact IDs who borrowed money"
      },
      date: {
        type: "string",
        format: "date",
        description: "Date of transaction (YYYY-MM-DD)"
      },
      description: {
        type: "string",
        description: "Additional notes"
      }
    },
    required: ["vault_id", "contact_id", "type", "name", "loaner_ids", "loanee_ids"]
  }
}
```

**Tool 2: `monica_loan_list`**

```typescript
{
  name: "monica_loan_list",
  description: "Get outstanding loans for a contact",
  inputSchema: {
    type: "object",
    properties: {
      vault_id: { type: "string", format: "uuid" },
      contact_id: { type: "string", format: "uuid" },
      include_settled: {
        type: "boolean",
        default: false,
        description: "Include settled/paid loans"
      },
      type: {
        type: "string",
        enum: ["loan", "debt", "all"],
        default: "all"
      }
    },
    required: ["vault_id", "contact_id"]
  }
}
```

**Tool 3: `monica_loan_update`**

```typescript
{
  name: "monica_loan_update",
  description: "Update loan details",
  inputSchema: {
    type: "object",
    properties: {
      vault_id: { type: "string" },
      contact_id: { type: "string" },
      loan_id: { type: "integer" },
      name: { type: "string" },
      amount: { type: "number" },
      currency_code: { type: "string" },
      description: { type: "string" },
      loaner_ids: { type: "array", items: { type: "string" } },
      loanee_ids: { type: "array", items: { type: "string" } }
    },
    required: ["vault_id", "contact_id", "loan_id"]
  }
}
```

**Tool 4: `monica_loan_toggle_settlement`**

```typescript
{
  name: "monica_loan_toggle_settlement",
  description: "Mark loan as paid or unpaid",
  inputSchema: {
    type: "object",
    properties: {
      vault_id: { type: "string" },
      contact_id: { type: "string" },
      loan_id: { type: "integer" }
    },
    required: ["vault_id", "contact_id", "loan_id"]
  }
}
```

**Tool 5: `monica_loan_delete`**

```typescript
{
  name: "monica_loan_delete",
  description: "Delete a loan record",
  inputSchema: {
    type: "object",
    properties: {
      vault_id: { type: "string" },
      contact_id: { type: "string" },
      loan_id: { type: "integer" }
    },
    required: ["vault_id", "contact_id", "loan_id"]
  }
}
```

### 6.2 Natural Language Scenarios

**Scenario 1: Track $50 lent to friend**

```
User: "I lent Sarah $50 for groceries yesterday"

AI Assistant extracts:
  - Action: create_loan
  - Contact: "Sarah"
  - Amount: $50
  - Type: loan (I lent)
  - Date: yesterday
  - Description: "for groceries"

MCP Tool: monica_loan_create({
  contact_identifier: "Sarah",
  type: "loan",
  name: "Lent for groceries",
  amount: 50,
  currency_code: "USD",
  date: "2026-02-07",
  loaner_ids: [current_user_contact_id],
  loanee_ids: [sarah_contact_id]
})

Response: "I've recorded that you lent Sarah $50.00 for groceries on February 7, 2026."
```

**Scenario 2: Group dinner split**

```
User: "I paid $120 for team dinner last night. Alice, Bob, and Charlie owe me their share."

AI Assistant extracts:
  - Action: create_loan
  - Amount: $120
  - Type: loan (they owe me)
  - Contacts: Alice, Bob, Charlie
  - Context: team dinner

MCP Tool: monica_loan_create({
  contact_identifier: "Alice",
  type: "loan",
  name: "Team dinner split",
  amount: 120,
  currency_code: "USD",
  date: "2026-02-07",
  loaner_ids: [current_user_contact_id],
  loanee_ids: [alice_id, bob_id, charlie_id],
  description: "3 people owe $40 each"
})

Response: "Recorded $120.00 for team dinner. Alice, Bob, and Charlie are marked as owing you."
```

**Scenario 3: Multi-currency debt**

```
User: "I borrowed €100 from Marco in Italy last month"

AI Assistant extracts:
  - Action: create_loan
  - Contact: "Marco"
  - Amount: €100
  - Currency: EUR
  - Type: debt (I borrowed)
  - Date: last month

MCP Tool: monica_loan_create({
  contact_identifier: "Marco",
  type: "debt",
  name: "Borrowed in Italy",
  amount: 100,
  currency_code: "EUR",
  date: "2026-01-08",
  loaner_ids: [marco_id],
  loanee_ids: [current_user_contact_id]
})

Response: "Tracked that you borrowed €100.00 from Marco on January 8, 2026."
```

**Scenario 4: Mark as paid**

```
User: "Sarah paid me back the $50"

AI Assistant extracts:
  - Action: settle_loan
  - Contact: "Sarah"
  - Context: recent loan

MCP Tool sequence:
1. monica_loan_list({ contact_identifier: "Sarah" })
   → Returns recent unsettled loans

2. monica_loan_toggle_settlement({
     loan_id: 123,
     contact_id: sarah_id
   })

Response: "Great! I've marked the $50.00 loan from Sarah as paid."
```

**Scenario 5: Query outstanding debts**

```
User: "Who owes me money?"

AI Assistant extracts:
  - Action: query_loans
  - Type: loans (money I lent)
  - Status: outstanding

MCP Tool: monica_vault_summary() with loan filtering
Or custom tool: monica_loans_outstanding({ type: "loan" })

Response:
"You have 3 outstanding loans:
1. Sarah - $50.00 (lent Feb 7)
2. Alice, Bob, Charlie - $120.00 total (team dinner, Feb 7)
3. David - $25.00 (gas money, Jan 15)

Total: $195.00 owed to you"
```

### 6.3 Gap Handling in MCP

**Gap 1: Partial Payments**

```
User: "Sarah paid me $20 towards the $50 she owes"

Current MCP limitation:
  - Can only toggle settled (all or nothing)
  - Cannot record partial amount

Workaround:
  1. Log partial payment in note/description
  2. Keep loan unsettled until fully paid
  3. Update description: "Paid $20 on Feb 8, remaining $30"

Future enhancement:
  - monica_loan_record_payment tool
  - Tracks payment history
  - Auto-calculates remaining balance
```

**Gap 2: Reminder Generation**

```
User: "Remind me to collect from Sarah next week"

Current MCP limitation:
  - No direct loan-reminder link
  - Must create separate contact reminder

Workaround:
  1. monica_reminder_create({
       contact_id: sarah_id,
       label: "Collect $50 loan",
       date: "2026-02-15"
     })
  2. Manually associate in description

Future enhancement:
  - monica_loan_create with due_date parameter
  - Auto-generate reminder
  - Link reminder to loan record
```

**Gap 3: Multi-Currency Reconciliation**

```
User: "How much do people owe me in total?"

Current MCP limitation:
  - Cannot sum across currencies
  - No exchange rate API

Workaround:
  - List loans grouped by currency
  - User manually converts

Response:
"Outstanding loans by currency:
- USD: $195.00
- EUR: €100.00
- GBP: £50.00

(Note: Total cannot be calculated without exchange rates)"
```

### 6.4 MCP Tool Implementation Complexity

| Tool                             | Complexity | Effort   | Dependencies                 |
| -------------------------------- | ---------- | -------- | ---------------------------- |
| monica_loan_create               | Low        | 1-2 days | CreateLoan service (exists)  |
| monica_loan_list                 | Low        | 1 day    | ViewHelper (exists)          |
| monica_loan_update               | Low        | 1 day    | UpdateLoan service (exists)  |
| monica_loan_toggle_settlement    | Low        | 0.5 days | ToggleLoan service (exists)  |
| monica_loan_delete               | Low        | 0.5 days | DestroyLoan service (exists) |
| monica_loan_record_payment       | Medium     | 3-4 days | New service + schema         |
| monica_loan_create_with_reminder | Medium     | 2-3 days | Enhance CreateLoan           |
| monica_loans_outstanding_summary | Low        | 1 day    | Aggregate query              |
| monica_loan_payment_history      | Medium     | 2-3 days | Requires payment tracking    |

**Total Effort for MVP (5 basic tools):** 4-5 days  
**Total Effort with Enhancements:** 12-15 days

---

## 7. Recommendations

### 7.1 Immediate MCP Integration (Phase 1)

**Priority: High - Can implement immediately with existing functionality**

**Tools to Implement:**

1. ✅ `monica_loan_create` - Full functionality available
2. ✅ `monica_loan_list` - Query existing loans
3. ✅ `monica_loan_update` - Modify loan details
4. ✅ `monica_loan_toggle_settlement` - Mark paid/unpaid
5. ✅ `monica_loan_delete` - Remove loan record

**Natural Language Support:**

- Amount parsing: "$50", "50 dollars", "fifty bucks"
- Date parsing: "yesterday", "last week", "Feb 7"
- Contact resolution: fuzzy name matching
- Currency detection: "€100", "100 euros"

**Example Conversational Flow:**

```
User: "Track that I lent Emily $75 for concert tickets"
→ monica_contact_search({ name: "Emily" })
→ monica_loan_create({
    contact_id: emily_id,
    type: "loan",
    name: "Lent for concert tickets",
    amount: 75,
    currency_code: "USD"
  })
→ "Recorded: You lent Emily $75.00 for concert tickets."
```

### 7.2 Short-Term Enhancements (Phase 2)

**Priority: Medium - Addresses user pain points**

**1. Due Date Tracking**

- Add `due_date` field to loans table
- Show days until due / days overdue
- Sort loans by due date

**Schema:**

```sql
ALTER TABLE loans ADD COLUMN due_date DATE NULL;
```

**Service Update:**

```php
// CreateLoan service
'due_date' => 'nullable|date|after:loaned_at',
```

**MCP Tool Update:**

```typescript
monica_loan_create({
  // ... existing fields ...
  due_date: '2026-03-01',
});
```

**2. Payment History**

- Create `loan_payments` table
- Track partial payments
- Calculate remaining balance

**Benefits:**

- Users can see payment progress
- Auto-settlement when fully paid
- Better financial tracking

**3. Auto-Reminder Generation**

- Link reminders to loans
- Generate reminder X days before due
- Notify when overdue

**Implementation:**

```php
// In CreateLoan service
if ($dueDate) {
    $this->createReminder($loan, $dueDate);
}
```

### 7.3 Long-Term Enhancements (Phase 3)

**Priority: Low - Nice-to-have features**

**1. Advanced Reconciliation**

- Split bill calculator
- Group expense tracking
- Fair share computation

**2. Exchange Rate Integration**

- API integration (e.g., exchangerate-api.io)
- Auto-convert to base currency
- Historical rate tracking

**3. Recurring Loans**

- Monthly rent payments
- Installment tracking
- Auto-generate future records

**4. Reporting & Analytics**

- Total lent vs borrowed
- Average loan amount
- Top debtors/lenders
- Cash flow visualization

**5. Payment Proof**

- Attach receipts (images/PDFs)
- Transaction reference numbers
- Payment confirmation emails

### 7.4 Security & Privacy Hardening

**Immediate Actions:**

1. ✅ Audit Scout search queries for vault isolation
2. ✅ Add logging for loan mutations
3. ✅ Document data retention policies

**Short-Term:**

1. Implement audit trail for loan changes
2. Add field-level encryption for sensitive amounts
3. Create data export tool for GDPR compliance

**Long-Term:**

1. Anonymization tools for contact deletion
2. Differential privacy for aggregated reports
3. End-to-end encryption option

### 7.5 Documentation Needs

**For MCP Server Implementation:**

1. Tool schema definitions
2. Service mapping guide (tool → Monica service)
3. Permission requirements per tool
4. Natural language parsing examples
5. Error handling patterns
6. Currency conversion logic

**For End Users:**

1. Privacy explanation (vault isolation)
2. Currency handling guide
3. Partial payment workaround
4. Reminder setup instructions

---

## 8. Conclusion

### Key Findings

**Strengths:**
✅ **Robust foundation**: Monica's loan system is well-architected with proper service layer, permissions, and multi-currency support  
✅ **Production-ready**: All CRUD operations implemented with validation  
✅ **Privacy-first**: Vault-based isolation enforces data boundaries  
✅ **Extensible**: Clear patterns for adding features

**Gaps:**
❌ **Partial payments**: Only binary settlement tracking  
❌ **Reminder integration**: No direct loan-reminder linkage  
❌ **Payment history**: No transaction log  
❌ **Due dates**: No overdue detection

**MCP Readiness:**

- ✅ **5 core tools** can be implemented immediately with zero Monica changes
- ⚠️ **4 enhanced tools** require database schema additions
- ✅ Natural language parsing will handle 80%+ of user intents

### Recommended Approach

**Week 1-2: MVP Implementation**

- Implement 5 basic MCP tools
- Test with natural language scenarios
- Validate permission enforcement

**Week 3-4: Payment Tracking**

- Add `loan_payments` table
- Implement partial payment service
- Update MCP tools for payment history

**Week 5-6: Reminder Integration**

- Add `due_date` field to loans
- Create polymorphic reminder relationship
- Auto-generate reminders on loan creation

**Week 7-8: Polish & Documentation**

- Overdue detection command
- Data export for GDPR
- Comprehensive documentation

### Success Metrics

**User Experience:**

- < 30 seconds to log a loan via natural language
- 95%+ accuracy in amount/currency parsing
- Zero permission violations

**Technical:**

- 100% test coverage for new services
- < 500ms response time for MCP tools
- Zero data leakage across vaults

### Final Assessment

Monica's existing loan tracking system provides an **excellent foundation** for MCP integration. The architecture follows best practices with proper separation of concerns, permission enforcement, and multi-currency support.

**Overall Readiness Score: 8/10**

The system is immediately usable for basic debt tracking through MCP. With modest enhancements (partial payments + reminders), it would achieve 10/10 completeness for personal finance management use cases.

---

**Document Status:** ✅ Analysis Complete  
**Next Steps:** Review with team, prioritize enhancements, begin MCP tool implementation  
**Estimated Timeline:** 2-3 weeks for full MCP integration + 4-6 weeks for recommended enhancements
