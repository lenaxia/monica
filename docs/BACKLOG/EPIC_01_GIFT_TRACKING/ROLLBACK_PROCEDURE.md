# Rollback Procedure - Gift Tracking Feature

## Overview

This document provides comprehensive emergency rollback procedures for the Gift Tracking feature. Use these procedures when critical issues are detected post-deployment.

---

## When to Initiate Rollback

### Critical Triggers (Immediate Rollback)

Initiate rollback immediately if:

- ✗ **Data Corruption:** Gift data is corrupted or lost
- ✗ **Database Errors:** Persistent database connection or query errors
- ✗ **Cascade Delete Issues:** Unintended data deletion
- ✗ **Foreign Key Violations:** Breaking existing functionality
- ✗ **Application Crashes:** 5xx errors > 5% for 5 minutes
- ✗ **Security Vulnerability:** Discovered exploitable bug
- ✗ **Performance Degradation:** Response time > 3x baseline
- ✗ **Migration Failure:** Migration partially completed

### Warning Triggers (Investigate First, May Rollback)

Investigate before deciding to rollback:

- ⚠️ **High Error Rate:** 4xx errors > 10%
- ⚠️ **Slow Queries:** Gift queries > 1 second consistently
- ⚠️ **User Reports:** Multiple critical bug reports
- ⚠️ **Failed Tests:** Post-deployment smoke tests failing
- ⚠️ **Cache Issues:** Gift caching not working correctly
- ⚠️ **UI Glitches:** Frontend not rendering properly

---

## Rollback Decision Matrix

| Issue                 | Severity     | Response Time | Action                        |
| --------------------- | ------------ | ------------- | ----------------------------- |
| Data corruption       | **Critical** | Immediate     | Level 3 Rollback + DB Restore |
| 5xx errors > 5%       | **Critical** | 5 minutes     | Level 2 Rollback              |
| Migration failed      | **High**     | 10 minutes    | Level 2 Rollback              |
| Performance 3x slower | **High**     | 15 minutes    | Level 1 or 2 Rollback         |
| UI not working        | **Medium**   | 30 minutes    | Level 1 Rollback              |
| Minor bugs            | **Low**      | Monitor       | Fix forward, no rollback      |

---

## Rollback Levels

### Level 1: Code-Only Rollback

**Use when:** Code has bugs but database is fine  
**Time:** ~5-10 minutes  
**Data Loss:** None

### Level 2: Code + Migration Rollback

**Use when:** Migration caused issues but no data corruption  
**Time:** ~10-15 minutes  
**Data Loss:** Any gifts created after deployment

### Level 3: Full System Restore

**Use when:** Data corruption or catastrophic failure  
**Time:** ~20-30 minutes  
**Data Loss:** All changes since backup (typically < 1 hour)

---

## Pre-Rollback Actions

### 1. Notify Stakeholders

```bash
# Send alert to team
cat > /tmp/rollback_alert.txt << 'EOF'
⚠️ ALERT: Gift Tracking Feature Rollback Initiated

Time: $(date)
Severity: [CRITICAL/HIGH/MEDIUM]
Issue: [Brief description]
Expected Downtime: [X minutes]
Status Page: https://status.monica.app

Updates will be posted every 15 minutes.
EOF

# Send via Slack, email, or notification system
# curl -X POST $SLACK_WEBHOOK -d @/tmp/rollback_alert.txt
```

### 2. Enable Maintenance Mode

```bash
# Enable maintenance mode
php artisan down \
    --render="errors::503" \
    --message="Emergency maintenance in progress. Back soon!" \
    --retry=600

# Verify maintenance page displayed
curl -I https://monica.app | grep 503
```

### 3. Stop Background Jobs

```bash
# Stop queue workers
php artisan queue:clear
php artisan horizon:terminate  # If using Horizon

# Stop scheduler
# (Disable in supervisor or kill cron jobs)
```

### 4. Document Current State

```bash
# Capture current state
cat > /tmp/rollback_state_$(date +%Y%m%d_%H%M%S).log << EOF
Rollback Started: $(date)
Current Git Commit: $(git rev-parse HEAD)
Current Branch: $(git branch --show-current)
Migration Status:
$(php artisan migrate:status)

Database Stats:
Total Gifts: $(php artisan tinker --execute="echo \App\Models\Gift::count();")
Total Users: $(php artisan tinker --execute="echo \App\Models\User::count();")
Total Contacts: $(php artisan tinker --execute="echo \App\Models\Contact::count();")
EOF

# Save to permanent location
cp /tmp/rollback_state_*.log ~/backups/
```

---

## Level 1: Code-Only Rollback

Use when database is fine but code has issues.

### Step 1: Identify Previous Commit

```bash
# View recent commits
git log --oneline -10

# Example output:
# 70c26aa feat: Add integration and E2E tests (Story 15) <- CURRENT
# fc26735 feat: Add advanced filtering (Story 14)
# 9ffb296 feat: Add life event linking (Story 13)
# a1b2c3d fix: Update contact feed items <- TARGET (before Gift feature)
```

### Step 2: Revert Code

```bash
# Checkout previous stable commit
git checkout a1b2c3d  # Replace with actual commit hash

# Or revert to specific tag
git checkout tags/v2.5.0  # Last stable version before Gift feature
```

### Step 3: Reinstall Dependencies

```bash
# Install PHP dependencies
composer install --no-dev --optimize-autoloader --no-interaction

# Install Node dependencies
npm ci --production

# Rebuild frontend assets
npm run build
```

### Step 4: Clear Caches

```bash
# Clear all application caches
php artisan optimize:clear

# Clear specific caches
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Rebuild optimized caches
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Step 5: Restart Services

```bash
# Restart PHP-FPM
sudo systemctl restart php8.3-fpm

# Restart web server
sudo systemctl reload nginx
# OR for Apache:
# sudo systemctl reload apache2

# Verify services running
sudo systemctl status php8.3-fpm
sudo systemctl status nginx
```

### Step 6: Disable Maintenance Mode

```bash
# Bring application back online
php artisan up

# Verify site accessible
curl -f https://monica.app/health || echo "Health check failed!"
```

### Step 7: Verify Rollback

```bash
# Check application is running
curl -I https://monica.app

# Check git status
git log -1 --oneline

# Check that gifts still exist (database not affected)
php artisan tinker --execute="echo 'Gifts: ' . \App\Models\Gift::count();"
```

---

## Level 2: Code + Migration Rollback

Use when migration caused issues.

### Step 1: Enable Maintenance Mode

```bash
php artisan down --message="Emergency rollback in progress"
```

### Step 2: Export Gift Data (Optional)

If you want to preserve gift data created after deployment:

```bash
# Export all gifts to JSON
php artisan tinker --execute="
  \$gifts = \App\Models\Gift::with(['occasion', 'state', 'contact', 'lifeEvent'])->get();
  file_put_contents('gifts_export_' . date('Ymd_His') . '.json', json_encode(\$gifts, JSON_PRETTY_PRINT));
  echo 'Exported ' . \$gifts->count() . ' gifts\n';
"

# Copy export to safe location
mv gifts_export_*.json ~/backups/
```

### Step 3: Rollback Migrations

```bash
# Check current migration status
php artisan migrate:status | grep gift

# Rollback gift migrations (last 3 migrations)
php artisan migrate:rollback --step=3 --force

# Verify migrations rolled back
php artisan migrate:status | grep gift
# Should show all 3 as "No" (not run)
```

### Step 4: Verify Database State

```bash
php artisan tinker
```

```php
// Verify tables removed
Schema::hasTable('gifts');           // Should return: false
Schema::hasTable('gift_occasions');  // Should return: false
Schema::hasTable('gift_states');     // Should return: false

// Verify core tables intact
Schema::hasTable('contacts');        // Should return: true
Schema::hasTable('users');           // Should return: true
Schema::hasTable('vaults');          // Should return: true

// Count core data
echo "Users: " . \App\Models\User::count() . "\n";
echo "Contacts: " . \App\Models\Contact::count() . "\n";
echo "Vaults: " . \App\Models\Vault::count() . "\n";

exit;
```

### Step 5: Revert Code

```bash
# Revert to previous stable commit
git checkout a1b2c3d  # Replace with actual commit

# Reinstall dependencies
composer install --no-dev --optimize-autoloader
npm ci --production
npm run build
```

### Step 6: Clear Caches

```bash
php artisan optimize:clear
php artisan optimize
```

### Step 7: Restart Services

```bash
sudo systemctl restart php8.3-fpm
sudo systemctl reload nginx
```

### Step 8: Disable Maintenance Mode

```bash
php artisan up
```

### Step 9: Verify Application

```bash
# Check health
curl https://monica.app/health

# Run smoke tests
php artisan test --testsuite=Smoke

# Verify no gift-related routes exist
php artisan route:list | grep gift  # Should return nothing

# Check error logs
tail -50 storage/logs/laravel.log | grep -i error
```

---

## Level 3: Full System Restore

Use for catastrophic failures or data corruption.

⚠️ **WARNING:** This will lose ALL data changes since the backup!

### Step 1: Assess Data Loss

```bash
# Determine backup age
ls -lh ~/backups/ | tail -5

# Example:
# backup_20260208_140000.sql  <- 2 hours old
# backup_20260208_120000.sql  <- 4 hours old

# Choose most recent backup BEFORE deployment
```

### Step 2: Stop All Services

```bash
# Stop web server
sudo systemctl stop nginx

# Stop PHP-FPM
sudo systemctl stop php8.3-fpm

# Stop queue workers
php artisan horizon:terminate
php artisan queue:clear

# Stop database (optional, only if corruption suspected)
# sudo systemctl stop mysql
```

### Step 3: Backup Current State

Even though we're restoring, backup current state for forensics:

```bash
# Quick database dump
mysqldump -u root -p monica_production > corrupted_db_$(date +%Y%m%d_%H%M%S).sql

# Move to forensics directory
mkdir -p ~/forensics/
mv corrupted_db_*.sql ~/forensics/
```

### Step 4: Restore Database

```bash
# Drop current database (⚠️ DESTRUCTIVE!)
mysql -u root -p -e "DROP DATABASE monica_production;"

# Recreate database
mysql -u root -p -e "CREATE DATABASE monica_production CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Restore from backup
mysql -u root -p monica_production < ~/backups/backup_20260208_120000.sql

# Verify restoration
mysql -u root -p -e "USE monica_production; SELECT COUNT(*) FROM users;"
```

### Step 5: Verify Database Integrity

```bash
php artisan tinker
```

```php
// Check table counts
echo "Users: " . \App\Models\User::count() . "\n";
echo "Contacts: " . \App\Models\Contact::count() . "\n";
echo "Vaults: " . \App\Models\Vault::count() . "\n";
echo "Life Events: " . \App\Models\LifeEvent::count() . "\n";

// Check if gift tables exist (should NOT exist)
echo "Gifts table exists: " . (Schema::hasTable('gifts') ? 'yes (ERROR!)' : 'no (correct)') . "\n";

// Verify recent user can log in
$user = \App\Models\User::orderBy('created_at', 'desc')->first();
echo "Most recent user: {$user->email}\n";

exit;
```

### Step 6: Revert Code

```bash
# Checkout previous stable commit
git checkout a1b2c3d

# Reinstall dependencies
composer install --no-dev --optimize-autoloader --no-interaction
npm ci --production
npm run build
```

### Step 7: Clear All Caches

```bash
# Clear application caches
php artisan optimize:clear

# Clear Redis (if using)
redis-cli FLUSHDB

# Clear file cache
rm -rf storage/framework/cache/*
rm -rf storage/framework/views/*

# Rebuild caches
php artisan optimize
```

### Step 8: Restart Services

```bash
# Start MySQL (if stopped)
# sudo systemctl start mysql

# Start PHP-FPM
sudo systemctl start php8.3-fpm

# Start web server
sudo systemctl start nginx

# Verify services
sudo systemctl status php8.3-fpm
sudo systemctl status nginx
sudo systemctl status mysql
```

### Step 9: Verify Application

```bash
# Check health endpoint
curl https://monica.app/health

# Test login page
curl -I https://monica.app/login

# Check for errors in logs
tail -100 storage/logs/laravel.log | grep -i error

# Run basic smoke tests
php artisan test --testsuite=Smoke
```

### Step 10: Disable Maintenance Mode

```bash
php artisan up
```

---

## Post-Rollback Actions

### 1. Document Incident

Create incident report:

```bash
cat > docs/INCIDENTS/2026-02-08-gift-tracking-rollback.md << 'EOF'
# Incident Report: Gift Tracking Feature Rollback

**Date:** 2026-02-08
**Time:** 14:30 UTC
**Severity:** High
**Rollback Level:** [1/2/3]
**Duration:** [X minutes]

## Issue Description

[Detailed description of what went wrong]

## Impact

- Users affected: [number]
- Downtime: [X minutes]
- Data lost: [description]
- Functionality impacted: [list]

## Root Cause

[Detailed analysis of root cause]

## Timeline

- 14:15 - Deployment started
- 14:20 - Issue detected
- 14:25 - Rollback decision made
- 14:30 - Rollback initiated
- 14:45 - Rollback completed
- 15:00 - Services verified healthy

## Resolution Steps

[Detailed steps taken to rollback]

## Data Recovery

[Any data recovered or lost]

## Lessons Learned

### What Went Wrong

1. [Item 1]
2. [Item 2]

### What Went Well

1. [Item 1]
2. [Item 2]

### Action Items

- [ ] [Action 1] - Owner: [NAME] - Due: [DATE]
- [ ] [Action 2] - Owner: [NAME] - Due: [DATE]
- [ ] [Action 3] - Owner: [NAME] - Due: [DATE]

## Prevention

[Steps to prevent this from happening again]

## Re-deployment Plan

[When and how we'll re-deploy safely]
EOF
```

### 2. Notify Stakeholders (Resolution)

```bash
# Send resolution notification
cat > /tmp/rollback_complete.txt << 'EOF'
✅ RESOLVED: Gift Tracking Feature Rollback Complete

Time: $(date)
Status: System restored and stable
Downtime: [X minutes]
Impact: [Brief description]

All systems operational. Gift feature temporarily disabled.
Detailed incident report: [URL]

Next steps: Root cause analysis and re-deployment plan.
EOF

# Send via communication channels
```

### 3. Analyze Logs

```bash
# Extract relevant logs
tail -1000 storage/logs/laravel.log | grep -i "gift\|error" > /tmp/gift_errors.log

# Extract database slow queries
tail -500 /var/log/mysql/mysql-slow.log > /tmp/slow_queries.log

# Copy to incident directory
mkdir -p ~/forensics/2026-02-08/
cp /tmp/gift_errors.log ~/forensics/2026-02-08/
cp /tmp/slow_queries.log ~/forensics/2026-02-08/
```

### 4. Run Full Test Suite

```bash
# Run all tests to ensure system integrity
php artisan test

# Run E2E tests
php artisan dusk

# Generate test report
php artisan test --coverage > test_report_post_rollback.txt
```

### 5. Monitor System for 24 Hours

```bash
# Set up enhanced monitoring script
cat > scripts/monitor_post_rollback.sh << 'EOF'
#!/bin/bash

while true; do
    echo "=== Post-Rollback Monitoring ==="
    echo "Time: $(date)"

    # Check error rate
    echo "Errors (last 5 min): $(tail -100 storage/logs/laravel.log | grep -i error | wc -l)"

    # Check response time
    curl -w "\nResponse time: %{time_total}s\n" -o /dev/null -s https://monica.app

    # Check database
    php artisan tinker --execute="echo 'DB OK: ' . (\DB::connection()->getPdo() ? 'yes' : 'no') . PHP_EOL;"

    echo "=============================="
    echo ""

    sleep 300  # Check every 5 minutes
done
EOF

chmod +x scripts/monitor_post_rollback.sh
nohup ./scripts/monitor_post_rollback.sh > monitoring.log 2>&1 &
```

### 6. Plan Re-Deployment

```markdown
## Re-Deployment Plan

### Pre-Requisites

- [ ] Root cause identified and fixed
- [ ] Additional tests added to prevent issue
- [ ] Code review completed
- [ ] Staging deployment successful for 48 hours
- [ ] Performance testing passed
- [ ] Team trained on new rollback procedures

### Timeline

- [DATE] - Fix implemented
- [DATE] - Staging deployment
- [DATE] - Production deployment (if staging stable)

### Risk Mitigation

1. [Mitigation 1]
2. [Mitigation 2]

### Rollback Criteria

- Error rate > 1%
- Response time > 2x baseline
- Any data corruption
```

---

## Rollback Verification Checklist

After rollback, verify:

- [ ] Application is accessible
- [ ] Health endpoint returns 200
- [ ] Users can log in
- [ ] Core features work (contacts, notes, etc.)
- [ ] No 5xx errors in logs
- [ ] Database is healthy
- [ ] All services running
- [ ] No gift-related routes exist
- [ ] No gift tables in database (if Level 2/3)
- [ ] Cache is working
- [ ] Queue is processing
- [ ] Error rate < 0.5%
- [ ] Response time < baseline + 10%

---

## Emergency Contacts

### Technical Team

- **Lead Developer:** [NAME] - [EMAIL] - [PHONE]
- **DevOps Engineer:** [NAME] - [EMAIL] - [PHONE]
- **Database Admin:** [NAME] - [EMAIL] - [PHONE]
- **On-Call Engineer:** [NAME] - [EMAIL] - [PHONE]

### Escalation

- **Technical Lead:** [NAME] - [EMAIL] - [PHONE]
- **CTO:** [NAME] - [EMAIL] - [PHONE]

### External Support

- **Hosting Provider:** [PHONE] - [SUPPORT URL]
- **Database Provider:** [PHONE] - [SUPPORT URL]

---

## Rollback Automation Script

Save as `scripts/emergency_rollback.sh`:

```bash
#!/bin/bash

set -e

ROLLBACK_LEVEL=${1:-1}
TARGET_COMMIT=${2:-HEAD~1}

echo "=== Emergency Rollback Script ==="
echo "Rollback Level: $ROLLBACK_LEVEL"
echo "Target Commit: $TARGET_COMMIT"
echo ""

# Enable maintenance mode
echo "Enabling maintenance mode..."
php artisan down --message="Emergency rollback in progress"

# Level 1: Code only
if [ "$ROLLBACK_LEVEL" -eq 1 ]; then
    echo "Level 1: Code-only rollback"
    git checkout $TARGET_COMMIT
    composer install --no-dev --optimize-autoloader
    npm ci --production
    npm run build
    php artisan optimize:clear
    php artisan optimize
    sudo systemctl restart php8.3-fpm
    sudo systemctl reload nginx
fi

# Level 2: Code + migrations
if [ "$ROLLBACK_LEVEL" -eq 2 ]; then
    echo "Level 2: Code + migrations rollback"
    php artisan migrate:rollback --step=3 --force
    git checkout $TARGET_COMMIT
    composer install --no-dev --optimize-autoloader
    npm ci --production
    npm run build
    php artisan optimize:clear
    php artisan optimize
    sudo systemctl restart php8.3-fpm
    sudo systemctl reload nginx
fi

# Level 3: Full restore (requires manual DB restore)
if [ "$ROLLBACK_LEVEL" -eq 3 ]; then
    echo "Level 3: Full system restore"
    echo "ERROR: Level 3 requires manual database restore!"
    echo "Please follow ROLLBACK_PROCEDURE.md for Level 3 instructions"
    exit 1
fi

# Disable maintenance mode
echo "Disabling maintenance mode..."
php artisan up

# Verify
echo "Verifying rollback..."
curl -f https://monica.app/health || echo "Health check failed!"

echo "=== Rollback Complete ==="
```

Usage:

```bash
# Level 1 rollback
./scripts/emergency_rollback.sh 1 a1b2c3d

# Level 2 rollback
./scripts/emergency_rollback.sh 2 a1b2c3d
```

---

## Summary

### Quick Reference

| Level | Use When         | Time      | Data Loss                 |
| ----- | ---------------- | --------- | ------------------------- |
| 1     | Code bugs        | 5-10 min  | None                      |
| 2     | Migration issues | 10-15 min | Gifts created post-deploy |
| 3     | Data corruption  | 20-30 min | All changes since backup  |

### Key Commands

```bash
# Enable maintenance
php artisan down

# Rollback migrations
php artisan migrate:rollback --step=3 --force

# Revert code
git checkout [previous-commit]

# Restore database
mysql -u root -p monica_production < backup.sql

# Disable maintenance
php artisan up
```

### Remember

✅ Always notify stakeholders first  
✅ Document everything  
✅ Verify before disabling maintenance mode  
✅ Monitor for 24 hours after rollback  
✅ Complete incident report  
✅ Plan safe re-deployment

---

**Rollback Procedure Version:** 1.0  
**Last Updated:** February 8, 2026  
**Status:** Ready for Emergency Use
