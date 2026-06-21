# OpsCenter

Centralized incident operations platform built with Laravel 12. OpsCenter receives errors from external systems via API, stores them, groups duplicates by fingerprint, and automatically runs AI analysis and optional autofix workflows against configured GitLab repositories.

## Stack

- Laravel 12, PHP 8.4, Blade, Tailwind CSS
- Apache + PHP in the same container
- MySQL 8.4
- Redis (cache, queues, rate limiting)
- Dedicated queue worker container

## Requirements

- Docker and Docker Compose
- Optional for local development without Docker: PHP 8.4+, Composer, Node.js 22+

## Installation

1. Clone or copy the project to your server:

```bash
cd /opt/Sistemas/OpsCenter
```

2. Create your environment file:

```bash
cp .env.example .env
```

3. Build and start all services:

```bash
docker compose up -d --build
```

4. Run migrations and seeders:

```bash
docker compose exec opscenter_app php artisan migrate --seed
```

5. Open the admin UI:

```
http://localhost:8090
```

## Automatic AI Analysis & Autofix Flow

When an incident arrives via API, OpsCenter runs the pipeline automatically — no button clicks required. Human review happens later in GitLab via merge request.

```
External system → API ingest → Register/group incident
    → AnalyzeIncidentWithAiJob (if eligible)
        → Clone/update GitLab repo
        → Checkout commit_hash or default branch
        → Extract & sanitize code context
        → AI analysis (probable cause, explanation, patch, risk, tests)
        → Save analysis → status: analyzed
    → ApplyAutofixPatchJob (if patch valid & autofix allowed)
        → Prepare autofix branch (never main/master/develop/staging/production)
        → Validate patch security
        → Apply patch → run safe validations (php -l, composer validate, pint, phpunit)
        → Commit → git push origin autofix --force-with-lease
        → status: autofix_committed
```

### When AI analysis runs

- Project has `ai_enabled` and repository configured
- Incident status is `new` or `reopened` (or re-analysis conditions met on open incidents)
- Incident has `file` and `line`
- Type is: `system`, `database`, `integration`, or `automation`

### When autofix runs

- Project has `autofix_enabled`
- Valid patch with acceptable risk (not `high`)
- Type is not: `security`, `business`, or `network`
- Not `critical` severity (unless `allow_critical_autofix`)
- Daily limit (`max_daily_autofixes`) not exceeded

### Incident statuses

`new`, `queued_for_analysis`, `analyzing`, `analyzed`, `autofix_queued`, `autofix_applying`, `autofix_committed`, `autofix_failed`, `resolved`, `ignored`, `reopened`

### Project automation settings

Configure per project in `project_automation_settings`:

| Field | Description |
|-------|-------------|
| `ai_enabled` | Enable automatic AI analysis |
| `autofix_enabled` | Enable automatic patch commit/push |
| `allow_critical_autofix` | Allow autofix on critical severity |
| `max_daily_autofixes` | Rate limit per project per day |
| `allowed_incident_types_json` | Types eligible for AI |
| `blocked_paths_json` / `allowed_paths_json` | Patch path restrictions |
| `reanalysis_interval_hours` | Hours before re-analyzing repeated occurrences |

Git settings on `projects`: `gitlab_url`, `gitlab_project_id`, `gitlab_repository_url`, `gitlab_default_branch`, `gitlab_token_encrypted`, `autofix_branch`

### AI configuration

```env
AI_PROVIDER=stub          # stub (default) or openai-compatible
AI_API_KEY=
AI_MODEL=gpt-4o-mini
AI_BASE_URL=https://api.openai.com/v1
```

### Recovery commands

```bash
# Queue analysis for pending new/reopened incidents
php artisan opscenter:analyze-pending-incidents

# Retry autofix for a failed incident
php artisan opscenter:retry-failed-autofix {incident_id}
```

The admin UI provides **Retry AI Analysis**, **Retry Autofix**, **Mark Resolved**, and **Mark Ignored** only — no buttons to start the automatic flow.

## Initial Admin User

The seeder creates a default admin account:

| Field | Value |
|-------|-------|
| Email | `admin@opscenter.local` |
| Password | `password` |

Override these in `.env` before seeding:

```env
ADMIN_NAME="OpsCenter Admin"
ADMIN_EMAIL=admin@opscenter.local
ADMIN_PASSWORD=password
```

## Create a Project

1. Sign in to the admin UI
2. Go to **Projects** → **New Project**
3. Enter name, code, and description
4. Configure GitLab repository URL and automation settings
5. Save the project

A sample project `sample-app` is also created by the seeder.

## Generate an API Key

1. Open a project detail page
2. Click **Manage API Keys**
3. Enter a key name and click **Generate API Key**
4. Copy the raw key immediately — it is shown only once

## Send an Incident (curl)

Replace `YOUR_API_KEY` with the raw key generated above:

```bash
curl -X POST http://localhost:8090/api/v1/incidents \
  -H "Authorization: Bearer YOUR_API_KEY" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "environment": "production",
    "type": "system",
    "category": "exception",
    "severity": "high",
    "module": "Inventory",
    "operation": "StockMovementController@store",
    "message": "Trying to access array offset on null",
    "exception_class": "ErrorException",
    "file": "app/Http/Controllers/StockMovementController.php",
    "line": 87,
    "stack_trace": "Trace...",
    "context": {
      "route": "/api/stock-movements",
      "method": "POST",
      "user_id": 15
    },
    "request_id": "req_abc123",
    "correlation_id": "order_987",
    "commit_hash": "a8f31c2",
    "occurred_at": "2026-06-21T10:30:00-04:00"
  }'
```

Expected response:

```json
{
  "success": true,
  "incident_id": 1,
  "occurrence_id": 1,
  "status": "new",
  "grouped": false
}
```

Analysis and autofix jobs are dispatched automatically when project automation is enabled.

## Queue Worker

A dedicated worker container (`opscenter_queue`) runs automatically via Docker Compose:

```bash
docker compose exec opscenter_app php artisan queue:work
```

## Development

Run tests:

```bash
php artisan test
```

Format code with Laravel Pint:

```bash
./vendor/bin/pint
```

## API Authentication

All API requests must include:

```
Authorization: Bearer {PROJECT_API_KEY}
```

## Security Notes

- API keys are hashed with SHA-256 before storage
- Sensitive payload fields are recursively redacted
- GitLab tokens are encrypted at rest
- Autofix never merges, deploys, or pushes to protected branches
- Patch security blocks `.env`, credentials, mass deletions, and suspicious shell commands
- Pre-commit validations are read-only (no install/migrate/seed)
