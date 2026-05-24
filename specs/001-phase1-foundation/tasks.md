---

description: "Task list for Phase 1 — Foundation (Authentication, Roles & Layouts)"
---

# Tasks: Phase 1 — Foundation (Authentication, Roles & Layouts)

**Input**: Design documents from `/specs/001-phase1-foundation/`

**Prerequisites**: plan.md ✅ | spec.md ✅ | research.md ✅ | data-model.md ✅ | contracts/web-routes.md ✅ | quickstart.md ✅

**Organization**: Tasks are grouped by user story to enable independent implementation of each story.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Can run in parallel (different files, no dependencies on incomplete tasks in the same phase)
- **[Story]**: Which user story this task belongs to (US1–US4)
- Exact file paths are included in all descriptions

## Path Conventions (Laravel 12)

- Controllers: `app/Http/Controllers/{Admin|Customer|Kitchen|Delivery|Auth}/`
- Services: `app/Services/`
- Models: `app/Models/`
- Policies: `app/Policies/`
- Form Requests: `app/Http/Requests/Auth/`
- Notifications: `app/Notifications/`
- Views: `resources/views/{auth|admin|customer|kitchen|delivery|layouts|components|errors}/`
- Seeders: `database/seeders/`
- Config: `config/`
- Routes: `routes/`

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Install and scaffold the Laravel 12 foundation — packages, environment, and frontend assets.

- [X] T001 Create a fresh Laravel 12 project at the repository root (or verify clean install): `composer create-project laravel/laravel . "^12.0"` then `php artisan key:generate`
- [X] T002 [P] Configure `.env` for MySQL 8.x (`DB_CONNECTION=mysql`, `DB_DATABASE=restaurant_db`), database queue driver (`QUEUE_CONNECTION=database`), Mailtrap SMTP, `SESSION_DRIVER=database`, and `SESSION_LIFETIME=43200` in `.env`
- [X] T003 [P] Create MySQL database: `CREATE DATABASE restaurant_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;` (XAMPP MySQL CLI or phpMyAdmin)
- [X] T004 Install and scaffold Laravel Breeze (blade stack): `composer require laravel/breeze --dev` → `php artisan breeze:install blade` → `npm install && npm run build`
- [X] T005 Install Spatie Laravel Permission and publish config + migrations: `composer require spatie/laravel-permission` → `php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"`
- [X] T006 Generate sessions and jobs queue migration files: `php artisan session:table` → `php artisan queue:table`

**Checkpoint**: All packages installed, `.env` configured, and migration stubs ready — proceed to Foundational phase.

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Database schema, User model wiring, seeders, session/rate-limit config — everything that ALL user stories depend on.

**⚠️ CRITICAL**: No user story work can begin until this phase is complete.

- [X] T007 Run all pending migrations to create `users`, `password_reset_tokens`, `sessions`, `jobs`, and Spatie permission tables: `php artisan migrate`
- [X] T008 [P] Create `VerifyEmailNotification` (extends `VerifyEmail`, implements `ShouldQueue`, `$queue = 'notifications'`) in `app/Notifications/VerifyEmailNotification.php`
- [X] T009 [P] Create `ResetPasswordNotification` (extends `ResetPassword`, implements `ShouldQueue`, `$queue = 'notifications'`) in `app/Notifications/ResetPasswordNotification.php`
- [X] T010 Update `User` model: add `HasRoles` (Spatie) trait, implement `MustVerifyEmail`, override `sendEmailVerificationNotification()` to dispatch `VerifyEmailNotification` and `sendPasswordResetNotification()` to dispatch `ResetPasswordNotification` in `app/Models/User.php`
- [X] T011 Configure session: set `'lifetime' => 43200` (30 days) and `'expire_on_close' => false` in `config/session.php`
- [X] T012 Register named `'login'` `RateLimiter` (5 attempts per 60 s, keyed on `Str::lower(email).'|'.ip()`) inside `AppServiceProvider::boot()` in `app/Providers/AppServiceProvider.php`
- [X] T013 Create `RolePermissionSeeder`: create four roles (`customer`, `admin`, `kitchen`, `delivery`) and four permissions (`view customer dashboard`, `view admin dashboard`, `view kitchen dashboard`, `view delivery dashboard`), then assign each permission to its matching role in `database/seeders/RolePermissionSeeder.php`
- [X] T014 [P] Create `DemoUserSeeder`: create four demo accounts (`customer@demo.com`, `admin@demo.com`, `kitchen@demo.com`, `delivery@demo.com` — all password `password`), assigning the corresponding role to each in `database/seeders/DemoUserSeeder.php`
- [X] T015 Register `RolePermissionSeeder` then `DemoUserSeeder` (in that order) inside `DatabaseSeeder::run()` in `database/seeders/DatabaseSeeder.php`

**Checkpoint**: Run `php artisan db:seed` — all four demo accounts exist with correct roles and permissions. Foundation ready for all user stories.

---

## Phase 3: User Story 1 — Customer Registration & Login (Priority: P1) 🎯 MVP

**Goal**: A new visitor can register, verify their email, and log in to reach the customer dashboard. Rate limiting and Remember Me are enforced.

### Implementation for User Story 1

- [X] T016 [US1] Create `StoreRegisterRequest` with `authorize(): true` and validation rules (`name`: required/string/max:255; `email`: required/string/lowercase/email/max:255/unique:users; `password`: required/string/min:8/confirmed) in `app/Http/Requests/Auth/StoreRegisterRequest.php`
- [X] T017 [US1] Create `AuthService` with `register(StoreRegisterRequest $request): User` (hash password, create user, assign `customer` role, fire `Registered` event) and `login(LoginRequest $request): void` (call `$request->authenticate()`) and `logout(Request $request): void` (invalidate session, regenerate token) methods in `app/Services/AuthService.php`
- [X] T018 [US1] Thin `RegisteredUserController@store` to delegate to `AuthService::register()`, then redirect to `route('verification.notice')` in `app/Http/Controllers/Auth/RegisteredUserController.php`
- [X] T019 [US1] Extend Breeze's generated `LoginRequest`: align `throttleKey()` with the `'login'` named limiter key (`Str::lower(email).'|'.ip()`) and ensure `authenticate()` passes the `remember` boolean to `Auth::attempt()` in `app/Http/Requests/Auth/LoginRequest.php`
- [X] T020 [US1] Thin `AuthenticatedSessionController@store` to call `AuthService::login()` then redirect to `AuthService::redirectAfterLogin()`, and `@destroy` to call `AuthService::logout()` then redirect to `route('login')` in `app/Http/Controllers/Auth/AuthenticatedSessionController.php`
- [X] T021 [US1] Attach `throttle:login` middleware to the `Route::post('/login', ...)` route in `routes/auth.php`
- [X] T022 [P] [US1] Update `auth/register.blade.php`: Tailwind-styled form with name, email, password, and password_confirmation fields; display `$errors` below each field in `resources/views/auth/register.blade.php`
- [X] T023 [P] [US1] Update `auth/login.blade.php`: add "Remember Me" checkbox (`name="remember"`), display `$errors->get('email')` for both wrong credentials and rate-limit lockout messages in `resources/views/auth/login.blade.php`
- [X] T024 [P] [US1] Update `auth/verify-email.blade.php`: show notice text, "Resend Verification Email" form (`POST /email/verification-notification`), and `status = 'verification-link-sent'` flash message in `resources/views/auth/verify-email.blade.php`

**Checkpoint**: Register a new account, verify email, log in — redirected to `/dashboard`. Logout works. Entering wrong credentials 5+ times shows lockout message.

---

## Phase 4: User Story 2 — Password Reset Flow (Priority: P2)

**Goal**: A registered user who forgot their password can request a reset link by email and set a new password via the link.

### Implementation for User Story 2

- [X] T025 [US2] Create `StorePasswordResetLinkRequest` (validate `email`: required/string/email) in `app/Http/Requests/Auth/StorePasswordResetLinkRequest.php`
- [X] T026 [US2] Create `ResetPasswordRequest` (validate `token`: required; `email`: required/string/email; `password`: required/string/min:8/confirmed) in `app/Http/Requests/Auth/ResetPasswordRequest.php`
- [X] T027 [US2] Add `sendPasswordResetLink(StorePasswordResetLinkRequest $request): RedirectResponse` (calls `Password::sendResetLink()`, returns `back()->with('status', ...)` — always responds the same regardless of whether email exists, to prevent enumeration) and `resetPassword(ResetPasswordRequest $request): RedirectResponse` (calls `Password::reset()`, logs user in, returns redirect to `route('login')`) to `AuthService` in `app/Services/AuthService.php`
- [X] T028 [US2] Thin `PasswordResetLinkController@store` to delegate to `AuthService::sendPasswordResetLink()` in `app/Http/Controllers/Auth/PasswordResetLinkController.php`
- [X] T029 [US2] Thin `NewPasswordController@store` to delegate to `AuthService::resetPassword()` in `app/Http/Controllers/Auth/NewPasswordController.php`
- [X] T030 [P] [US2] Update `auth/forgot-password.blade.php`: email field, submit button, display `status` flash message ("If an account exists, a reset email has been sent") in `resources/views/auth/forgot-password.blade.php`
- [X] T031 [P] [US2] Update `auth/reset-password.blade.php`: hidden `token` and `email` fields, password and password_confirmation fields, display `$errors->get('email')` for expired/invalid token in `resources/views/auth/reset-password.blade.php`

**Checkpoint**: Trigger password reset end-to-end. Expired/invalid reset links display a clear error. Duplicate reset request always returns the same neutral status message.

---

## Phase 5: User Story 3 — Role-Based Dashboard Routing (Priority: P2)

**Goal**: After login, each of the four roles is routed to their own dashboard. Cross-role access is blocked with a 403.

### Implementation for User Story 3

- [X] T032 [US3] Add `redirectAfterLogin(User $user): string` to `AuthService` (match: `admin` → `route('admin.dashboard')`, `kitchen` → `route('kitchen.dashboard')`, `delivery` → `route('delivery.dashboard')`, default → `route('customer.dashboard')`) in `app/Services/AuthService.php`
- [X] T033 [US3] Update `AuthenticatedSessionController@store` to redirect to `AuthService::redirectAfterLogin(Auth::user())` after successful login in `app/Http/Controllers/Auth/AuthenticatedSessionController.php`
- [X] T034 [US3] Create `UserPolicy` (generated via `php artisan make:policy UserPolicy --model=User`) with `view`, `update`, and `delete` guards (owner or admin only) in `app/Policies/UserPolicy.php`
- [X] T035 [US3] Create `Admin\DashboardController@index` (returns `view('admin.dashboard')`) in `app/Http/Controllers/Admin/DashboardController.php`
- [X] T036 [P] [US3] Create `Customer\DashboardController@index` (returns `view('customer.dashboard')`) in `app/Http/Controllers/Customer/DashboardController.php`
- [X] T037 [P] [US3] Create `Kitchen\DashboardController@index` (returns `view('kitchen.dashboard')`) in `app/Http/Controllers/Kitchen/DashboardController.php`
- [X] T038 [P] [US3] Create `Delivery\DashboardController@index` (returns `view('delivery.dashboard')`) in `app/Http/Controllers/Delivery/DashboardController.php`
- [X] T039 [US3] Define four role-gated route groups in `routes/web.php`: `['auth','verified','role:customer']` → `GET /dashboard` (customer.dashboard), `['auth','verified','role:admin']` → `GET /admin` (admin.dashboard), `['auth','verified','role:kitchen']` → `GET /kitchen` (kitchen.dashboard), `['auth','verified','role:delivery']` → `GET /delivery` (delivery.dashboard)
- [X] T040 [P] [US3] Create `admin/dashboard.blade.php` (extends `layouts.app`, placeholder admin panel content) in `resources/views/admin/dashboard.blade.php`
- [X] T041 [P] [US3] Create `customer/dashboard.blade.php` (extends `layouts.app`, placeholder customer home content) in `resources/views/customer/dashboard.blade.php`
- [X] T042 [P] [US3] Create `kitchen/dashboard.blade.php` (extends `layouts.app`, placeholder kitchen queue content) in `resources/views/kitchen/dashboard.blade.php`
- [X] T043 [P] [US3] Create `delivery/dashboard.blade.php` (extends `layouts.app`, placeholder delivery panel content) in `resources/views/delivery/dashboard.blade.php`
- [X] T044 [US3] Create `403.blade.php` error page (extends `layouts.guest`, "Access Denied" message, link back to own dashboard using `Auth::user()->getRoleNames()->first()`) in `resources/views/errors/403.blade.php`

**Checkpoint**: Run `php artisan route:list` and confirm 4 dashboard routes each carry `auth`, `verified`, and the correct `role:X` middleware. All 4 demo logins land on the correct dashboard.

---

## Phase 6: User Story 4 — Shared Layout & Navigation (Priority: P3)

**Goal**: All authenticated pages share a single `app.blade.php` layout with role-aware navigation using Spatie `@role` directives and a responsive Alpine.js hamburger menu.

### Implementation for User Story 4

- [X] T045 [US4] Create `nav-link.blade.php` Blade component (accepts `href` attribute; renders an `<a>` tag with active-state Tailwind classes via `request()->is(...)`) in `resources/views/components/nav-link.blade.php`
- [X] T046 [US4] Build the authenticated `app.blade.php` layout: Tailwind responsive shell, `@role`-filtered navigation links for all four roles (customer: Menu/Cart/Orders/Profile; admin: Dashboard/Products/Orders/Users/Settings; kitchen: Kitchen Queue; delivery: Delivery Panel), Alpine.js `x-data`/`x-show` hamburger toggle for mobile, and a footer in `resources/views/layouts/app.blade.php`
- [X] T047 [P] [US4] Build the `guest.blade.php` public layout: centered card shell used by all auth pages (login, register, forgot-password, reset-password, verify-email), Tailwind-styled, app name/logo header in `resources/views/layouts/guest.blade.php`

**Checkpoint**: Load all four role dashboards — role-specific nav links are shown/hidden correctly. Resize browser to 375px — hamburger button appears, tapping it opens/closes the nav menu.

---

## Phase 7: Polish & Cross-Cutting Concerns

**Purpose**: Production-readiness, security hardening, and final validation across all user stories.

- [X] T048 [P] Audit all Blade view files under `resources/views/` to confirm all dynamic output uses `{{ }}` escaping (XSS protection); replace any `{!! !!}` usage unless intentionally rendering trusted HTML
- [X] T049 [P] Add expired-session handling: override `unauthenticated()` in `app/Exceptions/Handler.php` to redirect to `route('login')` with a `'Your session has expired. Please log in again.'` flash message
- [X] T050 Run `php artisan route:list --columns=method,uri,name,middleware` and verify all 18 routes defined in `contracts/web-routes.md` are present with correct named routes and middleware stacks
- [X] T051 Seed the database fresh and execute the full `quickstart.md` Step 14 validation sequence (register → verify → login as customer → login as admin/kitchen/delivery → cross-role 403 → rate-limit lockout → password reset end-to-end)
- [X] T052 [P] Code cleanup: confirm all Breeze-generated controllers under `app/Http/Controllers/Auth/` are thinned (no business logic; all work delegated to `AuthService`), and that `app/Models/User.php` contains only relationships, casts, and trait use statements

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: No dependencies — can start immediately
- **Foundational (Phase 2)**: Depends on Setup completion — **BLOCKS all user stories**
- **User Story phases (3–6)**: All depend on Foundational phase completion
  - US1 (Phase 3) and US2 (Phase 4) can proceed in parallel (different files)
  - US3 (Phase 5) depends on US1 being complete (needs `AuthService::login()` to extend with `redirectAfterLogin()`)
  - US4 (Phase 6) depends on US3 being complete (needs all 4 dashboards to extend the layout)
- **Polish (Phase 7)**: Depends on all user story phases being complete

### User Story Dependencies

- **US1 (P1)**: Can start immediately after Foundational — no cross-story dependencies
- **US2 (P2)**: Can start immediately after Foundational — fully independent of US1
- **US3 (P2)**: Depends on US1 complete (extends `AuthService` established in US1; `AuthenticatedSessionController` must exist and be thinned)
- **US4 (P3)**: Depends on US3 complete (all four dashboard views must exist to test layout inheritance)

### Within Each User Story

- Models/config before services
- Services before controllers
- Controllers before routes
- Routes before views (but [P]-marked views can be written in parallel with controllers)
- Story complete and tested before moving to next priority

### Parallel Opportunities

- T002 and T003 (`.env` config + DB creation) run in parallel during Setup
- T008 and T009 (both Notification files) run in parallel during Foundational
- T013 and T014 (both Seeder files) run in parallel during Foundational
- T022, T023, T024 (three auth views) run in parallel during US1
- T025 and T026 (two Form Requests) run in parallel starting US2
- T030 and T031 (two password-reset views) run in parallel during US2
- T036, T037, T038 (three dashboard controllers) run in parallel during US3
- T040, T041, T042, T043 (four dashboard views) run in parallel during US3
- T045 and T047 (nav-link component + guest layout) run in parallel during US4
- T048, T049, T052 (audit + exception handler + cleanup) run in parallel during Polish

---

## Parallel Examples

### Phase 2: Foundational

```bash
# Launch in parallel — separate files, no inter-dependency:
Task: T008 — Create VerifyEmailNotification in app/Notifications/VerifyEmailNotification.php
Task: T009 — Create ResetPasswordNotification in app/Notifications/ResetPasswordNotification.php
Task: T014 — Create DemoUserSeeder in database/seeders/DemoUserSeeder.php
```

### Phase 3: User Story 1

```bash
# Launch in parallel after T021 (routes) is done:
Task: T022 — Update auth/register.blade.php
Task: T023 — Update auth/login.blade.php
Task: T024 — Update auth/verify-email.blade.php
```

### Phase 5: User Story 3

```bash
# Launch in parallel after T039 (routes) is done:
Task: T040 — Create admin/dashboard.blade.php
Task: T041 — Create customer/dashboard.blade.php
Task: T042 — Create kitchen/dashboard.blade.php
Task: T043 — Create delivery/dashboard.blade.php
```

---

## Implementation Strategy

### MVP First (User Story 1 Only)

1. Complete Phase 1: Setup (T001–T006)
2. Complete Phase 2: Foundational (T007–T015) — **CRITICAL**
3. Complete Phase 3: User Story 1 (T016–T024)
4. **STOP AND VALIDATE**: Register → verify → login → logout → Remember Me → rate limit
5. Demo / deploy if ready

### Incremental Delivery

1. Setup + Foundational → Foundation complete
2. Add US1 (T016–T024) → Test registration & login → MVP ✅
3. Add US2 (T025–T031) → Test password reset
4. Add US3 (T032–T044) → Test role routing & 403
5. Add US4 (T045–T047) → Test shared layout on all viewports
6. Polish (T048–T052) → Production-ready

### Parallel Team Strategy (2 developers)

After completing Setup + Foundational:
- **Developer A**: US1 (T016–T024) → US3 (T032–T044) → US4 (T045–T047)
- **Developer B**: US2 (T025–T031) → Polish (T048–T052)

---

## Notes

- `[P]` tasks operate on different files with no dependency on other incomplete tasks in the same phase
- `[US#]` label maps each implementation task to a specific user story for full traceability
- Breeze scaffolding generates controllers, views, and `routes/auth.php` — tasks in US1/US2 are about **thinning and extending** the generated code, not writing from scratch
- All email dispatch (verification + password reset) must go through queued notifications — start `php artisan queue:work --queue=notifications,default` before testing email flows
- Run `php artisan config:clear` after any `.env` change
- Run `php artisan migrate:fresh --seed` to reset DB and re-provision demo accounts at any time
- Demo credentials after seeding: `customer@demo.com`, `admin@demo.com`, `kitchen@demo.com`, `delivery@demo.com` — all use password `password`
