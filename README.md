<div align="center" style="margin: 24px 0 72px; padding: 0 0 40px;">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset=".github/assets/logo-dark.svg">
    <img alt="Avnora" src=".github/assets/logo-light.svg" height="56">
  </picture>
</div>

<h2>About AvnoraPHP</h2>

> **Note:** This repository contains the core code of the AvnoraPHP framework. If you want to build an application using AvnoraPHP, start with the [Quick Start](#quick-start).

**AvnoraPHP is a full-stack PHP framework for building ambitious web applications.**

We believe building software should be a productive, rewarding experience from day one. AvnoraPHP gives you everything you need out of the box, including routing, database access, authentication, queues, caching, validation, security, logging, testing, and developer tooling.

---

## Quick Start

```sh
php avnora key:generate
php avnora migrate
php avnora serve
```

Visit:
- `http://localhost:7272/` — AvnoraPHP welcome page
- `http://localhost:7272/docs` — Auto-generated OpenAPI 3.0 explorer
- `http://localhost:7272/health` — System health & metrics actuator

---

## Core Capabilities

- **Router & DI Container:** Named routes, route groups, PHP 8 attribute routing (`#[Get]`, `#[Post]`, `#[Put]`, `#[Patch]`, `#[Delete]`), Express-style + controller middleware pipelines, and `ReflectionClass` auto-wiring.
- **Database, Schema & ORM:** Isolated `QueryBuilder`, cross-DB `Schema` Builder (SQLite, MySQL, PostgreSQL), `DbModel` Active Record (`hasOne`, `hasMany`, `belongsTo`, `with()`), `SoftDeletes`, transactions, and query profiler.
- **Unified Auth & Security:** Session auth + Sanctum-style SHA-256 Bearer tokens (`Auth::createToken()`), 2FA `Totp` (RFC 6238), `Gate` RBAC + `RoleMiddleware`, 10-layer security headers, CSRF, rate limiting, `IdempotencyMiddleware`, `SignedUrl`, and AES-256-GCM encryption.
- **Modern Backend Batteries:** `Event` bus (sync & queued), `Queue` background jobs, `Scheduler` cron engine, `Cache`, `Storage`, `Http` resilient client, `Lock`, `Audit`, `Feature` flags, `Lang` (`__()`), `Dto`, `Resource`, and `Sse` real-time streaming.
- **Developer Experience:** Interactive `Debugger` (code frames + stack trace + `dd()`/`dump()`), `TestCase` & `HttpTestCase` runner, `tinker` REPL, and FrankenPHP `deploy:init`.

## Project Structure

```text
app/
  controllers/       Application controllers
  middlewares/       Application middleware aliases
  models/            User, EmailLog, SystemSetting
core/                Framework kernel and services
core/middlewares/    Auth, CORS, CSRF, idempotency, rate-limit, role
migrations/          Versioned database migrations
routes/              HTTP routes
resources/views/     Server-rendered views
tests/               Framework and parity tests
```

---

## CLI Reference (`php avnora`)

| Category | Commands |
|---|---|
| **Database** | `migrate`, `migrate:rollback [N]`, `migrate:fresh`, `migrate:status`, `seed [NAME]` |
| **Generators** | `make:controller`, `make:model`, `make:middleware`, `make:migration`, `make:seeder`, `make:view`, `make:job`, `make:dto`, `make:resource`, `make:event` |
| **Queue & Cache** | `queue:work [--once]`, `cache:clear`, `schedule:run` |
| **Diagnostics & Ops** | `serve [PORT]`, `test`, `tinker`, `route:list`, `health`, `docs:generate`, `security:audit`, `about`, `optimize`, `optimize:clear`, `deploy:init`, `key:generate`, `down` / `up` |

---

## License

MIT — see [LICENSE](LICENSE).
