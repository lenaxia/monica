# Deployment Checklist - Gift Tracking Feature

## Overview

This document provides a comprehensive step-by-step deployment guide for the Gift Tracking feature, including pre-deployment verification, deployment steps, post-deployment validation, and rollback procedures.

---

## Pre-Deployment Checklist

### 1. Code Review & Quality Assurance

- [ ] **All PRs merged to main branch**
  - Verify all feature PRs have been reviewed and approved
  - Check that no merge conflicts exist
  - Confirm CI/CD pipeline passes (green build)

- [ ] **Code quality checks passed**

  ```bash
  # Run PHPStan
  ./vendor/bin/phpstan analyse

  # Run PHP CS Fixer
  ./vendor/bin/php-cs-fixer fix --dry-run --diff

  # Run ESLint
  npm run lint
  ```

- [ ] **Test suite passes (100%)**

  ```bash
  # Run all tests
  php artisan test

  # Run specific gift tests
  php artisan test --testsuite=Unit --filter=Gift
  php artisan test --testsuite=Feature --filter=Gift

  # Run E2E tests
  php artisan dusk tests/E2E/Gift
  ```

- [ ] **Test coverage meets requirements**

  ```bash
  # Generate coverage report
  php artisan test --coverage --min=80

  # Verify gift domain coverage > 90%
  php artisan test --coverage-filter=app/Domains/Contact/Gift
  ```

### 2. Database Migration Verification

- [ ] **Review migration files**

  ```bash
  # List pending migrations
  php artisan migrate:status

  # Review gift tracking migrations
  cat database/migrations/*_add_gift_tracking_fields.php
  ```

- [ ] **Test migrations on staging database**

  ```bash
  # Backup staging database first
  php artisan db:backup staging

  # Run migrations
  php artisan migrate --env=staging

  # Verify schema changes
  php artisan db:show
  php artisan db:table gifts
  ```

- [ ] **Verify migration rollback works**

  ```bash
  # Test rollback on staging
  php artisan migrate:rollback --step=1 --env=staging

  # Verify data preservation
  php artisan tinker
  >>> \DB::table('gifts')->count()

  # Re-run migration
  php artisan migrate --env=staging
  ```

- [ ] **Check for potential data loss scenarios**
  - Review any data transformations
  - Verify foreign key constraints
  - Check cascade delete behavior
  - Validate default values for new columns

### 3. Dependency Check

- [ ] **Composer dependencies up to date**

  ```bash
  composer validate
  composer outdated
  ```

- [ ] **NPM dependencies up to date**

  ```bash
  npm outdated
  npm audit
  ```

- [ ] **No security vulnerabilities**
  ```bash
  composer audit
  npm audit --production
  ```

### 4. Frontend Assets

- [ ] **Build production assets**

  ```bash
  npm run build
  ```

- [ ] **Verify asset compilation**

  ```bash
  # Check manifest file
  cat public/build/manifest.json | jq

  # Verify file sizes
  ls -lh public/build/assets/
  ```

- [ ] **Test assets in staging environment**
  - Load gift pages in browser
  - Check for console errors
  - Verify all images/icons load
  - Test responsive design on mobile

### 5. Configuration Review

- [ ] **Environment variables documented**

  ```bash
  # Review .env.example for new variables
  cat .env.example | grep -i gift
  ```

- [ ] **Feature flags configured (if applicable)**

  ```bash
  # Check feature flag status
  php artisan config:cache
  php artisan tinker
  >>> config('features.gift_tracking_enabled')
  ```

- [ ] **Cache configuration reviewed**
  - Gift search cache TTL
  - ViewHelper cache settings
  - Query result caching

### 6. Documentation

- [ ] **API documentation updated**
  - Review API_CONTRACTS.md
  - Update OpenAPI/Swagger spec if used
  - Verify endpoint examples work

- [ ] **User documentation prepared**
  - Review USER_DOCUMENTATION.md
  - Prepare release notes
  - Create changelog entry

- [ ] **Developer documentation updated**
  - Update README-LLM.md with Gift domain info
  - Document new service layer classes
  - Add examples to contribution guide

---

## Staging Deployment

### 1. Pre-Deployment Backup

```bash
# Backup staging database
php artisan backup:run --only-db --env=staging

# Verify backup created
ls -lh storage/app/backups/

# Test backup integrity
php artisan backup:monitor
```

### 2. Deploy Code

```bash
# SSH into staging server
ssh deploy@staging.monica.app

# Navigate to application directory
cd /var/www/monica

# Pull latest code
git fetch origin
git checkout main
git pull origin main

# Verify correct commit
git log -1 --oneline
```

### 3. Install Dependencies

```bash
# Install PHP dependencies
composer install --no-dev --optimize-autoloader

# Install Node dependencies
npm ci

# Build assets
npm run build
```

### 4. Run Migrations

```bash
# Enable maintenance mode
php artisan down --message="Deploying Gift Tracking feature" --retry=60

# Run migrations
php artisan migrate --force

# Verify migration status
php artisan migrate:status
```

### 5. Clear Caches

```bash
# Clear all caches
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Rebuild caches
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### 6. Post-Deployment Verification (Staging)

```bash
# Disable maintenance mode
php artisan up

# Run smoke tests
php artisan test --testsuite=Feature --filter=GiftController

# Check application health
curl -f https://staging.monica.app/health || exit 1
```

### 7. Manual Testing on Staging

- [ ] **Authentication & Authorization**
  - [ ] Log in as user with MANAGE permission
  - [ ] Log in as user with VIEW permission
  - [ ] Log in as user with EDIT permission
  - [ ] Verify appropriate UI elements shown/hidden

- [ ] **Gift Creation**
  - [ ] Create received gift from life event
  - [ ] Create given gift from contact page
  - [ ] Create gift idea (is_an_idea = true)
  - [ ] Upload gift image (if implemented)
  - [ ] Verify data saved correctly in database

- [ ] **Gift Editing**
  - [ ] Edit existing gift
  - [ ] Update gift occasion
  - [ ] Change gift state
  - [ ] Update monetary value
  - [ ] Verify changes persisted

- [ ] **Gift Deletion**
  - [ ] Delete gift with confirmation
  - [ ] Verify cascade deletes (if applicable)
  - [ ] Check database record removed

- [ ] **Thank You Note Toggle**
  - [ ] Mark thank you note as sent
  - [ ] Unmark thank you note
  - [ ] Verify not available for given gifts

- [ ] **Search & Filter**
  - [ ] Search gifts by name
  - [ ] Search by description
  - [ ] Filter by occasion
  - [ ] Filter by state
  - [ ] Filter by giver

- [ ] **Performance**
  - [ ] Load gift index page (should load < 500ms)
  - [ ] Create gift (should complete < 100ms)
  - [ ] Search with 100+ gifts (should respond < 200ms)

### 8. Load Testing (Optional but Recommended)

```bash
# Install Apache Bench or use existing load testing tool
apt-get install apache2-utils

# Test gift index endpoint
ab -n 1000 -c 10 https://staging.monica.app/vaults/1/contacts/1/gifts

# Test gift creation endpoint
ab -n 100 -c 5 -p gift_payload.json -T application/json \
   https://staging.monica.app/api/gifts

# Analyze results
# - Check for 5xx errors (should be 0)
# - Verify response times < 500ms for p95
# - Check memory usage doesn't spike
```

---

## Production Deployment

### 1. Schedule Deployment Window

- [ ] **Notify stakeholders**
  - Send deployment notification email
  - Post in team Slack/Discord
  - Update status page

- [ ] **Choose low-traffic window**
  - Review analytics for optimal time
  - Typically: weekends or late evening
  - Allow 2-3 hours for deployment + verification

### 2. Pre-Production Backup

```bash
# SSH into production server
ssh deploy@monica.app

# Create full backup (database + files)
php artisan backup:run --env=production

# Verify backup success
php artisan backup:list

# Download backup copy locally
scp deploy@monica.app:/var/www/monica/storage/app/backups/latest.zip \
    ~/backups/monica_pre_gift_tracking_$(date +%Y%m%d).zip
```

### 3. Enable Maintenance Mode

```bash
# Enable maintenance mode with custom message
php artisan down \
    --render="errors::503" \
    --message="We're adding exciting new features. Back in 15 minutes!" \
    --retry=300

# Verify maintenance page displayed
curl https://monica.app | grep "maintenance"
```

### 4. Deploy Code to Production

```bash
# Pull latest code
git fetch origin
git checkout main
git pull origin main

# Verify deployment commit matches staging
git rev-parse HEAD
# Compare with staging: ssh deploy@staging.monica.app "cd /var/www/monica && git rev-parse HEAD"

# Install dependencies
composer install --no-dev --optimize-autoloader --no-interaction
npm ci --production
npm run build
```

### 5. Run Database Migrations

```bash
# Backup database one more time before migration
php artisan db:backup production --quick

# Run migrations
php artisan migrate --force

# Verify migration success
php artisan migrate:status | grep "add_gift_tracking_fields"
# Should show: Ran | 2026_02_08_000001_add_gift_tracking_fields.php
```

### 6. Verify Database Changes

```bash
# Connect to production database
php artisan tinker

# Verify new columns exist
>>> \Schema::hasColumn('gifts', 'life_event_id')
=> true
>>> \Schema::hasColumn('gifts', 'giver_contact_id')
=> true
>>> \Schema::hasColumn('gifts', 'recipient_contact_id')
=> true

# Check foreign key constraints
>>> \DB::select("SHOW CREATE TABLE gifts");

# Verify existing data integrity
>>> \App\Models\Gift::count()
>>> \App\Models\Gift::whereNotNull('life_event_id')->count()

exit
```

### 7. Clear Caches & Optimize

```bash
# Clear all caches
php artisan optimize:clear

# Rebuild optimized caches
php artisan optimize

# Warm up cache with common queries (optional)
php artisan cache:warm
```

### 8. Disable Maintenance Mode

```bash
# Bring application back online
php artisan up

# Verify site accessible
curl -f https://monica.app/health || echo "Health check failed!"
```

### 9. Restart Services

```bash
# Restart PHP-FPM
sudo systemctl restart php8.3-fpm

# Restart queue workers (if using)
php artisan queue:restart

# Restart web server
sudo systemctl reload nginx
# OR for Apache:
# sudo systemctl reload apache2

# Verify services running
sudo systemctl status php8.3-fpm
sudo systemctl status nginx
```

---

## Post-Deployment Verification (Production)

### 1. Automated Health Checks

```bash
# Run health check endpoint
curl https://monica.app/health
# Expected: {"status":"ok","timestamp":"..."}

# Check database connectivity
php artisan tinker
>>> \DB::connection()->getPdo()
>>> \App\Models\Gift::count()
exit

# Verify queue workers running
php artisan queue:monitor
```

### 2. Smoke Tests

```bash
# Run critical path tests on production
php artisan test --testsuite=Smoke --env=production

# Test gift endpoints
curl -H "Authorization: Bearer $API_TOKEN" \
     https://monica.app/api/vaults/1/contacts/1/gifts
```

### 3. Manual Verification Checklist

- [ ] **Basic functionality**
  - [ ] Navigate to contact page
  - [ ] Click "Gifts" tab
  - [ ] Verify gift list loads
  - [ ] Click "Add Gift" button
  - [ ] Create test gift
  - [ ] Edit test gift
  - [ ] Delete test gift

- [ ] **Cross-browser testing** (5 minutes per browser)
  - [ ] Chrome/Edge
  - [ ] Firefox
  - [ ] Safari (if applicable)
  - [ ] Mobile Safari (iOS)
  - [ ] Mobile Chrome (Android)

- [ ] **Permission scenarios**
  - [ ] Test with different user roles
  - [ ] Verify MANAGE users can create/edit/delete
  - [ ] Verify VIEW users cannot modify
  - [ ] Verify EDIT users can modify but not delete

### 4. Monitor Error Logs

```bash
# Watch Laravel logs for errors
tail -f storage/logs/laravel.log | grep -i error

# Watch Nginx error logs
sudo tail -f /var/log/nginx/error.log

# Check for PHP errors
sudo tail -f /var/log/php8.3-fpm.log
```

### 5. Monitor Application Metrics

Check monitoring dashboard for:

- [ ] **Response times**
  - Average response time < 200ms
  - P95 response time < 500ms
  - P99 response time < 1000ms

- [ ] **Error rates**
  - 4xx error rate < 1%
  - 5xx error rate < 0.1%
  - No spike in error rate

- [ ] **Database performance**
  - Query execution time < 50ms average
  - No slow query alerts
  - Connection pool healthy

- [ ] **Server resources**
  - CPU usage < 70%
  - Memory usage < 80%
  - Disk I/O normal
  - No disk space alerts

### 6. User Acceptance Testing (UAT)

- [ ] **Notify beta testers** (if applicable)
  - Send email to beta tester group
  - Provide testing instructions
  - Collect initial feedback

- [ ] **Monitor user activity**
  ```bash
  # Check gift creation activity
  php artisan tinker
  >>> \App\Models\Gift::whereDate('created_at', today())->count()
  >>> \App\Models\Gift::latest()->take(10)->get(['id', 'name', 'created_at'])
  exit
  ```

---

## Rollback Procedures

### When to Rollback

Initiate rollback if any of the following occur:

- Critical bugs preventing core functionality
- Data corruption or loss detected
- Error rate > 5%
- Performance degradation > 50%
- Security vulnerability discovered
- Database migration failure

### Rollback Level 1: Code Revert (No Migration Issues)

**Use when:** Code has issues but database is fine.

```bash
# Enable maintenance mode
php artisan down

# Revert to previous release
git log --oneline -10  # Find previous commit
git checkout <previous-commit-hash>

# Reinstall dependencies
composer install --no-dev --optimize-autoloader
npm ci
npm run build

# Clear caches
php artisan optimize:clear
php artisan optimize

# Restart services
sudo systemctl restart php8.3-fpm
sudo systemctl reload nginx

# Disable maintenance mode
php artisan up
```

### Rollback Level 2: Database Migration Rollback

**Use when:** Migration caused issues or data corruption.

```bash
# Enable maintenance mode
php artisan down

# Rollback migration
php artisan migrate:rollback --step=1 --force

# Verify rollback success
php artisan migrate:status

# Revert code
git checkout <previous-commit-hash>
composer install --no-dev --optimize-autoloader
npm ci && npm run build

# Clear caches
php artisan optimize:clear
php artisan optimize

# Restart services
sudo systemctl restart php8.3-fpm
sudo systemctl reload nginx

# Verify data integrity
php artisan tinker
>>> \App\Models\Gift::count()
>>> \App\Models\Contact::count()
>>> \App\Models\LifeEvent::count()
exit

# Disable maintenance mode
php artisan up
```

### Rollback Level 3: Full Database Restore

**Use when:** Severe data corruption or complete failure.

⚠️ **WARNING:** This will result in data loss for all changes made after backup.

```bash
# Enable maintenance mode
php artisan down --message="Emergency maintenance in progress"

# Stop all workers and services
php artisan queue:clear
sudo systemctl stop php8.3-fpm
sudo systemctl stop nginx

# Restore database from backup
# Option A: Using Laravel backup
php artisan backup:restore --backup=latest --force

# Option B: Using MySQL directly
mysql -u root -p monica_production < ~/backups/monica_pre_gift_tracking_20260208.sql

# Revert code
git checkout <previous-commit-hash>
composer install --no-dev --optimize-autoloader
npm ci && npm run build

# Clear all caches
php artisan optimize:clear
redis-cli FLUSHDB  # If using Redis
php artisan optimize

# Restart services
sudo systemctl start php8.3-fpm
sudo systemctl start nginx

# Verify application health
curl -f https://monica.app/health

# Run verification queries
php artisan tinker
>>> \App\Models\User::count()
>>> \App\Models\Contact::count()
>>> \App\Models\Gift::count()
exit

# Disable maintenance mode
php artisan up
```

### Post-Rollback Actions

1. **Notify stakeholders**

   ```
   Subject: Monica Deployment Rolled Back

   We experienced issues with the Gift Tracking feature deployment
   and have rolled back to the previous stable version.

   Status: All core functionality restored
   Impact: Gift tracking feature temporarily unavailable
   Next Steps: Investigating root cause, will reschedule deployment

   Timeline: Updated feature deployment planned for [DATE]
   ```

2. **Document rollback reason**

   ```bash
   # Create incident report
   cat > docs/INCIDENTS/2026-02-08-gift-tracking-rollback.md << EOF
   # Incident Report: Gift Tracking Deployment Rollback

   **Date:** 2026-02-08
   **Time:** 14:30 UTC
   **Severity:** High
   **Status:** Resolved

   ## Issue
   [Describe what went wrong]

   ## Impact
   [Describe user impact]

   ## Root Cause
   [Describe root cause]

   ## Resolution
   [Describe rollback steps taken]

   ## Prevention
   [List steps to prevent recurrence]

   ## Timeline
   - 14:15 - Deployment started
   - 14:25 - Issue detected
   - 14:30 - Rollback initiated
   - 14:45 - Rollback completed
   - 15:00 - Services verified healthy
   EOF
   ```

3. **Analyze root cause**
   - Review error logs
   - Analyze stack traces
   - Identify missing test coverage
   - Document lessons learned

4. **Plan remediation**
   - Fix identified issues
   - Add missing tests
   - Update deployment checklist
   - Schedule re-deployment

---

## Post-Deployment Monitoring (First 24 Hours)

### Hour 1: Critical Monitoring

- [ ] Monitor error logs continuously
- [ ] Check application metrics every 5 minutes
- [ ] Watch for user-reported issues
- [ ] Verify no data corruption

### Hours 2-8: Active Monitoring

- [ ] Check metrics every 30 minutes
- [ ] Review error rates
- [ ] Monitor performance
- [ ] Collect user feedback

### Hours 9-24: Passive Monitoring

- [ ] Check metrics every 2 hours
- [ ] Review daily error summary
- [ ] Analyze usage patterns
- [ ] Prepare status report

### Metrics to Monitor

```bash
# Set up monitoring script
cat > scripts/monitor-gift-feature.sh << 'EOF'
#!/bin/bash

echo "=== Gift Feature Monitoring ==="
echo "Timestamp: $(date)"
echo ""

# Count gift operations today
echo "Gift Operations Today:"
php artisan tinker --execute="
  echo 'Created: ' . \App\Models\Gift::whereDate('created_at', today())->count() . PHP_EOL;
  echo 'Updated: ' . \App\Models\Gift::whereDate('updated_at', today())->whereDate('created_at', '<', today())->count() . PHP_EOL;
"

# Check error rate
echo -e "\nRecent Errors:"
tail -100 storage/logs/laravel.log | grep -i "gift" | grep -i "error" | wc -l

# Check response times (if using monitoring tool)
echo -e "\nAverage Response Time (last hour):"
# Replace with your monitoring tool command
# Example: newrelic query "SELECT average(duration) FROM Transaction WHERE appName='Monica' AND name LIKE '%gift%' SINCE 1 hour ago"

# Check server resources
echo -e "\nServer Resources:"
echo "CPU: $(top -bn1 | grep "Cpu(s)" | awk '{print $2}')%"
echo "Memory: $(free -m | awk 'NR==2{printf "%.2f%%", $3*100/$2 }')"
echo "Disk: $(df -h / | awk 'NR==2{print $5}')"

echo ""
echo "=== End Report ==="
EOF

chmod +x scripts/monitor-gift-feature.sh

# Run monitoring every 30 minutes
watch -n 1800 ./scripts/monitor-gift-feature.sh
```

---

## Success Criteria

Deployment is considered successful when:

- ✅ All migrations completed without errors
- ✅ Zero 5xx errors in first hour
- ✅ < 0.5% 4xx error rate
- ✅ Average response time < 200ms
- ✅ P95 response time < 500ms
- ✅ All smoke tests pass
- ✅ No user-reported critical bugs
- ✅ No data integrity issues
- ✅ No rollback required
- ✅ Monitoring alerts normal
- ✅ Positive user feedback

---

## Communication Templates

### Pre-Deployment Announcement

```
Subject: Upcoming Feature Deployment - Gift Tracking

Hi Team,

We will be deploying the Gift Tracking feature to production:

Date: [DATE]
Time: [TIME] UTC
Duration: ~30 minutes
Impact: Brief maintenance window

What's New:
- Track gifts received at life events
- Link gifts to specific givers
- Mark thank you notes as sent
- Search and filter gift history

Questions? Contact: [EMAIL]
```

### Deployment Success Announcement

```
Subject: ✅ Gift Tracking Feature Deployed Successfully

Hi Team,

The Gift Tracking feature has been successfully deployed!

Status: ✅ Complete
Downtime: 12 minutes
Issues: None

The feature is now live for all users. Please share feedback!

Documentation: https://monica.app/docs/gifts
Support: [EMAIL]
```

### Rollback Announcement

```
Subject: ⚠️ Deployment Rollback - Gift Tracking

Hi Team,

We experienced issues with the Gift Tracking deployment and
have rolled back to the previous stable version.

Status: ✅ Core functionality restored
Impact: Gift feature temporarily unavailable
Cause: [BRIEF DESCRIPTION]

Next Steps:
- Root cause analysis in progress
- Fix scheduled for [DATE]
- Will update with timeline

Questions? Contact: [EMAIL]
```

---

## Lessons Learned Template

After successful deployment (or rollback), complete this retrospective:

```markdown
# Deployment Retrospective - Gift Tracking Feature

**Date:** [DATE]
**Outcome:** [Success/Rollback]
**Participants:** [NAMES]

## What Went Well

- [Item 1]
- [Item 2]

## What Could Be Improved

- [Item 1]
- [Item 2]

## Action Items

- [ ] [Action 1] - Owner: [NAME] - Due: [DATE]
- [ ] [Action 2] - Owner: [NAME] - Due: [DATE]

## Metrics

- Deployment duration: [TIME]
- Downtime: [TIME]
- Issues encountered: [COUNT]
- Time to resolution: [TIME]

## Documentation Updates Needed

- [ ] [Doc 1]
- [ ] [Doc 2]
```

---

## Emergency Contacts

**Deployment Team:**

- Lead Developer: [NAME] - [EMAIL] - [PHONE]
- DevOps Engineer: [NAME] - [EMAIL] - [PHONE]
- Database Admin: [NAME] - [EMAIL] - [PHONE]

**Escalation:**

- Technical Lead: [NAME] - [EMAIL] - [PHONE]
- Product Owner: [NAME] - [EMAIL] - [PHONE]

**External:**

- Hosting Provider Support: [PHONE/URL]
- Database Provider Support: [PHONE/URL]

---

## Conclusion

This checklist ensures a safe, repeatable deployment process with clear rollback procedures. Always prioritize user data safety and system stability over feature delivery speed.

**Remember:** When in doubt, roll back and investigate offline.
