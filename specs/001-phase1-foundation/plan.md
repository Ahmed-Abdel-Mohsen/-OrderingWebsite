# Implementation Plan: Phase 1 — Foundation (Authentication, Roles & Layouts)

**Branch**: `001-phase1-foundation` | **Date**: 2026-05-25 | **Spec**: [spec.md](./spec.md)

**Input**: Feature specification from `/specs/001-phase1-foundation/spec.md`

## Summary

Phase 1 establishes the Laravel 12 foundation for the restaurant ordering system. It installs and scaffolds authentication via Laravel Breeze (register, login, email verification, password reset), integrates Spatie Laravel Permission for four roles (customer, admin, kitchen, delivery), enforces rate-limited login with "Remember Me" persistence, and delivers role-aware shared Blade layouts that all subsequent phases will inherit.

## Technical Context

**Language/Version**: PHP 8.3+, Laravel 12

**Primary Dependencies**:
- `laravel/breeze` — authentication scaffolding (Blade stack)
- `spatie/laravel-permission` ^6.x — role & permission management
- `laravel/sanctum` — API token auth (bundled with Breeze; activated for Phase 6)
- Tailwind CSS 3.x + Alpine.js 3.x — frontend stack

**Storage**: MySQL 8.x via Eloquent ORM exclusively

**Target Platform**: XAMPP + Apache (development), Nginx + PHP-FPM (production)

**Project Type**: Multi-role web application (single domain, Blade-rendered)

**Performance Goals**:
- Registration-to-verified-login flow: < 3 minutes (first attempt)
- Login to role-appropriate dashboard: < 30 seconds

**Constraints**:
- Rate-limit login endpoint: 5 consecutive failures per IP/email → 60-second cooldown
- CSRF protection active on all web routes (default Laravel behaviour)
- "Remember Me": 30-day cookie via `remember_token`; standard browser-close expiry otherwise
- Verification and password-reset emails dispatched via queued jobs (not synchronously)

**Scale/Scope**: Phase 1 only — ~4 roles, ~20 routes, ~6 DB entities (users, roles, permissions, pivot tables, password_reset_tokens)

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| # | Principle | Status | Notes |
|---|-----------|--------|-------|
| I | **Laravel Conventions First** | ✅ PASS | All model/migration/controller/request/notification/policy files generated via `artisan make:*`. Routes in `routes/web.php` + Breeze-generated `routes/auth.php`. Blade components in `resources/views/components/`. |
| II | **Service Layer Architecture** | ✅ PASS | All auth business logic (register, login, verify, reset) encapsulated in `app/Services/AuthService.php`. Breeze-generated controllers are thinned to delegate to service. Models contain only relationships/scopes/casts. |
| III | **Role-Based Authorization Everywhere** | ✅ PASS | Spatie `role:` middleware applied to all role-specific route groups. `UserPolicy` guards profile/account mutations. Blade `@role`/`@can` directives used exclusively in views (no bare PHP `if` blocks for auth). |
| IV | **Security & Validation First** | ✅ PASS | `StoreRegisterRequest`, `LoginRequest` (Breeze-extended), `StorePasswordResetLinkRequest`, `ResetPasswordRequest` Form Requests. Rate limiting via `RateLimiter` in `AppServiceProvider`. XSS: all Blade output uses `{{ }}`. CSRF middleware active. |
| V | **Performance by Default** | ✅ PASS | `email` column indexed (Breeze default). Email verification & password-reset notifications dispatched via queued jobs (`implements ShouldQueue`). No N+1 queries in auth flow (User loaded once per request). |
| VI | **Phased Implementation Discipline** | ✅ PASS | This IS Phase 1. No Phase 2–12 code will be introduced here. |

**Gate Result**: ALL PASS — proceed to Phase 0 research.

## Project Structure

### Documentation (this feature)

```text
specs/001-phase1-foundation/
├── plan.md              # This file (/speckit-plan command output)
├── research.md          # Phase 0 output (/speckit-plan command)
├── data-model.md        # Phase 1 output (/speckit-plan command)
├── quickstart.md        # Phase 1 output (/speckit-plan command)
├── contracts/           # Phase 1 output (/speckit-plan command)
│   └── web-routes.md
└── tasks.md             # Phase 2 output (/speckit-tasks command — NOT created by /speckit-plan)
```

### Source Code (repository root)

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── Auth/                          # Breeze-generated; thinned to delegate to AuthService
│   │   │   ├── AuthenticatedSessionController.php
│   │   │   ├── RegisteredUserController.php
│   │   │   ├── EmailVerificationController.php
│   │   │   ├── PasswordResetLinkController.php
│   │   │   └── NewPasswordController.php
│   │   ├── Admin/
│   │   │   └── DashboardController.php
│   │   ├── Customer/
│   │   │   └── DashboardController.php
│   │   ├── Kitchen/
│   │   │   └── DashboardController.php
│   │   └── Delivery/
│   │       └── DashboardController.php
│   └── Requests/
│       └── Auth/
│           ├── LoginRequest.php           # Extended from Breeze to add rate limiting
│           ├── StoreRegisterRequest.php
│           ├── StorePasswordResetLinkRequest.php
│           └── ResetPasswordRequest.php
├── Models/
│   └── User.php                           # Implements MustVerifyEmail + HasRoles
├── Services/
│   └── AuthService.php                    # register(), login(), sendVerification(), resetPassword()
├── Policies/
│   └── UserPolicy.php
└── Notifications/
    ├── VerifyEmailNotification.php        # Implements ShouldQueue
    └── ResetPasswordNotification.php     # Implements ShouldQueue

resources/views/
├── components/
│   └── nav-link.blade.php
├── layouts/
│   ├── app.blade.php                      # Authenticated layout (role-aware nav)
│   └── guest.blade.php                    # Public layout (login/register pages)
├── customer/
│   └── dashboard.blade.php
├── admin/
│   └── dashboard.blade.php
├── kitchen/
│   └── dashboard.blade.php
└── delivery/
    └── dashboard.blade.php

routes/
├── web.php                                # Role-gated dashboard routes
└── auth.php                               # Breeze-generated auth routes

database/
├── migrations/
│   └── [timestamps]_create_users_table.php  (Breeze + Spatie tables)
└── seeders/
    ├── DatabaseSeeder.php
    ├── RolePermissionSeeder.php           # Creates 4 roles + permissions
    └── DemoUserSeeder.php                 # Creates 4 demo accounts (one per role)
```

**Structure Decision**: Single Laravel application. No separate frontend/backend split. Blade views server-rendered. All auth, role, and layout files live under the standard Laravel app/ and resources/ directories as defined in the constitution.

## Complexity Tracking

> No Constitution Check violations — this section is not applicable for Phase 1.
