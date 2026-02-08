# Monitoring Setup - Gift Tracking Feature

## Overview

This document outlines the monitoring, observability, and alerting strategy for the Gift Tracking feature. It includes metrics to track, logging configuration, alert thresholds, and dashboard setup.

---

## Monitoring Stack

### Recommended Tools

**Primary Stack:**

- **Application Monitoring:** Laravel Telescope (development) + Sentry (production)
- **Infrastructure:** Prometheus + Grafana
- **Log Aggregation:** ELK Stack (Elasticsearch, Logstash, Kibana) or Loki
- **Uptime:** UptimeRobot or Pingdom
- **APM:** New Relic or DataDog (optional, premium)

**Alternative Stack (Budget-Friendly):**

- **Application:** Sentry (free tier)
- **Infrastructure:** Built-in Laravel logging
- **Simple Dashboards:** Custom Laravel admin panel

---

## Application Metrics

### 1. Business Metrics

Track these metrics to understand feature adoption and usage:

```php
// app/Domains/Contact/Gift/Metrics/GiftMetricsCollector.php
<?php

namespace App\Domains\Contact\Gift\Metrics;

use App\Models\Gift;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class GiftMetricsCollector
{
    /**
     * Collect all gift-related metrics.
     */
    public static function collect(): array
    {
        return [
            // Feature adoption
            'total_gifts' => self::totalGifts(),
            'gifts_created_today' => self::giftsCreatedToday(),
            'gifts_created_this_week' => self::giftsCreatedThisWeek(),
            'gifts_created_this_month' => self::giftsCreatedThisMonth(),

            // User engagement
            'active_users_today' => self::activeUsersToday(),
            'active_users_this_week' => self::activeUsersThisWeek(),

            // Gift types
            'received_gifts_count' => self::receivedGiftsCount(),
            'given_gifts_count' => self::givenGiftsCount(),
            'gift_ideas_count' => self::giftIdeasCount(),

            // Thank you notes
            'thank_you_notes_sent_count' => self::thankYouNotesSentCount(),
            'thank_you_notes_pending_count' => self::thankYouNotesPendingCount(),

            // Life event integration
            'gifts_linked_to_events_count' => self::giftsLinkedToEventsCount(),

            // Performance
            'avg_gift_creation_time_ms' => self::avgGiftCreationTime(),
            'avg_gift_search_time_ms' => self::avgGiftSearchTime(),
        ];
    }

    private static function totalGifts(): int
    {
        return Cache::remember('metrics:total_gifts', 300, fn() =>
            Gift::count()
        );
    }

    private static function giftsCreatedToday(): int
    {
        return Cache::remember('metrics:gifts_today', 60, fn() =>
            Gift::whereDate('created_at', today())->count()
        );
    }

    private static function giftsCreatedThisWeek(): int
    {
        return Cache::remember('metrics:gifts_week', 300, fn() =>
            Gift::whereBetween('created_at', [
                now()->startOfWeek(),
                now()->endOfWeek()
            ])->count()
        );
    }

    private static function giftsCreatedThisMonth(): int
    {
        return Cache::remember('metrics:gifts_month', 3600, fn() =>
            Gift::whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
                ->count()
        );
    }

    private static function activeUsersToday(): int
    {
        return Cache::remember('metrics:active_users_today', 60, fn() =>
            Gift::whereDate('created_at', today())
                ->distinct('vault_id')
                ->count('vault_id')
        );
    }

    private static function activeUsersThisWeek(): int
    {
        return Cache::remember('metrics:active_users_week', 300, fn() =>
            Gift::whereBetween('created_at', [
                now()->startOfWeek(),
                now()->endOfWeek()
            ])
            ->distinct('vault_id')
            ->count('vault_id')
        );
    }

    private static function receivedGiftsCount(): int
    {
        return Cache::remember('metrics:received_gifts', 300, fn() =>
            Gift::where('type', 'received')->count()
        );
    }

    private static function givenGiftsCount(): int
    {
        return Cache::remember('metrics:given_gifts', 300, fn() =>
            Gift::where('type', 'given')->count()
        );
    }

    private static function giftIdeasCount(): int
    {
        return Cache::remember('metrics:gift_ideas', 300, fn() =>
            Gift::where('is_an_idea', true)->count()
        );
    }

    private static function thankYouNotesSentCount(): int
    {
        return Cache::remember('metrics:thank_you_sent', 300, fn() =>
            Gift::where('type', 'received')
                ->where('thank_you_sent', true)
                ->count()
        );
    }

    private static function thankYouNotesPendingCount(): int
    {
        return Cache::remember('metrics:thank_you_pending', 300, fn() =>
            Gift::where('type', 'received')
                ->where('thank_you_sent', false)
                ->count()
        );
    }

    private static function giftsLinkedToEventsCount(): int
    {
        return Cache::remember('metrics:gifts_with_events', 300, fn() =>
            Gift::whereNotNull('life_event_id')->count()
        );
    }

    private static function avgGiftCreationTime(): float
    {
        // This would be collected from performance monitoring
        // Placeholder returning cached value
        return Cache::get('metrics:avg_gift_creation_time', 0);
    }

    private static function avgGiftSearchTime(): float
    {
        // This would be collected from performance monitoring
        // Placeholder returning cached value
        return Cache::get('metrics:avg_gift_search_time', 0);
    }
}
```

### 2. Performance Metrics

Track service execution times:

```php
// app/Domains/Contact/Gift/Services/Concerns/TracksPerformance.php
<?php

namespace App\Domains\Contact\Gift\Services\Concerns;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

trait TracksPerformance
{
    protected float $startTime;

    /**
     * Start performance tracking.
     */
    protected function startPerformanceTracking(): void
    {
        $this->startTime = microtime(true);
    }

    /**
     * End performance tracking and log/cache results.
     */
    protected function endPerformanceTracking(string $operation): void
    {
        $duration = (microtime(true) - $this->startTime) * 1000; // ms

        // Log if exceeds threshold
        if ($duration > 100) {
            Log::warning("Slow gift operation: {$operation}", [
                'duration_ms' => $duration,
                'service' => static::class,
                'user_id' => $this->author?->id,
            ]);
        }

        // Update average in cache
        $key = "metrics:avg_{$operation}_time";
        $currentAvg = Cache::get($key, 0);
        $newAvg = ($currentAvg * 0.9) + ($duration * 0.1); // Exponential moving average
        Cache::put($key, $newAvg, 3600);

        // Send to monitoring service (Prometheus, DataDog, etc.)
        if (function_exists('prometheus_histogram_observe')) {
            prometheus_histogram_observe(
                'gift_operation_duration_seconds',
                $duration / 1000,
                ['operation' => $operation]
            );
        }
    }
}
```

Apply to services:

```php
// app/Domains/Contact/Gift/Services/CreateGift.php
use App\Domains\Contact\Gift\Services\Concerns\TracksPerformance;

class CreateGift extends BaseService
{
    use TracksPerformance;

    public function execute(array $data): Gift
    {
        $this->startPerformanceTracking();

        // ... existing logic ...

        $this->endPerformanceTracking('gift_creation');

        return $gift;
    }
}
```

### 3. Error Tracking

Enhanced error logging for gift operations:

```php
// config/logging.php - Add gift-specific channel
'channels' => [
    // ... existing channels ...

    'gift' => [
        'driver' => 'daily',
        'path' => storage_path('logs/gift.log'),
        'level' => env('LOG_LEVEL', 'debug'),
        'days' => 14,
        'formatter' => \Monolog\Formatter\JsonFormatter::class,
    ],
],
```

Log errors in services:

```php
use Illuminate\Support\Facades\Log;

try {
    $gift = $this->createGift($data);
} catch (\Exception $e) {
    Log::channel('gift')->error('Gift creation failed', [
        'error' => $e->getMessage(),
        'stack_trace' => $e->getTraceAsString(),
        'data' => $data,
        'user_id' => $this->author->id,
        'vault_id' => $data['vault_id'],
    ]);

    throw $e;
}
```

---

## Infrastructure Metrics

### 1. Database Performance

Monitor gift-related queries:

```sql
-- Slow query log analysis
-- Add to my.cnf or mariadb.cnf:
slow_query_log = 1
slow_query_log_file = /var/log/mysql/mysql-slow.log
long_query_time = 0.5

-- Monitor gift queries
SELECT
    COUNT(*) as query_count,
    AVG(query_time) as avg_time,
    MAX(query_time) as max_time,
    sql_text
FROM mysql.slow_log
WHERE sql_text LIKE '%gifts%'
GROUP BY sql_text
ORDER BY avg_time DESC;
```

### 2. API Response Times

Track endpoint performance:

```php
// app/Http/Middleware/MonitorGiftEndpoints.php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MonitorGiftEndpoints
{
    public function handle(Request $request, Closure $next)
    {
        $startTime = microtime(true);

        $response = $next($request);

        $duration = (microtime(true) - $startTime) * 1000;

        // Only monitor gift endpoints
        if (str_contains($request->path(), 'gifts')) {
            Log::channel('gift')->info('Gift endpoint accessed', [
                'method' => $request->method(),
                'url' => $request->fullUrl(),
                'duration_ms' => $duration,
                'status_code' => $response->status(),
                'user_id' => $request->user()?->id,
            ]);

            // Alert if slow
            if ($duration > 500) {
                Log::channel('gift')->warning('Slow gift endpoint', [
                    'url' => $request->fullUrl(),
                    'duration_ms' => $duration,
                ]);
            }
        }

        return $response;
    }
}
```

Register middleware:

```php
// app/Http/Kernel.php
protected $middlewareGroups = [
    'web' => [
        // ... existing middleware ...
        \App\Http\Middleware\MonitorGiftEndpoints::class,
    ],
];
```

---

## Prometheus Integration

### 1. Install Prometheus Exporter

```bash
composer require promphp/prometheus_client_php
composer require ensi/laravel-prometheus
```

### 2. Configure Prometheus

```php
// config/prometheus.php
<?php

return [
    'namespace' => 'monica',

    'metrics_route_enabled' => true,
    'metrics_route_path' => 'metrics',
    'metrics_route_middleware' => ['api'],

    'storage_adapter' => env('PROMETHEUS_STORAGE_ADAPTER', 'redis'),

    'redis_connection' => env('PROMETHEUS_REDIS_CONNECTION', 'default'),
];
```

### 3. Define Gift Metrics

```php
// app/Metrics/GiftMetrics.php
<?php

namespace App\Metrics;

use Ensi\LaravelPrometheus\Prometheus;

class GiftMetrics
{
    public static function registerMetrics(): void
    {
        // Counter: Total gifts created
        Prometheus::counter(
            'gift_created_total',
            'Total number of gifts created'
        )->labels(['type', 'vault_id']);

        // Counter: Total gift operations
        Prometheus::counter(
            'gift_operations_total',
            'Total number of gift operations'
        )->labels(['operation', 'status']);

        // Histogram: Gift operation duration
        Prometheus::histogram(
            'gift_operation_duration_seconds',
            'Duration of gift operations in seconds',
            [0.01, 0.05, 0.1, 0.25, 0.5, 1.0, 2.5, 5.0, 10.0]
        )->labels(['operation']);

        // Gauge: Active gifts count
        Prometheus::gauge(
            'gift_active_count',
            'Current number of active gifts'
        )->labels(['type']);

        // Gauge: Thank you notes pending
        Prometheus::gauge(
            'gift_thank_you_pending_count',
            'Number of gifts with pending thank you notes'
        );
    }

    public static function incrementGiftCreated(string $type, int $vaultId): void
    {
        Prometheus::counter('gift_created_total')
            ->labels([$type, (string)$vaultId])
            ->inc();
    }

    public static function recordOperationDuration(string $operation, float $durationSeconds): void
    {
        Prometheus::histogram('gift_operation_duration_seconds')
            ->labels([$operation])
            ->observe($durationSeconds);
    }

    public static function incrementOperation(string $operation, string $status): void
    {
        Prometheus::counter('gift_operations_total')
            ->labels([$operation, $status])
            ->inc();
    }
}
```

### 4. Use Metrics in Services

```php
// app/Domains/Contact/Gift/Services/CreateGift.php
use App\Metrics\GiftMetrics;

class CreateGift extends BaseService
{
    public function execute(array $data): Gift
    {
        $startTime = microtime(true);

        try {
            // ... gift creation logic ...

            $duration = microtime(true) - $startTime;
            GiftMetrics::recordOperationDuration('create_gift', $duration);
            GiftMetrics::incrementGiftCreated($gift->type, $gift->vault_id);
            GiftMetrics::incrementOperation('create', 'success');

            return $gift;
        } catch (\Exception $e) {
            GiftMetrics::incrementOperation('create', 'error');
            throw $e;
        }
    }
}
```

### 5. Prometheus Scrape Configuration

```yaml
# prometheus.yml
scrape_configs:
  - job_name: 'monica'
    scrape_interval: 15s
    metrics_path: '/metrics'
    static_configs:
      - targets: ['monica.app:80']
```

---

## Grafana Dashboard

### 1. Dashboard JSON

Create Grafana dashboard for gift metrics:

```json
{
  "dashboard": {
    "title": "Monica - Gift Tracking",
    "panels": [
      {
        "title": "Gifts Created (24h)",
        "targets": [
          {
            "expr": "sum(increase(monica_gift_created_total[24h]))"
          }
        ],
        "type": "stat"
      },
      {
        "title": "Gift Creation Rate",
        "targets": [
          {
            "expr": "rate(monica_gift_created_total[5m])",
            "legendFormat": "{{type}}"
          }
        ],
        "type": "graph"
      },
      {
        "title": "Gift Operation Duration (p95)",
        "targets": [
          {
            "expr": "histogram_quantile(0.95, rate(monica_gift_operation_duration_seconds_bucket[5m]))",
            "legendFormat": "{{operation}}"
          }
        ],
        "type": "graph"
      },
      {
        "title": "Gift Operations by Status",
        "targets": [
          {
            "expr": "sum by (status) (rate(monica_gift_operations_total[5m]))",
            "legendFormat": "{{status}}"
          }
        ],
        "type": "piechart"
      },
      {
        "title": "Thank You Notes Pending",
        "targets": [
          {
            "expr": "monica_gift_thank_you_pending_count"
          }
        ],
        "type": "stat"
      }
    ],
    "refresh": "30s"
  }
}
```

### 2. Key Panels

**Panel 1: Gift Creation Trends**

- Metric: `monica_gift_created_total`
- Visualization: Time series graph
- Group by: Gift type (received/given)

**Panel 2: Operation Performance**

- Metric: `monica_gift_operation_duration_seconds`
- Visualization: Histogram
- Percentiles: p50, p95, p99

**Panel 3: Error Rate**

- Metric: `monica_gift_operations_total{status="error"}`
- Visualization: Single stat with sparkline
- Alert threshold: > 1% error rate

**Panel 4: Active Users**

- Metric: Custom query from metrics collector
- Visualization: Gauge
- Comparison: Day over day

---

## Alerting Rules

### 1. Prometheus Alerts

```yaml
# prometheus/alerts/gift_alerts.yml
groups:
  - name: gift_tracking
    interval: 30s
    rules:
      # High error rate
      - alert: GiftOperationHighErrorRate
        expr: |
          (
            sum(rate(monica_gift_operations_total{status="error"}[5m]))
            /
            sum(rate(monica_gift_operations_total[5m]))
          ) > 0.05
        for: 5m
        labels:
          severity: warning
          component: gift_tracking
        annotations:
          summary: 'High error rate in gift operations'
          description: 'Gift operation error rate is {{ $value | humanizePercentage }} (threshold: 5%)'

      # Slow operations
      - alert: GiftOperationSlow
        expr: |
          histogram_quantile(0.95,
            rate(monica_gift_operation_duration_seconds_bucket[5m])
          ) > 1.0
        for: 10m
        labels:
          severity: warning
          component: gift_tracking
        annotations:
          summary: 'Gift operations are slow'
          description: '95th percentile response time is {{ $value }}s (threshold: 1s)'

      # Database connection issues
      - alert: GiftDatabaseErrors
        expr: |
          sum(rate(monica_gift_operations_total{status="db_error"}[5m])) > 0
        for: 2m
        labels:
          severity: critical
          component: gift_tracking
        annotations:
          summary: 'Gift database errors detected'
          description: 'Database errors occurring in gift operations'

      # No gift activity (might indicate system issue)
      - alert: NoGiftActivity
        expr: |
          sum(rate(monica_gift_operations_total[1h])) == 0
        for: 2h
        labels:
          severity: info
          component: gift_tracking
        annotations:
          summary: 'No gift activity detected'
          description: 'No gift operations in the last 2 hours (might be normal during off-hours)'
```

### 2. Alert Manager Configuration

```yaml
# alertmanager.yml
route:
  group_by: ['alertname', 'component']
  group_wait: 10s
  group_interval: 10s
  repeat_interval: 12h
  receiver: 'gift-team'
  routes:
    - match:
        component: gift_tracking
        severity: critical
      receiver: 'gift-oncall'
      continue: true

receivers:
  - name: 'gift-team'
    email_configs:
      - to: 'dev-team@monica.app'
        subject: '[Monica] {{ .GroupLabels.alertname }}'

  - name: 'gift-oncall'
    pagerduty_configs:
      - service_key: '<PAGERDUTY_SERVICE_KEY>'
    slack_configs:
      - api_url: '<SLACK_WEBHOOK_URL>'
        channel: '#alerts'
        title: 'Critical Gift Tracking Alert'
        text: '{{ range .Alerts }}{{ .Annotations.summary }}\n{{ end }}'
```

---

## Sentry Integration

### 1. Install Sentry

```bash
composer require sentry/sentry-laravel
php artisan sentry:publish
```

### 2. Configure Sentry

```php
// config/sentry.php
return [
    'dsn' => env('SENTRY_LARAVEL_DSN'),
    'environment' => env('APP_ENV', 'production'),
    'release' => env('SENTRY_RELEASE'),

    'breadcrumbs' => [
        'logs' => true,
        'sql_queries' => true,
        'sql_bindings' => true,
    ],

    'traces_sample_rate' => 1.0,

    'send_default_pii' => false,

    'tags' => [
        'feature' => 'gift_tracking',
    ],
];
```

### 3. Tag Gift Errors

```php
// app/Domains/Contact/Gift/Services/CreateGift.php
use Sentry\State\Scope;

try {
    $gift = $this->createGift($data);
} catch (\Exception $e) {
    \Sentry\withScope(function (Scope $scope) use ($e, $data) {
        $scope->setTag('feature', 'gift_tracking');
        $scope->setTag('operation', 'create_gift');
        $scope->setContext('gift_data', [
            'vault_id' => $data['vault_id'],
            'contact_id' => $data['contact_id'],
            'type' => $data['type'] ?? null,
        ]);
        $scope->setUser([
            'id' => $this->author->id,
            'email' => $this->author->email,
        ]);

        \Sentry\captureException($e);
    });

    throw $e;
}
```

---

## Health Check Endpoint

### 1. Create Health Check

```php
// app/Http/Controllers/HealthController.php
<?php

namespace App\Http\Controllers;

use App\Models\Gift;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class HealthController extends Controller
{
    public function check()
    {
        $checks = [
            'database' => $this->checkDatabase(),
            'cache' => $this->checkCache(),
            'gift_feature' => $this->checkGiftFeature(),
        ];

        $healthy = collect($checks)->every(fn($check) => $check['healthy']);

        return response()->json([
            'status' => $healthy ? 'healthy' : 'unhealthy',
            'timestamp' => now()->toIso8601String(),
            'checks' => $checks,
        ], $healthy ? 200 : 503);
    }

    private function checkDatabase(): array
    {
        try {
            DB::connection()->getPdo();
            return ['healthy' => true, 'message' => 'Database connected'];
        } catch (\Exception $e) {
            return ['healthy' => false, 'message' => 'Database unreachable'];
        }
    }

    private function checkCache(): array
    {
        try {
            Cache::put('health_check', 'ok', 10);
            $value = Cache::get('health_check');
            return [
                'healthy' => $value === 'ok',
                'message' => 'Cache operational'
            ];
        } catch (\Exception $e) {
            return ['healthy' => false, 'message' => 'Cache unavailable'];
        }
    }

    private function checkGiftFeature(): array
    {
        try {
            $count = Gift::count();
            return [
                'healthy' => true,
                'message' => 'Gift feature operational',
                'total_gifts' => $count,
            ];
        } catch (\Exception $e) {
            return [
                'healthy' => false,
                'message' => 'Gift feature error: ' . $e->getMessage(),
            ];
        }
    }
}
```

### 2. Register Route

```php
// routes/web.php
Route::get('/health', [HealthController::class, 'check']);
```

### 3. Monitor Health Endpoint

```bash
# Add to cron or monitoring service
*/5 * * * * curl -f https://monica.app/health || echo "Health check failed!"
```

---

## Log Aggregation

### 1. Structured Logging

```php
// app/Domains/Contact/Gift/Services/CreateGift.php
use Illuminate\Support\Facades\Log;

Log::channel('gift')->info('Gift created', [
    'gift_id' => $gift->id,
    'vault_id' => $gift->vault_id,
    'contact_id' => $gift->contact_id,
    'type' => $gift->type,
    'user_id' => $this->author->id,
    'duration_ms' => $duration,
    'timestamp' => now()->toIso8601String(),
]);
```

### 2. ELK Stack Queries

**Kibana Query Examples:**

```
# All gift operations today
@timestamp:[now/d TO now] AND feature:gift_tracking

# Gift creation errors
level:error AND operation:create_gift

# Slow operations (> 1s)
duration_ms:>1000 AND feature:gift_tracking

# User-specific gift activity
user_id:123 AND feature:gift_tracking
```

---

## Monitoring Checklist

### Daily Checks

- [ ] Review error rate (should be < 0.5%)
- [ ] Check average response time (should be < 200ms)
- [ ] Verify no critical alerts
- [ ] Review top 5 slowest queries

### Weekly Checks

- [ ] Analyze gift creation trends
- [ ] Review user adoption metrics
- [ ] Check database index performance
- [ ] Verify cache hit rates
- [ ] Review Sentry error patterns

### Monthly Checks

- [ ] Generate usage report
- [ ] Review capacity planning
- [ ] Analyze search performance
- [ ] Update alert thresholds if needed
- [ ] Review and optimize slow queries

---

## Alert Escalation Matrix

| Severity      | Response Time | Escalation                    | Notification      |
| ------------- | ------------- | ----------------------------- | ----------------- |
| **Info**      | Best effort   | None                          | Email             |
| **Warning**   | 1 hour        | Team lead if unresolved in 4h | Email + Slack     |
| **Critical**  | 15 minutes    | On-call engineer              | PagerDuty + Slack |
| **Emergency** | Immediate     | CTO + Team                    | All channels      |

---

## Summary

### Metrics Tracked

- ✅ 15+ business metrics
- ✅ Performance metrics (response time, duration)
- ✅ Error tracking and rates
- ✅ Database query performance
- ✅ Infrastructure health

### Alerting

- ✅ Error rate alerts
- ✅ Performance degradation alerts
- ✅ Database issue alerts
- ✅ Health check monitoring

### Dashboards

- ✅ Grafana dashboard with 5 key panels
- ✅ Real-time metrics (30s refresh)
- ✅ Historical trend analysis

### Tools Configured

- ✅ Prometheus + Grafana (metrics)
- ✅ Sentry (error tracking)
- ✅ Structured logging (ELK/Loki compatible)
- ✅ Health check endpoint

This monitoring setup provides comprehensive observability for the Gift Tracking feature, enabling proactive issue detection and rapid incident response.
