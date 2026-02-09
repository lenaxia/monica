#!/bin/bash

# Gift Tracking - Deployment Verification Script
# Version: 1.0
# Usage: ./verify_deployment.sh [environment]
# Example: ./verify_deployment.sh production

set -e

ENV=${1:-staging}
TIMESTAMP=$(date +%Y%m%d_%H%M%S)
LOG_FILE="deployment_verification_${ENV}_${TIMESTAMP}.log"

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

echo "======================================"
echo "Gift Tracking Deployment Verification"
echo "Environment: $ENV"
echo "Timestamp: $(date)"
echo "======================================"
echo ""

# Function to print status
print_status() {
    local status=$1
    local message=$2
    if [ "$status" -eq 0 ]; then
        echo -e "${GREEN}✓${NC} $message"
    else
        echo -e "${RED}✗${NC} $message"
    fi
}

# Function to print warning
print_warning() {
    echo -e "${YELLOW}⚠${NC} $1"
}

# Initialize pass/fail counters
PASSED=0
FAILED=0

# Redirect output to log file
exec > >(tee -a "$LOG_FILE")
exec 2>&1

echo "=== 1. Environment Check ==="
echo ""

# Check PHP version
echo -n "Checking PHP version... "
PHP_VERSION=$(php -r 'echo PHP_VERSION;')
if [[ $(echo "$PHP_VERSION >= 8.1" | bc -l) -eq 1 ]]; then
    print_status 0 "PHP $PHP_VERSION"
    ((PASSED++))
else
    print_status 1 "PHP $PHP_VERSION (requires >= 8.1)"
    ((FAILED++))
fi

# Check Laravel is accessible
echo -n "Checking Laravel... "
if php artisan --version > /dev/null 2>&1; then
    LARAVEL_VERSION=$(php artisan --version | awk '{print $3}')
    print_status 0 "Laravel $LARAVEL_VERSION"
    ((PASSED++))
else
    print_status 1 "Laravel not accessible"
    ((FAILED++))
fi

# Check database connection
echo -n "Checking database connection... "
if php artisan tinker --execute="echo 'OK';" > /dev/null 2>&1; then
    DB_NAME=$(php artisan tinker --execute="echo \DB::connection()->getDatabaseName();" 2>/dev/null | tail -1)
    print_status 0 "Connected to $DB_NAME"
    ((PASSED++))
else
    print_status 1 "Database connection failed"
    ((FAILED++))
fi

echo ""
echo "=== 2. Migration Status Check ==="
echo ""

# Check if gift migrations are run
echo "Checking gift tracking migrations..."

MIGRATION_1=$(php artisan migrate:status | grep -c "2026_02_08_005807_create_gifts_table" || echo 0)
MIGRATION_2=$(php artisan migrate:status | grep -c "2026_02_08_100741_add_gift_occasion_state_foreign_keys" || echo 0)
MIGRATION_3=$(php artisan migrate:status | grep -c "2026_02_08_120000_add_indexes_to_gift_occasions_and_states" || echo 0)

if [ "$MIGRATION_1" -gt 0 ]; then
    print_status 0 "create_gifts_table migration"
    ((PASSED++))
else
    print_status 1 "create_gifts_table migration NOT RUN"
    ((FAILED++))
fi

if [ "$MIGRATION_2" -gt 0 ]; then
    print_status 0 "add_gift_occasion_state_foreign_keys migration"
    ((PASSED++))
else
    print_status 1 "add_gift_occasion_state_foreign_keys migration NOT RUN"
    ((FAILED++))
fi

if [ "$MIGRATION_3" -gt 0 ]; then
    print_status 0 "add_indexes_to_gift_occasions_and_states migration"
    ((PASSED++))
else
    print_status 1 "add_indexes_to_gift_occasions_and_states migration NOT RUN"
    ((FAILED++))
fi

echo ""
echo "=== 3. Database Schema Verification ==="
echo ""

# Check tables exist
echo "Checking database tables..."

TABLES_EXIST=$(php artisan tinker --execute="
    \$gifts = \Schema::hasTable('gifts') ? 1 : 0;
    \$occasions = \Schema::hasTable('gift_occasions') ? 1 : 0;
    \$states = \Schema::hasTable('gift_states') ? 1 : 0;
    echo \$gifts . ',' . \$occasions . ',' . \$states;
" 2>/dev/null | tail -1)

IFS=',' read -r GIFTS_TABLE OCCASIONS_TABLE STATES_TABLE <<< "$TABLES_EXIST"

if [ "$GIFTS_TABLE" -eq 1 ]; then
    print_status 0 "gifts table exists"
    ((PASSED++))
else
    print_status 1 "gifts table missing"
    ((FAILED++))
fi

if [ "$OCCASIONS_TABLE" -eq 1 ]; then
    print_status 0 "gift_occasions table exists"
    ((PASSED++))
else
    print_status 1 "gift_occasions table missing"
    ((FAILED++))
fi

if [ "$STATES_TABLE" -eq 1 ]; then
    print_status 0 "gift_states table exists"
    ((PASSED++))
else
    print_status 1 "gift_states table missing"
    ((FAILED++))
fi

# Check column counts
if [ "$GIFTS_TABLE" -eq 1 ]; then
    GIFTS_COLUMNS=$(php artisan tinker --execute="echo count(\Schema::getColumnListing('gifts'));" 2>/dev/null | tail -1)
    if [ "$GIFTS_COLUMNS" -eq 23 ]; then
        print_status 0 "gifts table has 23 columns"
        ((PASSED++))
    else
        print_status 1 "gifts table has $GIFTS_COLUMNS columns (expected 23)"
        ((FAILED++))
    fi
fi

echo ""
echo "=== 4. Model Verification ==="
echo ""

# Check models are loadable
echo "Checking Laravel models..."

MODELS=$(php artisan tinker --execute="
    \$gift = class_exists('\App\Models\Gift') ? 1 : 0;
    \$occasion = class_exists('\App\Models\GiftOccasion') ? 1 : 0;
    \$state = class_exists('\App\Models\GiftState') ? 1 : 0;
    echo \$gift . ',' . \$occasion . ',' . \$state;
" 2>/dev/null | tail -1)

IFS=',' read -r GIFT_MODEL OCCASION_MODEL STATE_MODEL <<< "$MODELS"

if [ "$GIFT_MODEL" -eq 1 ]; then
    print_status 0 "Gift model loads"
    ((PASSED++))
else
    print_status 1 "Gift model not found"
    ((FAILED++))
fi

if [ "$OCCASION_MODEL" -eq 1 ]; then
    print_status 0 "GiftOccasion model loads"
    ((PASSED++))
else
    print_status 1 "GiftOccasion model not found"
    ((FAILED++))
fi

if [ "$STATE_MODEL" -eq 1 ]; then
    print_status 0 "GiftState model loads"
    ((PASSED++))
else
    print_status 1 "GiftState model not found"
    ((FAILED++))
fi

echo ""
echo "=== 5. Routes Verification ==="
echo ""

# Check gift routes registered
echo "Checking gift routes..."

ROUTES_COUNT=$(php artisan route:list --name=gifts | grep -c "gifts" || echo 0)

if [ "$ROUTES_COUNT" -gt 0 ]; then
    print_status 0 "$ROUTES_COUNT gift routes registered"
    ((PASSED++))
else
    print_status 1 "No gift routes found"
    ((FAILED++))
fi

# Check specific routes exist
GIFT_INDEX=$(php artisan route:list | grep -c "gifts.index" || echo 0)
GIFT_STORE=$(php artisan route:list | grep -c "gifts.store" || echo 0)
GIFT_UPDATE=$(php artisan route:list | grep -c "gifts.update" || echo 0)
GIFT_DESTROY=$(php artisan route:list | grep -c "gifts.destroy" || echo 0)

if [ "$GIFT_INDEX" -gt 0 ]; then
    print_status 0 "gifts.index route exists"
    ((PASSED++))
else
    print_status 1 "gifts.index route missing"
    ((FAILED++))
fi

if [ "$GIFT_STORE" -gt 0 ]; then
    print_status 0 "gifts.store route exists"
    ((PASSED++))
else
    print_status 1 "gifts.store route missing"
    ((FAILED++))
fi

echo ""
echo "=== 6. Service Layer Verification ==="
echo ""

# Check service classes exist
echo "Checking service classes..."

SERVICES=$(php artisan tinker --execute="
    \$create = class_exists('\App\Domains\Contact\ManageGifts\Services\CreateGift') ? 1 : 0;
    \$update = class_exists('\App\Domains\Contact\ManageGifts\Services\UpdateGift') ? 1 : 0;
    \$destroy = class_exists('\App\Domains\Contact\ManageGifts\Services\DestroyGift') ? 1 : 0;
    \$toggle = class_exists('\App\Domains\Contact\ManageGifts\Services\ToggleThankYouSent') ? 1 : 0;
    echo \$create . ',' . \$update . ',' . \$destroy . ',' . \$toggle;
" 2>/dev/null | tail -1)

IFS=',' read -r CREATE_SVC UPDATE_SVC DESTROY_SVC TOGGLE_SVC <<< "$SERVICES"

if [ "$CREATE_SVC" -eq 1 ]; then
    print_status 0 "CreateGift service exists"
    ((PASSED++))
else
    print_status 1 "CreateGift service not found"
    ((FAILED++))
fi

if [ "$UPDATE_SVC" -eq 1 ]; then
    print_status 0 "UpdateGift service exists"
    ((PASSED++))
else
    print_status 1 "UpdateGift service not found"
    ((FAILED++))
fi

if [ "$DESTROY_SVC" -eq 1 ]; then
    print_status 0 "DestroyGift service exists"
    ((PASSED++))
else
    print_status 1 "DestroyGift service not found"
    ((FAILED++))
fi

if [ "$TOGGLE_SVC" -eq 1 ]; then
    print_status 0 "ToggleThankYouSent service exists"
    ((PASSED++))
else
    print_status 1 "ToggleThankYouSent service not found"
    ((FAILED++))
fi

echo ""
echo "=== 7. Functional Test ==="
echo ""

# Attempt to create and delete a test gift
echo "Running functional test..."

TEST_RESULT=$(php artisan tinker --execute="
    try {
        \$account = \App\Models\Account::first();
        \$contact = \App\Models\Contact::first();
        
        if (!\$account || !\$contact) {
            echo 'SKIP';
            exit;
        }
        
        // Create test gift
        \$gift = new \App\Models\Gift();
        \$gift->contact_id = \$contact->id;
        \$gift->type = 'received';
        \$gift->name = 'TEST_DEPLOYMENT_VERIFICATION';
        \$gift->description = 'Automated test - safe to delete';
        \$gift->is_an_idea = false;
        \$gift->thank_you_sent = false;
        \$gift->save();
        
        \$giftId = \$gift->id;
        
        // Verify created
        \$found = \App\Models\Gift::find(\$giftId);
        if (!\$found) {
            echo 'CREATE_FAILED';
            exit;
        }
        
        // Delete test gift
        \$found->delete();
        
        // Verify deleted
        \$deleted = \App\Models\Gift::find(\$giftId);
        if (\$deleted) {
            echo 'DELETE_FAILED';
            exit;
        }
        
        echo 'SUCCESS';
    } catch (\Exception \$e) {
        echo 'ERROR:' . \$e->getMessage();
    }
" 2>/dev/null | tail -1)

if [ "$TEST_RESULT" == "SUCCESS" ]; then
    print_status 0 "Create and delete test passed"
    ((PASSED++))
elif [ "$TEST_RESULT" == "SKIP" ]; then
    print_warning "Functional test skipped (no data available)"
else
    print_status 1 "Functional test failed: $TEST_RESULT"
    ((FAILED++))
fi

echo ""
echo "=== 8. Frontend Assets Check ==="
echo ""

# Check if build directory exists
if [ -d "public/build" ]; then
    print_status 0 "Build directory exists"
    ((PASSED++))
    
    # Check manifest file
    if [ -f "public/build/manifest.json" ]; then
        print_status 0 "Manifest file exists"
        ((PASSED++))
    else
        print_status 1 "Manifest file missing"
        ((FAILED++))
    fi
else
    print_status 1 "Build directory missing"
    ((FAILED++))
fi

echo ""
echo "=== 9. Cache Status ==="
echo ""

# Check cache configuration
CACHE_STATUS=$(php artisan config:show cache.default 2>/dev/null || echo "unknown")
print_status 0 "Cache driver: $CACHE_STATUS"

# Clear and warm cache
echo "Clearing caches..."
php artisan config:clear > /dev/null 2>&1
php artisan route:clear > /dev/null 2>&1
php artisan view:clear > /dev/null 2>&1

echo "Rebuilding caches..."
php artisan config:cache > /dev/null 2>&1
php artisan route:cache > /dev/null 2>&1
php artisan view:cache > /dev/null 2>&1

print_status 0 "Caches rebuilt"
((PASSED++))

echo ""
echo "=== 10. Documentation Check ==="
echo ""

# Check if documentation files exist
DOCS=(
    "docs/BACKLOG/EPIC_01_GIFT_TRACKING/USER_DOCUMENTATION.md"
    "docs/BACKLOG/EPIC_01_GIFT_TRACKING/DEPLOYMENT_CHECKLIST.md"
    "docs/BACKLOG/EPIC_01_GIFT_TRACKING/MIGRATION_GUIDE.md"
    "docs/BACKLOG/EPIC_01_GIFT_TRACKING/ROLLBACK_PROCEDURE.md"
    "docs/BACKLOG/EPIC_01_GIFT_TRACKING/PERFORMANCE_BASELINE.md"
    "docs/BACKLOG/EPIC_01_GIFT_TRACKING/MONITORING_SETUP.md"
    "docs/BACKLOG/EPIC_01_GIFT_TRACKING/SUPPORT_GUIDE.md"
)

for doc in "${DOCS[@]}"; do
    if [ -f "$doc" ]; then
        print_status 0 "$(basename $doc)"
        ((PASSED++))
    else
        print_status 1 "$(basename $doc) missing"
        ((FAILED++))
    fi
done

echo ""
echo "======================================"
echo "Verification Summary"
echo "======================================"
echo ""
echo "Total Checks: $((PASSED + FAILED))"
echo -e "${GREEN}Passed: $PASSED${NC}"
echo -e "${RED}Failed: $FAILED${NC}"
echo ""

if [ "$FAILED" -eq 0 ]; then
    echo -e "${GREEN}✓ ALL CHECKS PASSED${NC}"
    echo "Deployment verification successful!"
    echo ""
    echo "Next steps:"
    echo "1. Run smoke tests: php artisan test --testsuite=Smoke"
    echo "2. Monitor error logs: tail -f storage/logs/laravel.log"
    echo "3. Check health endpoint: curl https://$(hostname)/health"
    echo ""
    EXIT_CODE=0
else
    echo -e "${RED}✗ VERIFICATION FAILED${NC}"
    echo "Please fix the failed checks before proceeding."
    echo ""
    echo "Troubleshooting:"
    echo "1. Review MIGRATION_GUIDE.md"
    echo "2. Check ROLLBACK_PROCEDURE.md if needed"
    echo "3. Contact technical team if issues persist"
    echo ""
    EXIT_CODE=1
fi

echo "Log file: $LOG_FILE"
echo "======================================"

exit $EXIT_CODE
