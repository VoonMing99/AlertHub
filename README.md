# AlertHub

## Overview

A **production-grade, multi-tenant alert management platform** built with Laravel.

AlertHub ingests webhook events (GitHub, Stripe, Monitoring), evaluates configurable rules, and delivers notifications through an extensible pipeline architecture.

---

## Features

-  Multi-tenant architecture (Organization-based)
-  Webhook ingestion (GitHub, Stripe, Monitoring, Custom)
-  Chain of Responsibility pipeline
-  Event-driven side effects
-  Queue-based async processing
-  Webhook signature verification (HMAC)
-  Metrics & engagement scoring (legacy module integration)
-  Comprehensive test coverage

---

## Quick Start

```bash
git clone https://github.com/VoonMing99/AlertHub.git
cd AlertHub
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

---

## Redis Setup

This project uses Redis for queue, cache, and locking.

### Start Redis (Docker)

``` bash
docker run -d -p 6379:6379 --name redis redis
```

### Environment Setup

``` env
QUEUE_CONNECTION=redis
CACHE_STORE=redis
REDIS_CLIENT=predis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
```

``` bash
composer require predis/predis
php artisan queue:work
```

---

## Digest Scheduling

Digest notifications run **daily at midnight** using Laravel scheduler.

### Run Scheduler Worker

```bash
php artisan schedule:work
```

### Manual Digest Execution

```bash
php artisan alerts:schedule-digests {project_id} {date}
```

---

## Postman Collection

You can import the Postman collection and environment from `/postman`.

### Steps:
1. Import both files into Postman
2. Set environment variables:
   - `api_token`        → Organization API token (used for authenticated API requests)
   - `project_uuid`     → Project identifier used in webhook endpoint URL
   - `source_key`       → Unique key for the webhook source (per project)
   - `signing_secret`   → Optional secret used to verify webhook signatures
3. Run requests in order:
   - Create project
   - Register webhook source
   - Send webhook event

The collection covers all endpoints listed in the API Overview Includes sample webhook payloads (GitHub, Stripe, Monitoring) Webhook endpoint is public and does not require authentication

---

## API Overview

The API follows RESTful conventions and exposes organization-scoped resources.

Key API design choices:

- Project endpoints are scoped to the authenticated organization
- Child resources are accessed through project routes
- List endpoints support pagination
- Notification lists support filtering
- API resources support conditional includes using the `includes` query parameter

### Auth
```
Authorization: Bearer {api_token}
```

### Core Endpoints

| Method | Endpoint | Description |
|--------|----------|-------------|
| `GET`  | `/api/projects` | List the organization's projects |
| `POST` | `/api/projects` | Create a new project |
| `GET`  | `/api/projects/{id}` | Get project detail |
| `PUT`  | `/api/projects/{id}` | Update a project |
| `GET`  | `/api/projects/{id}/subscribers` | List subscribers (paginated) |
| `POST` | `/api/projects/{id}/subscribers` | Create a subscriber |
| `GET`  | `/api/projects/{id}/notifications` | List notifications (filterable) |
| `POST` | `/api/projects/{id}/alert-rules` | Create an alert rule |
| `GET`  | `/api/projects/{id}/alert-rules` | List alert rules |
| `POST` | `/api/projects/{id}/webhook-sources` | Register a webhook source |
| `POST` | `/api/projects/{project_uuid}/{source_key}` | Receive webhook event (public endpoint) |

---

## Architecture

### Multi-Tenant Model

```
Organization
 └── Project
      ├── Subscriber
      ├── AlertRule
      ├── Notification
      └── WebhookSource
```

AlertHub uses a single-database multi-tenant architecture.

- `Organization` is the tenant boundary
- Each organization owns multiple projects
- All project-related resources belong to exactly one project
- API requests are authenticated using `Authorization: Bearer {api_token}`
- Tenant isolation is enforced through middleware and scoped queries
- Project-child resources are always resolved through the authenticated organization’s projects

This prevents one organization from accessing another organization’s projects, subscribers, alert rules, notifications, or webhook sources.

---

##  Design Decisions

### Pipeline (Chain of Responsibility)

Webhook events are processed using the Chain of Responsibility pattern.

Handlers run in this order:

1. `DeduplicationHandler`        → prevent duplicates
2. `ValidationHandler`           → validate payload
3. `SubscriberMatchHandler`      → resolve subscriber
4. `RuleEvaluationHandler`       → match rules
5. `NotificationDispatchHandler` → create & dispatch

Each handler can return one of three states:

- `CONTINUE` — continue to the next handler
- `QUIT` — stop processing
- `SKIP_TO_DISPATCH` — skip remaining handlers and dispatch notification

This keeps each processing step isolated, testable, and easy to extend.

---

### Event-Driven Architecture

When a notification is created, the application fires a `NotificationCreated` event.

Listeners handle secondary effects:

- `UpdateSubscriberStats`
  - increments `notification_count`
  - updates `last_notified_at`

- `CheckEscalation`
  - checks whether the subscriber exceeded the alert threshold
  - marks the notification as `escalated` when needed

Listener order matters because escalation logic depends on the updated subscriber stats.

---

### Queue-Based Processing

The system uses queued jobs for asynchronous processing.

Main jobs:

- `ProcessWebhookEvent`
  - runs the webhook event through the alert processing pipeline

- `SendNotification`
  - handles notification delivery

Jobs implement:
   - `ShouldQueue`
   - `ShouldBeUnique` (to prevent duplicates)

Jobs are configured with retry and backoff behavior, and use uniqueness constraints where appropriate to avoid duplicate processing.

---

### Multi-Tenant Architecture

Uses a single-database, scoped tenant model.

Why:
- Simpler to implement
- Avoids multi-database complexity
- Maintains data isolation via scoping

Trade-off:
- Less isolation than multi-database approach

---

### Redis for Queue & Cache

Redis is used for:

- Queue processing
- Cache storage
- Deduplication locks
- Job uniqueness support

This allows webhook processing and notification delivery to handle burst traffic more reliably.

---

## Test Coverage

Tests use an in-memory SQLite database for speed and isolation.  
This is configured in `phpunit.xml`, so no separate `.env.testing` file is required.
The test suite covers the main application flow, tenant boundaries, webhook processing pipeline, legacy bug fixes, and queue behavior.

Covered areas:

- Authentication and tenant isolation
- Organization-scoped project access
- Project creation and API behavior
- Includable API resources
- Notification filtering
- Public webhook endpoint dispatching
- Webhook signature validation
- Pipeline deduplication
- Payload validation failure handling
- Subscriber resolution from email or external ID
- Alert rule matching and notification creation
- Digest rule behavior
- Notification side effects
  - Subscriber stats update
  - Escalation checks
- Metrics aggregation scoped by project
- Engagement score cache isolation by context
- Queue job uniqueness

Run tests:

```bash
php artisan test
```

---

## Example Flow

1. Create Organization
2. Create Project
3. Register Webhook Source
4. Send Webhook
5. Pipeline processes event
6. Notification created
7. Subscriber stats updated & metrics tracked
8. (Optional) Digest scheduled for batch delivery

---

## Deliverables

- Laravel application with all **models, migrations, factories, and seeders**
- **Multi-tenant middleware** with organization-scoped queries
- **REST API** with resource transformation and includable relations
- **Webhook processing endpoint** with async job dispatch
- **Alert processing pipeline** using the Chain of Responsibility pattern
- **Event system** with correctly ordered listeners
- **Queue jobs** with uniqueness constraints and retry handling
- **AlertMetrics module** integrated with bug fixes applied
- **`README.md`** with setup instructions, architecture overview, API documentation, and design decisions
- **PHPUnit tests** covering the pipeline, webhook flow, and bug fixes
- **Database seeders** creating 2+ organizations with multiple projects
- **Working demo flow**: create org -> create project -> register webhook source -> receive webhook -> trace to notification

---

## Author

**Voon Cheng Ming**  
