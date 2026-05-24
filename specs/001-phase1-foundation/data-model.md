# Data Model: Phase 1 — Foundation

**Date**: 2026-05-25 | **Plan**: [plan.md](./plan.md) | **Research**: [research.md](./research.md)

---

## Overview

Phase 1 introduces six entities. Three are owned by the application (`users`, `password_reset_tokens`, `sessions`); three are owned and managed by Spatie Laravel Permission (`roles`, `permissions`, and their pivot tables).

All tables use MySQL InnoDB, UTF-8mb4 charset.

---

## Entity 1: `users`

**Laravel Model**: `App\Models\User`
**Traits**: `HasFactory`, `Notifiable`, `HasRoles` (Spatie), implements `MustVerifyEmail`

### Schema

| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| `id` | `bigint unsigned` | PK, auto-increment | |
| `name` | `varchar(255)` | NOT NULL | Full display name |
| `email` | `varchar(255)` | NOT NULL, UNIQUE, INDEX | Login identifier |
| `email_verified_at` | `timestamp` | NULLABLE | NULL = unverified |
| `password` | `varchar(255)` | NOT NULL | Bcrypt hash |
| `remember_token` | `varchar(100)` | NULLABLE | "Remember Me" cookie token |
| `created_at` | `timestamp` | NULLABLE | Laravel auto-managed |
| `updated_at` | `timestamp` | NULLABLE | Laravel auto-managed |

### Indexes
- `users_email_unique` — unique index on `email` (Breeze default)

### Validation Rules (Form Request)

| Field | Rules |
|-------|-------|
| `name` | `required`, `string`, `max:255` |
| `email` | `required`, `string`, `lowercase`, `email`, `max:255`, `unique:users` |
| `password` | `required`, `string`, `min:8`, `confirmed` |

### Relationships
- `hasMany` → model_has_roles (via Spatie `HasRoles` trait)

### State Transitions

```
[Unverified]  ──email link clicked──►  [Verified]
[Active]      ──logout──►              [Guest]
[Active]      ──reset token used──►    [Active, new password]
```

### Business Rules
- Self-registered users receive the `customer` role automatically on creation.
- `email_verified_at` is NULL until the user clicks the verification link.
- Unverified users MUST NOT access any authenticated route beyond public pages (enforced by `verified` middleware).
- A user may hold multiple roles (e.g., admin + kitchen), granting the union of all permissions.

---

## Entity 2: `password_reset_tokens`

**Managed by**: Laravel's built-in password broker (no Eloquent model required)

### Schema

| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| `email` | `varchar(255)` | PK | Identifies the account |
| `token` | `varchar(255)` | NOT NULL | Hashed via `Hash::make()` |
| `created_at` | `timestamp` | NULLABLE | Used to check expiry |

### Business Rules
- Token is valid for **60 minutes** (default; configurable via `config/auth.php` `passwords.users.expire`).
- Expired or invalid tokens result in an informative error; users are prompted to request a new link.
- Token is deleted from the table immediately after a successful password reset.

---

## Entity 3: `sessions`

**Managed by**: Laravel session driver (`database`)

### Schema

| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| `id` | `varchar(255)` | PK | Session identifier |
| `user_id` | `bigint unsigned` | NULLABLE, INDEX | FK to `users.id` |
| `ip_address` | `varchar(45)` | NULLABLE | For audit |
| `user_agent` | `text` | NULLABLE | |
| `payload` | `longtext` | NOT NULL | Encrypted session data |
| `last_activity` | `int` | NOT NULL, INDEX | Unix timestamp |

### Business Rules
- Session lifetime: `config/session.php` → `lifetime = 43200` (30 days in minutes).
- `expire_on_close = false` to support "Remember Me".
- When "Remember Me" is NOT checked, session is invalidated on logout; browser close clears the session cookie (standard browser behaviour — no server-side change needed).

---

## Entity 4: `roles` (Spatie)

**Managed by**: `spatie/laravel-permission` — no custom Eloquent model needed

### Schema

| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| `id` | `bigint unsigned` | PK, auto-increment | |
| `name` | `varchar(255)` | NOT NULL | e.g., `customer`, `admin` |
| `guard_name` | `varchar(255)` | NOT NULL | Always `web` in Phase 1 |
| `created_at` | `timestamp` | NULLABLE | |
| `updated_at` | `timestamp` | NULLABLE | |

### Seed Data (Phase 1 roles)

| Role Name | Assigned To |
|-----------|-------------|
| `customer` | All self-registered users |
| `admin` | Seeded demo admin only |
| `kitchen` | Seeded demo kitchen staff only |
| `delivery` | Seeded demo delivery staff only |

---

## Entity 5: `permissions` (Spatie)

**Managed by**: `spatie/laravel-permission`

### Schema

| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| `id` | `bigint unsigned` | PK, auto-increment | |
| `name` | `varchar(255)` | NOT NULL | e.g., `view admin dashboard` |
| `guard_name` | `varchar(255)` | NOT NULL | Always `web` |
| `created_at` | `timestamp` | NULLABLE | |
| `updated_at` | `timestamp` | NULLABLE | |

### Phase 1 Permissions

| Permission | Assigned Role(s) |
|------------|-----------------|
| `view customer dashboard` | customer |
| `view admin dashboard` | admin |
| `view kitchen dashboard` | kitchen |
| `view delivery dashboard` | delivery |

> Additional permissions (manage products, view orders, etc.) are seeded in their respective phase feature plans.

---

## Entity 6: Spatie Pivot Tables

### `model_has_roles`

| Column | Type | Notes |
|--------|------|-------|
| `role_id` | `bigint unsigned` | FK → roles.id |
| `model_type` | `varchar(255)` | Typically `App\Models\User` |
| `model_id` | `bigint unsigned` | FK → users.id |

**PK**: composite (`role_id`, `model_id`, `model_type`)

### `model_has_permissions`

| Column | Type | Notes |
|--------|------|-------|
| `permission_id` | `bigint unsigned` | FK → permissions.id |
| `model_type` | `varchar(255)` | |
| `model_id` | `bigint unsigned` | |

### `role_has_permissions`

| Column | Type | Notes |
|--------|------|-------|
| `permission_id` | `bigint unsigned` | FK → permissions.id |
| `role_id` | `bigint unsigned` | FK → roles.id |

---

## Entity Relationship Diagram (text)

```
users (1) ─────────────────────── (M) model_has_roles
                                            │
                                            ▼
                                   roles (1) ── (M) role_has_permissions ── (M) permissions
                                            │
users (1) ──────────────── (M) model_has_permissions ── (M) permissions

users (1) ─── (0..1) password_reset_tokens  [via email FK]
users (1) ─── (M) sessions                 [via user_id]
```

---

## Migration Order

1. `create_users_table` (Breeze default)
2. `create_password_reset_tokens_table` (Breeze default)
3. `create_sessions_table` (`php artisan session:table`)
4. `create_permission_tables` (Spatie vendor:publish)

> All migrations must be run together: `php artisan migrate --seed`

---

## Post-Design Constitution Re-Check

| Principle | Check |
|-----------|-------|
| I. Laravel Conventions | ✅ All migrations via `artisan make:migration`; model singular PascalCase |
| II. Service Layer | ✅ No business logic on `User` model; AuthService owns all auth operations |
| III. RBAC | ✅ Spatie roles/permissions seeded; no custom role tables |
| IV. Security | ✅ Password hashed (Bcrypt); reset tokens hashed; email uniqueness enforced at DB level |
| V. Performance | ✅ Indexes on `email` (unique), `sessions.user_id`, `sessions.last_activity` |
| VI. Phased Discipline | ✅ No columns added for future phases |

All gates pass after Phase 1 design.
