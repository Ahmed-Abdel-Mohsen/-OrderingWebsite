<!--
SYNC IMPACT REPORT
==================
Version change: 1.0.0 → 1.1.0
Bump type: MINOR — removal of a mandatory workflow constraint (testing mandate) from
  Development Workflow & Quality Gates section.

Modified sections:
  - Development Workflow & Quality Gates: removed mandatory PHPUnit/unit-test requirement.
  - Core Principle II rationale: removed "testable in isolation" phrasing to reflect
    that testing is no longer a project requirement.

Added sections: none
Removed sections: none (Testing paragraph removed from Development Workflow)

Templates reviewed and aligned:
  - .specify/templates/plan-template.md ✅ (Testing field is informational placeholder; no mandate)
  - .specify/templates/spec-template.md ✅ (User Scenarios section is about acceptance scenarios, not unit tests)
  - .specify/templates/tasks-template.md ✅ (already states "Tests are OPTIONAL"; no change required)

Follow-up TODOs:
  - TODO(RATIFICATION_DATE): Confirm with project owner if a prior informal start date exists.
    Defaulting to 2026-05-25 (first formal constitution creation).
-->

# Restaurant Ordering & Admin System Constitution

## Core Principles

### I. Laravel Conventions First

All code MUST follow official Laravel conventions without exception:
- Use Artisan commands to generate files (`make:model`, `make:controller -r`, `make:migration`).
- Model names are singular PascalCase; table names are plural snake_case.
- Controllers MUST be resourceful by default; single-action controllers allowed only for
  non-CRUD actions.
- Routes MUST be defined in `routes/web.php` (Blade) and `routes/api.php` (API); no inline
  route closures in production code.
- Blade components MUST reside in `resources/views/components/`; reuse over duplication.
- Configuration values MUST be accessed via `config()` helper, never via `env()` outside of
  config files.

**Rationale**: Consistency with the framework reduces onboarding friction and ensures
compatibility with the broader Laravel ecosystem and future upgrades.

### II. Service Layer Architecture (NON-NEGOTIABLE)

Business logic MUST live exclusively in Service classes under `app/Services/`. Controllers
MUST NOT contain business logic — they are responsible only for receiving requests, delegating
to services, and returning responses.

- Each domain area has a dedicated service: `CartService`, `OrderService`, `CouponService`,
  `PaymentService`.
- Services MUST be injected via constructor dependency injection, not instantiated with `new`.
- Models MUST contain only relationships, scopes, casts, and accessors/mutators — no business
  logic.
- Repositories (`app/Repositories/`) are OPTIONAL but MUST be used consistently if adopted;
  mixing direct Eloquent calls with repository calls in the same domain is forbidden.

**Rationale**: Separating concerns prevents fat controllers, enforces a single canonical
location for business logic, and makes each domain independently maintainable and
comprehensible across 12 modules.

### III. Role-Based Authorization Everywhere

All routes and actions MUST be protected by Spatie Permission middleware and Laravel Policies.
No endpoint may be reachable by an unauthorized role.

- Roles: `customer`, `admin`, `kitchen`, `delivery`.
- Route groups MUST use `role:` or `permission:` middleware from Spatie.
- Complex authorization logic MUST be in a Policy class, not inline in controllers or views.
- Gate checks (`$this->authorize()` or `Gate::allows()`) MUST be the final guard before
  destructive operations (update, delete).
- Blade directives `@role`, `@can` MUST be used in views to conditionally render UI; no PHP
  `if` blocks for authorization in templates.

**Rationale**: A multi-role system (customer/admin/kitchen/delivery) has surfaces for
privilege escalation; explicit, layered authorization is non-negotiable.

### IV. Security & Validation First

Every user-facing input MUST be validated via a Form Request class before reaching a service
or model. Security controls are non-optional.

- Form Requests (`app/Http/Requests/`) MUST be used for all create/update operations.
- All file uploads MUST be validated for MIME type, size, and stored outside the web root via
  Laravel's Storage facade (not `public_path()` directly).
- CSRF protection MUST be active on all state-changing web routes.
- Rate limiting MUST be applied to authentication endpoints and order placement.
- XSS prevention: output in Blade MUST use `{{ }}` (escaped); raw output `{!! !!}` is
  forbidden unless the content is system-generated and provably safe.
- SQL injection: raw queries are forbidden; use Eloquent or parameterized `DB::select()`.
- Authorization policies MUST be registered and checked; never trust user-supplied IDs without
  ownership verification.

**Rationale**: The system handles payments, personal addresses, and order data. A single
unvalidated input can compromise all user data.

### V. Performance by Default

Performance patterns MUST be applied as a first-class concern, not retrofitted.

- Eager loading MUST be used whenever a relationship is accessed inside a loop
  (`with()`, `load()`). N+1 queries are a defect.
- Pagination MUST be used for all list endpoints (no unbounded `->get()` on large tables).
- Database indexes MUST be defined in migrations for all foreign keys and frequently-queried
  columns (`status`, `created_at`, `slug`).
- Queued jobs MUST be used for notifications, email dispatch, and any operation that does not
  need to block the HTTP response.
- Caching (`Cache::remember()`) MUST be applied to expensive aggregations (analytics,
  top-products queries) with appropriate TTLs.
- Laravel Debugbar MUST be enabled in local/staging environments to catch query and performance
  regressions during development.

**Rationale**: A restaurant ordering system has burst-traffic characteristics (lunch/dinner
peaks). Performance issues at the data layer are exponentially harder to fix after launch.

### VI. Phased Implementation Discipline

Features MUST be built in the dependency order defined in PLAN.md. No phase may begin until
the prior phase is verified working end-to-end.

- Phase 1 (Foundation) completes before any module work begins.
- Each module MUST be independently demonstrable before the next begins.
- Real-time features (Laravel Echo, Pusher) and payment integrations belong to Phase 6; they
  MUST NOT be coupled into Phase 1–5 code in a way that blocks earlier delivery.
- Database migrations MUST be additive (never destructive) after Phase 1 unless explicitly
  versioned with a rollback migration.
- Feature flags or conditional code MUST be used to gate Phase 6 features in shared
  environments.

**Rationale**: A 12-module system built without phased discipline becomes a big-bang delivery
where nothing works until everything works.

## Technology Stack & Constraints

**Backend**: Laravel 12+, PHP 8.3+

**Database**: MySQL — Eloquent ORM exclusively for application queries; raw SQL only for
reporting/analytics aggregations via `DB::select()` with bound parameters.

**Frontend**: Blade + Tailwind CSS + Alpine.js (Phase 1–5); React/Vue + Inertia is an optional
Phase 6 upgrade and MUST NOT be required by any Phase 1–5 feature.

**Authentication**: Laravel Breeze + Laravel Sanctum for API token auth.

**Roles & Permissions**: Spatie Laravel Permission — no custom role/permission tables.

**Media**: Spatie Media Library (optional) or Laravel Storage + symbolic links for public assets.

**Queue Driver**: Database queue driver for development; Redis in production. Queue workers
MUST be supervised (Supervisor or Laravel Horizon).

**Real-Time**: Laravel Echo + Pusher (Phase 6 only).

**Payments**: Cash on delivery (Phase 1), Stripe/Paymob/Moyasar abstracted behind a
`PaymentService` interface (Phase 6).

**Infrastructure**: XAMPP (development), production deployment MUST use a proper web server
(Nginx/Apache) with `php artisan optimize` and OPcache enabled.

**Folder Architecture**:
```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Admin/
│   │   ├── Customer/
│   │   ├── Kitchen/
│   │   ├── Delivery/
│   │   └── API/
│   └── Requests/
├── Models/
├── Services/
├── Repositories/   (optional, consistent if used)
├── Policies/
└── Notifications/
resources/views/
├── components/
├── layouts/
├── customer/
├── admin/
├── kitchen/
└── delivery/
```

## Development Workflow & Quality Gates

**Artisan-First**: All model/migration/controller/request/policy/notification files MUST be
generated with `php artisan make:*` commands. Manually created files are permitted only for
files with no Artisan generator (e.g., service classes, repositories).

**Migration Discipline**: Migrations MUST include `down()` methods. Column names and types
MUST match the schema defined in PLAN.md. Migrations are never edited after being run in
shared environments; a new migration must be added instead.

**Seeding**: A `DatabaseSeeder` MUST seed roles, admin user, categories, demo products, and
demo customers so the application is immediately demonstrable after `php artisan migrate --seed`.

**Code Review Gates** (all MUST pass before merging a feature branch):
1. No N+1 queries detected via Debugbar.
2. All routes protected by appropriate middleware.
3. All inputs validated via Form Requests.
4. Business logic in Service classes, not controllers.
5. No `env()` calls outside config files.
6. No raw file paths (use `Storage::` or `asset()`).

**Naming Conventions**:
- Service classes: `{Domain}Service.php` (e.g., `OrderService.php`)
- Form Requests: `{Action}{Model}Request.php` (e.g., `StoreOrderRequest.php`)
- Policies: `{Model}Policy.php` (e.g., `OrderPolicy.php`)
- Events: `{PastTense}{Entity}.php` (e.g., `OrderPlaced.php`)
- Notifications: `{Action}{Entity}Notification.php` (e.g., `OrderConfirmedNotification.php`)

**Testing**: No automated tests are required for this project. Manual verification via
browser/Postman and the quickstart.md walkthrough is the accepted quality gate.

## Governance

This constitution supersedes all other development conventions for this project. Any practice
that conflicts with a principle defined here MUST yield to the constitution.

**Amendments**: Amendments require:
1. A written rationale explaining why the principle is no longer appropriate.
2. A migration plan for existing code that relied on the old principle.
3. An update to this file with a version bump following semantic versioning.
4. A corresponding update to any affected templates under `.specify/templates/`.

**Versioning Policy**:
- MAJOR: Removal of a principle or redefinition that breaks backward compatibility with
  existing implementation conventions.
- MINOR: Addition of a new principle, constraint, or mandatory technology.
- PATCH: Clarifications, wording improvements, or non-semantic refinements.

**Compliance Review**: Every feature branch MUST include a self-review of the Constitution
Check section in `plan.md` before the branch is considered ready for merge.

**Version**: 1.1.0 | **Ratified**: 2026-05-25 | **Last Amended**: 2026-05-25
