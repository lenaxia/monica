# Migration Guide - Gift Tracking Feature

## Overview

This guide provides detailed step-by-step instructions for running database migrations for the Gift Tracking feature. It includes pre-migration checks, migration execution, verification, and rollback procedures.

---

## Migration Files

The Gift Tracking feature includes **3 migration files**:

1. **`2026_02_08_005807_create_gifts_table.php`**
   - Creates `gift_occasions` table
   - Creates `gift_states` table
   - Creates `gifts` table
   - Adds foreign keys to contacts, life_events, currencies
   - Adds performance indexes

2. **`2026_02_08_100741_add_gift_occasion_state_foreign_keys.php`**
   - Adds foreign keys from `gifts` to `gift_occasions`
   - Adds foreign keys from `gifts` to `gift_states`

3. **`2026_02_08_120000_add_indexes_to_gift_occasions_and_states.php`**
   - Adds performance indexes to `gift_occasions` table
   - Adds performance indexes to `gift_states` table

---

## Pre-Migration Checklist

### 1. Backup Database

**CRITICAL:** Always backup before running migrations.

```bash
# Option 1: Using Laravel backup
php artisan backup:run --only-db

# Option 2: Using mysqldump directly
mysqldump -u root -p monica_production > backup_$(date +%Y%m%d_%H%M%S).sql

# Option 3: Using pg_dump (PostgreSQL)
pg_dump -U postgres monica_production > backup_$(date +%Y%m%d_%H%M%S).sql

# Verify backup created
ls -lh backup_*.sql
```

### 2. Check Current Migration Status

```bash
# List all pending migrations
php artisan migrate:status

# Expected output should show:
# | Ran? | Migration | Batch |
# +------+------------------------------------------+-------+
# | No   | 2026_02_08_005807_create_gifts_table      |       |
# | No   | 2026_02_08_100741_add_gift_occasion...    |       |
# | No   | 2026_02_08_120000_add_indexes_to_gift...  |       |
```

### 3. Verify Database Connection

```bash
# Test database connectivity
php artisan tinker --execute="echo 'DB Connected: ' . \DB::connection()->getDatabaseName();"

# Expected: DB Connected: monica_production
```

### 4. Check Table Existence

```bash
# Verify tables don't already exist
php artisan tinker --execute="
  echo 'gifts table exists: ' . (\Schema::hasTable('gifts') ? 'yes' : 'no') . PHP_EOL;
  echo 'gift_occasions table exists: ' . (\Schema::hasTable('gift_occasions') ? 'yes' : 'no') . PHP_EOL;
  echo 'gift_states table exists: ' . (\Schema::hasTable('gift_states') ? 'yes' : 'no') . PHP_EOL;
"

# Expected output: all should be 'no'
```

### 5. Check Dependencies

Verify required tables exist:

```bash
php artisan tinker --execute="
  echo 'contacts exists: ' . (\Schema::hasTable('contacts') ? 'yes' : 'no') . PHP_EOL;
  echo 'life_events exists: ' . (\Schema::hasTable('life_events') ? 'yes' : 'no') . PHP_EOL;
  echo 'currencies exists: ' . (\Schema::hasTable('currencies') ? 'yes' : 'no') . PHP_EOL;
  echo 'accounts exists: ' . (\Schema::hasTable('accounts') ? 'yes' : 'no') . PHP_EOL;
"

# Expected output: all should be 'yes'
```

---

## Migration Execution

### Development Environment

```bash
# Run migrations with output
php artisan migrate --verbose

# Expected output:
# Migrating: 2026_02_08_005807_create_gifts_table
# Migrated:  2026_02_08_005807_create_gifts_table (125.34ms)
# Migrating: 2026_02_08_100741_add_gift_occasion_state_foreign_keys
# Migrated:  2026_02_08_100741_add_gift_occasion_state_foreign_keys (45.21ms)
# Migrating: 2026_02_08_120000_add_indexes_to_gift_occasions_and_states
# Migrated:  2026_02_08_120000_add_indexes_to_gift_occasions_and_states (32.89ms)
```

### Staging Environment

```bash
# Enable maintenance mode
php artisan down --message="Running Gift Tracking migrations" --retry=60

# Run migrations
php artisan migrate --env=staging --force

# Verify migration status
php artisan migrate:status | grep gift

# Disable maintenance mode
php artisan up
```

### Production Environment

```bash
# 1. Enable maintenance mode
php artisan down \
    --render="errors::503" \
    --message="Adding Gift Tracking feature - Back in 10 minutes" \
    --retry=300

# 2. Create immediate pre-migration backup
php artisan backup:run --only-db --quick

# 3. Run migrations with force flag (no prompts)
php artisan migrate --force

# 4. Verify migration success
php artisan migrate:status | grep -E "2026_02_08_(005807|100741|120000)"

# 5. Disable maintenance mode
php artisan up
```

---

## Post-Migration Verification

### 1. Verify Tables Created

```bash
php artisan tinker
```

```php
// Check tables exist
Schema::hasTable('gifts');              // Should return: true
Schema::hasTable('gift_occasions');     // Should return: true
Schema::hasTable('gift_states');        // Should return: true

// Check column count
Schema::getColumnListing('gifts') | count;           // Should return: 23
Schema::getColumnListing('gift_occasions') | count;  // Should return: 6
Schema::getColumnListing('gift_states') | count;     // Should return: 6

exit;
```

### 2. Verify Foreign Keys

```bash
# MySQL
php artisan tinker --execute="
  \$fks = \DB::select('
    SELECT
      CONSTRAINT_NAME,
      COLUMN_NAME,
      REFERENCED_TABLE_NAME,
      REFERENCED_COLUMN_NAME
    FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_NAME = \"gifts\"
      AND CONSTRAINT_NAME != \"PRIMARY\"
      AND REFERENCED_TABLE_NAME IS NOT NULL
  ');
  print_r(\$fks);
"

# Expected foreign keys:
# - gifts_contact_id_foreign -> contacts(id)
# - gifts_giver_contact_id_foreign -> contacts(id)
# - gifts_recipient_contact_id_foreign -> contacts(id)
# - gifts_life_event_id_foreign -> life_events(id)
# - gifts_gift_occasion_id_foreign -> gift_occasions(id)
# - gifts_gift_state_id_foreign -> gift_states(id)
# - gifts_currency_id_foreign -> currencies(id)
```

### 3. Verify Indexes

```bash
php artisan tinker --execute="
  \$indexes = \DB::select('SHOW INDEX FROM gifts');
  foreach (\$indexes as \$idx) {
    echo \$idx->Key_name . PHP_EOL;
  }
"

# Expected indexes:
# - PRIMARY
# - idx_gifts_contact
# - idx_gifts_giver
# - idx_gifts_recipient
# - idx_gifts_event
# - idx_gifts_contact_type
# - idx_gifts_contact_occasion
# - idx_gifts_thank_you_pending
```

### 4. Test Basic Operations

```bash
php artisan tinker
```

```php
// Test creating a gift occasion
$occasion = new \App\Models\GiftOccasion();
$occasion->account_id = \App\Models\Account::first()->id;
$occasion->label = 'Test Birthday';
$occasion->position = 1;
$occasion->save();

echo "Gift Occasion created: {$occasion->id}\n";

// Test creating a gift state
$state = new \App\Models\GiftState();
$state->account_id = \App\Models\Account::first()->id;
$state->label = 'Test Purchased';
$state->position = 1;
$state->save();

echo "Gift State created: {$state->id}\n";

// Test creating a gift
$contact = \App\Models\Contact::first();
$gift = new \App\Models\Gift();
$gift->contact_id = $contact->id;
$gift->type = 'received';
$gift->name = 'Test Gift';
$gift->description = 'Migration verification test';
$gift->is_an_idea = false;
$gift->thank_you_sent = false;
$gift->save();

echo "Gift created: {$gift->id}\n";

// Clean up test data
$gift->delete();
$state->delete();
$occasion->delete();

echo "Test data cleaned up successfully!\n";

exit;
```

### 5. Verify Cascade Deletes

```bash
php artisan tinker
```

```php
// Test cascade delete behavior
$account = \App\Models\Account::first();
$contact = \App\Models\Contact::first();

// Create test gift occasion
$occasion = \App\Models\GiftOccasion::create([
    'account_id' => $account->id,
    'label' => 'Test Cascade',
    'position' => 1,
]);

// Create gift
$gift = \App\Models\Gift::create([
    'contact_id' => $contact->id,
    'type' => 'received',
    'name' => 'Test Cascade Gift',
    'gift_occasion_id' => $occasion->id,
]);

echo "Created gift {$gift->id} with occasion {$occasion->id}\n";

// Delete contact (should cascade delete gift)
$giftId = $gift->id;
$contact->delete();

// Verify gift deleted
$giftExists = \App\Models\Gift::find($giftId);
echo "Gift exists after contact delete: " . ($giftExists ? 'yes (ERROR!)' : 'no (correct)') . "\n";

exit;
```

---

## Rollback Procedures

### Scenario 1: Rollback Immediately After Migration

If you need to rollback immediately after running migrations:

```bash
# Rollback last migration batch
php artisan migrate:rollback --step=1

# Verify tables removed
php artisan tinker --execute="
  echo 'gifts exists: ' . (\Schema::hasTable('gifts') ? 'yes' : 'no') . PHP_EOL;
  echo 'gift_occasions exists: ' . (\Schema::hasTable('gift_occasions') ? 'yes' : 'no') . PHP_EOL;
  echo 'gift_states exists: ' . (\Schema::hasTable('gift_states') ? 'yes' : 'no') . PHP_EOL;
"
```

### Scenario 2: Rollback Specific Migrations

If you need to rollback only gift-related migrations:

```bash
# Rollback all 3 gift migrations
php artisan migrate:rollback --step=3

# Or rollback to a specific migration
php artisan migrate:rollback --batch=<batch_number>
```

### Scenario 3: Emergency Rollback with Data

If gifts have been created and you need to rollback:

```bash
# 1. Export gift data first (optional, for later restore)
php artisan tinker --execute="
  \$gifts = \App\Models\Gift::all();
  file_put_contents('gifts_backup_' . date('Ymd_His') . '.json', json_encode(\$gifts));
  echo 'Exported ' . \$gifts->count() . ' gifts\n';
"

# 2. Enable maintenance mode
php artisan down

# 3. Rollback migrations
php artisan migrate:rollback --step=3 --force

# 4. Verify rollback
php artisan migrate:status | grep gift

# 5. Disable maintenance mode
php artisan up
```

### Scenario 4: Full Database Restore

If severe issues occur:

```bash
# 1. Enable maintenance mode
php artisan down --message="Emergency maintenance"

# 2. Stop services
sudo systemctl stop php8.3-fpm
sudo systemctl stop nginx

# 3. Restore database from backup
mysql -u root -p monica_production < backup_20260208_120000.sql

# 4. Clear caches
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear

# 5. Restart services
sudo systemctl start php8.3-fpm
sudo systemctl start nginx

# 6. Verify restoration
php artisan migrate:status

# 7. Disable maintenance mode
php artisan up
```

---

## Troubleshooting

### Issue 1: Foreign Key Constraint Error

**Symptom:**

```
SQLSTATE[HY000]: General error: 1215 Cannot add foreign key constraint
```

**Solution:**

```bash
# Check if referenced tables exist
php artisan tinker --execute="
  echo 'contacts: ' . (\Schema::hasTable('contacts') ? 'yes' : 'no') . PHP_EOL;
  echo 'life_events: ' . (\Schema::hasTable('life_events') ? 'yes' : 'no') . PHP_EOL;
  echo 'currencies: ' . (\Schema::hasTable('currencies') ? 'yes' : 'no') . PHP_EOL;
"

# If any are missing, run earlier migrations first:
php artisan migrate
```

### Issue 2: Table Already Exists

**Symptom:**

```
SQLSTATE[42S01]: Base table or view already exists: 1050 Table 'gifts' already exists
```

**Solution:**

```bash
# Check if tables exist
php artisan tinker --execute="\Schema::hasTable('gifts');"

# If tables exist from previous attempt, drop them:
php artisan tinker --execute="
  \Schema::dropIfExists('gifts');
  \Schema::dropIfExists('gift_states');
  \Schema::dropIfExists('gift_occasions');
"

# Then re-run migration
php artisan migrate
```

### Issue 3: Migration Timeout

**Symptom:**

```
PHP Fatal error: Maximum execution time of 60 seconds exceeded
```

**Solution:**

```bash
# Increase PHP timeout
php -d max_execution_time=300 artisan migrate --force

# Or edit php.ini:
# max_execution_time = 300
```

### Issue 4: Column Type Mismatch

**Symptom:**

```
SQLSTATE[HY000]: General error: 1005 Can't create table (errno: 150 "Foreign key constraint is incorrect")
```

**Solution:**

```bash
# Check column types match
php artisan tinker --execute="
  \$contacts = \Schema::getColumnType('contacts', 'id');
  \$gifts = \Schema::getColumnType('gifts', 'contact_id');
  echo 'contacts.id: ' . \$contacts . PHP_EOL;
  echo 'gifts.contact_id: ' . \$gifts . PHP_EOL;
"

# If types don't match, fix migration file and re-run
```

### Issue 5: Index Name Too Long

**Symptom:**

```
SQLSTATE[42000]: Syntax error: Identifier name is too long
```

**Solution:**

Already handled in migration - index names are shortened:

- `idx_gifts_contact`
- `idx_gifts_giver`
- etc.

---

## Performance Considerations

### Expected Migration Times

Based on table size:

| Tables Count   | Estimated Time |
| -------------- | -------------- |
| Empty DB       | 1-2 seconds    |
| < 10k records  | 3-5 seconds    |
| < 100k records | 10-15 seconds  |
| < 1M records   | 30-60 seconds  |
| > 1M records   | 2-5 minutes    |

### Index Creation Time

Indexes are created during migration:

- Empty table: ~50ms per index
- With data: ~500ms-2s per index (depending on size)

### Optimization Tips

```bash
# Disable foreign key checks during migration (MySQL only - use with caution)
SET FOREIGN_KEY_CHECKS=0;
php artisan migrate
SET FOREIGN_KEY_CHECKS=1;

# Or in migration file, add:
# DB::statement('SET FOREIGN_KEY_CHECKS=0;');
# // migration code
# DB::statement('SET FOREIGN_KEY_CHECKS=1;');
```

---

## Migration Verification Script

Save as `scripts/verify_gift_migrations.sh`:

```bash
#!/bin/bash

echo "=== Gift Tracking Migration Verification ==="
echo ""

# Check tables exist
echo "1. Checking tables..."
php artisan tinker --execute="
  echo 'gifts: ' . (\Schema::hasTable('gifts') ? '✓' : '✗') . PHP_EOL;
  echo 'gift_occasions: ' . (\Schema::hasTable('gift_occasions') ? '✓' : '✗') . PHP_EOL;
  echo 'gift_states: ' . (\Schema::hasTable('gift_states') ? '✓' : '✗') . PHP_EOL;
"

# Check column counts
echo ""
echo "2. Checking columns..."
php artisan tinker --execute="
  echo 'gifts columns: ' . count(\Schema::getColumnListing('gifts')) . ' (expected: 23)' . PHP_EOL;
  echo 'gift_occasions columns: ' . count(\Schema::getColumnListing('gift_occasions')) . ' (expected: 6)' . PHP_EOL;
  echo 'gift_states columns: ' . count(\Schema::getColumnListing('gift_states')) . ' (expected: 6)' . PHP_EOL;
"

# Check models loadable
echo ""
echo "3. Checking models..."
php artisan tinker --execute="
  echo 'Gift model: ' . (class_exists('\App\Models\Gift') ? '✓' : '✗') . PHP_EOL;
  echo 'GiftOccasion model: ' . (class_exists('\App\Models\GiftOccasion') ? '✓' : '✗') . PHP_EOL;
  echo 'GiftState model: ' . (class_exists('\App\Models\GiftState') ? '✓' : '✗') . PHP_EOL;
"

# Check foreign keys
echo ""
echo "4. Checking foreign keys..."
php artisan tinker --execute="
  \$fks = collect(\DB::select('
    SELECT CONSTRAINT_NAME
    FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_NAME = \"gifts\"
      AND CONSTRAINT_NAME LIKE \"%foreign%\"
  '));
  echo 'Foreign keys count: ' . \$fks->count() . ' (expected: 7)' . PHP_EOL;
"

# Check indexes
echo ""
echo "5. Checking indexes..."
php artisan tinker --execute="
  \$indexes = collect(\DB::select('SHOW INDEX FROM gifts WHERE Key_name != \"PRIMARY\"'));
  echo 'Indexes count: ' . \$indexes->count() . ' (expected: 8+)' . PHP_EOL;
"

echo ""
echo "=== Verification Complete ==="
```

Run with:

```bash
chmod +x scripts/verify_gift_migrations.sh
./scripts/verify_gift_migrations.sh
```

---

## Data Seeding (Optional)

After successful migration, seed default occasions and states:

```bash
# Run seeder
php artisan db:seed --class=GiftOccasionSeeder
php artisan db:seed --class=GiftStateSeeder

# Or create manually:
php artisan tinker
```

```php
$account = \App\Models\Account::first();

// Seed gift occasions
$occasions = ['Birthday', 'Christmas', 'Anniversary', 'Wedding', 'Baby Shower', 'Graduation'];
foreach ($occasions as $index => $occasion) {
    \App\Models\GiftOccasion::create([
        'account_id' => $account->id,
        'label' => $occasion,
        'position' => $index + 1,
    ]);
}

// Seed gift states
$states = ['Idea', 'Purchased', 'Given', 'Received'];
foreach ($states as $index => $state) {
    \App\Models\GiftState::create([
        'account_id' => $account->id,
        'label' => $state,
        'position' => $index + 1,
    ]);
}

echo "Seeded " . count($occasions) . " occasions and " . count($states) . " states\n";

exit;
```

---

## Summary

### Migration Checklist

- [x] Review migration files
- [x] Backup database
- [x] Check current migration status
- [x] Verify database connection
- [x] Check table dependencies
- [x] Run migrations
- [x] Verify tables created
- [x] Verify foreign keys
- [x] Verify indexes
- [x] Test basic operations
- [x] Test cascade deletes
- [x] Document rollback procedure

### Key Points

✅ Always backup before migration  
✅ Enable maintenance mode in production  
✅ Verify dependencies exist  
✅ Test rollback procedure on staging  
✅ Monitor migration performance  
✅ Document any issues encountered

---

**Migration Guide Version:** 1.0  
**Last Updated:** February 8, 2026  
**Status:** Ready for Production
