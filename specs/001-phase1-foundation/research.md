# Research: Phase 1 — Foundation

**Date**: 2026-05-25 | **Plan**: [plan.md](./plan.md)

All NEEDS CLARIFICATION items resolved. This document captures technology decisions, best practices, and alternatives evaluated for Phase 1.

---

## R-001: Laravel Breeze Setup (Blade Stack) in Laravel 12

**Decision**: Use `laravel/breeze` with the `blade` stack.

**Rationale**: Breeze scaffolds all five auth controllers (register, login, email verification, password reset, logout), the guest/app Blade layouts, and all auth views in one command (`php artisan breeze:install blade`). It wires up `routes/auth.php` and keeps everything within the Blade + Tailwind + Alpine.js stack mandated by the constitution. No React/Livewire/Inertia coupling.

**Installation**:
```bash
composer require laravel/breeze --dev
php artisan breeze:install blade
npm install && npm run build
php artisan migrate
```

**Customisation plan**:
- Thin the generated controllers to delegate to `AuthService`.
- Replace Breeze's inline validation in `LoginRequest` with a Form Request that also includes rate-limiting logic.
- Keep Breeze's generated views as a starting point; extend for role-aware layout.

**Alternatives considered**:
- Laravel Fortify (headless) — rejected because it requires manual wiring of all views; Breeze gives us working views out-of-the-box faster.
- Laravel Jetstream — rejected because it bundles Livewire/Inertia and a team management layer we don't need in Phase 1.

---

## R-002: Spatie Laravel Permission v6 Integration

**Decision**: Use `spatie/laravel-permission` ^6.x with the `web` guard.

**Rationale**: Spatie Permission is the constitution-mandated package. v6 supports Laravel 12 and PHP 8.3. It provides `model_has_roles`, `model_has_permissions`, and `role_has_permissions` tables, plus `role:` and `permission:` middleware, and `@role`/`@can` Blade directives out-of-the-box.

**Installation & setup**:
```bash
composer require spatie/laravel-permission
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
php artisan migrate
```

**Model integration** (`User.php`):
```php
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasRoles;
}
```

**Middleware registration** (already auto-registered in Laravel 12 via `$middlewareAliases`):
```php
// routes/web.php
Route::middleware(['auth', 'verified', 'role:admin'])->group(function () {
    Route::get('/admin', [Admin\DashboardController::class, 'index']);
});
```

**Seeder strategy**: `RolePermissionSeeder` creates 4 roles (`customer`, `admin`, `kitchen`, `delivery`) and granular permissions per role. `DemoUserSeeder` creates one account per role with hashed passwords. Run via `php artisan db:seed`.

**Alternatives considered**:
- Laravel's built-in Gates/Policies only — rejected because Spatie gives DB-driven roles + Blade directives with no custom plumbing; the constitution mandates it explicitly.
- Bouncer — rejected; constitution specifies Spatie.

---

## R-003: Rate Limiting Login Endpoint (Laravel 12)

**Decision**: Use Laravel's built-in `RateLimiter` façade configured in `AppServiceProvider::boot()` + the `throttle:` route middleware.

**Rationale**: Laravel 12 ships with a fluent `RateLimiter` API. No additional packages needed. The constitution mandates rate limiting on authentication endpoints.

**Implementation**:

In `AppServiceProvider::boot()`:
```php
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;

RateLimiter::for('login', function (Request $request) {
    $throttleKey = Str::transliterate(
        Str::lower($request->input('email')).'|'.$request->ip()
    );
    return Limit::perMinute(5)->by($throttleKey)->response(function () {
        return back()->withErrors([
            'email' => __('auth.throttle', ['seconds' => 60]),
        ]);
    });
});
```

In `routes/auth.php` (extending Breeze default):
```php
Route::post('/login', [AuthenticatedSessionController::class, 'store'])
    ->middleware('throttle:login');
```

`LoginRequest` (Breeze already has `ensureIsNotRateLimited()` using `RateLimiter::tooManyAttempts()`; we align our named limiter `'login'` with Breeze's key generation to keep them consistent).

**Spec compliance**: 5 attempts → 60-second block per IP+email combination (FR-016).

**Alternatives considered**:
- Custom middleware — rejected; Laravel's built-in `RateLimiter` + `throttle:` is idiomatic and avoids duplication.
- `laravel/passport` rate limiting — not applicable; Passport is not in scope.

---

## R-004: "Remember Me" — 30-Day Session Persistence

**Decision**: Use Laravel's built-in `remember_token` mechanism via `Auth::attempt(['email' => ..., 'password' => ...], $remember)`.

**Rationale**: Laravel's `SessionGuard::attempt()` accepts a `$remember` boolean as its second argument. When `true`, it sets a `remember_token` on the `users` table and writes a long-lived encrypted cookie (`laravel_remember`) that persists across browser restarts for the configured duration.

**Configuration** (`config/session.php`):
```php
'expire_on_close' => false,    // allow long-lived sessions
'lifetime' => 43200,           // 30 days in minutes (FR-017)
```

The Breeze `LoginRequest::authenticate()` already passes the `remember` field:
```php
Auth::attempt($this->only('email', 'password'), $this->boolean('remember'));
```

The checkbox in the Blade login view:
```html
<input type="checkbox" name="remember" id="remember_me">
```

When `remember` is not checked, the session expires on browser close (default Laravel behaviour).

**Spec compliance**: FR-017 — "Remember Me" persists session for 30 days; without it, session ends on browser close.

**Alternatives considered**:
- Custom token + cookie — rejected; Laravel's built-in remember mechanism is secure (token hashed in DB), idiomatic, and zero-maintenance.

---

## R-005: Email Verification with Queued Notifications

**Decision**: Implement `MustVerifyEmail` on the `User` model and override the default `sendEmailVerificationNotification()` to dispatch a **queued** notification.

**Rationale**: The constitution mandates that email dispatch must be queued (Principle V). Laravel's default `sendEmailVerificationNotification()` sends synchronously. Overriding it with a `ShouldQueue` notification ensures the HTTP response is not blocked.

**Implementation**:

```php
// app/Models/User.php
public function sendEmailVerificationNotification(): void
{
    $this->notify(new VerifyEmailNotification());
}
```

```php
// app/Notifications/VerifyEmailNotification.php
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Auth\Notifications\VerifyEmail;

class VerifyEmailNotification extends VerifyEmail implements ShouldQueue
{
    public $queue = 'notifications';
}
```

Same pattern for `ResetPasswordNotification` (overrides `sendPasswordResetNotification()`).

**Queue driver**: `QUEUE_CONNECTION=database` in `.env` for development (constitution-mandated). Run `php artisan queue:work` to process.

**Mail catcher**: Mailtrap (development). Set `MAIL_MAILER=smtp` + Mailtrap credentials in `.env`.

**Spec compliance**: FR-003 (verification email), FR-007 (reset link). Edge case: if mail service down, account created, email retried via queue.

**Alternatives considered**:
- Sync notification — rejected; violates Constitution Principle V.
- Laravel Horizon — deferred to production; overkill for development queue.

---

## R-006: Role-Aware Blade Layout

**Decision**: Single authenticated layout (`resources/views/layouts/app.blade.php`) with Spatie `@role` / `@can` Blade directives to show/hide navigation links by role.

**Rationale**: A single shared layout avoids duplication and ensures all future modules inherit a consistent shell (FR-014). Spatie's `@role` and `@can` directives are available automatically after the package is installed.

**Navigation link strategy per role** (FR-013):

| Role | Nav Links |
|------|-----------|
| customer | Menu, Cart, Orders, Profile |
| admin | Dashboard, Products, Categories, Orders, Users, Coupons, Settings |
| kitchen | Kitchen Queue |
| delivery | Delivery Panel |

**Blade directive usage**:
```blade
@role('customer')
    <x-nav-link href="{{ route('customer.dashboard') }}">Menu</x-nav-link>
@endrole

@role('admin')
    <x-nav-link href="{{ route('admin.dashboard') }}">Admin Dashboard</x-nav-link>
@endrole
```

**Responsive strategy**: Tailwind CSS responsive utilities (`sm:`, `md:`, `lg:` breakpoints). Alpine.js `x-data`/`x-show` for mobile hamburger menu toggle.

**Alternatives considered**:
- Separate layout files per role — rejected; violates DRY and would require 4x layout maintenance as the app grows.
- Livewire dynamic nav — rejected; Alpine.js is sufficient for simple toggle behaviour and avoids a Livewire dependency in Phase 1.

---

## R-007: Post-Login Role Routing

**Decision**: Override the `RedirectIfAuthenticated` middleware and use a route named `dashboard` that resolves to the correct role-based destination in `AuthenticatedSessionController`.

**Rationale**: Breeze uses `RouteServiceProvider::HOME` constant (default: `/dashboard`) for post-login redirect. We extend this to inspect the user's role and redirect accordingly.

**Implementation** in `AuthService::redirectAfterLogin()`:
```php
public function redirectAfterLogin(User $user): string
{
    return match (true) {
        $user->hasRole('admin')    => route('admin.dashboard'),
        $user->hasRole('kitchen')  => route('kitchen.dashboard'),
        $user->hasRole('delivery') => route('delivery.dashboard'),
        default                    => route('customer.dashboard'),
    };
}
```

**Spec compliance**: FR-011 (role-appropriate redirect after login), FR-012 (role-protected routes), SC-002 (login < 30 s to dashboard).

**Alternatives considered**:
- Multiple `HOME` constants — rejected; not scalable to 4 roles.
- Middleware redirect — considered; placing redirect logic in `AuthService` keeps the controller thin (Constitution Principle II).

---

## Resolution Summary

| Unknown / Research Area | Status |
|-------------------------|--------|
| Laravel Breeze Blade stack installation | ✅ Resolved (R-001) |
| Spatie Permission v6 + Laravel 12 integration | ✅ Resolved (R-002) |
| Rate limiting login — 5 attempts / 60-second lockout | ✅ Resolved (R-003) |
| "Remember Me" 30-day session persistence | ✅ Resolved (R-004) |
| Queued email verification + password reset | ✅ Resolved (R-005) |
| Role-aware Blade layout | ✅ Resolved (R-006) |
| Post-login role routing | ✅ Resolved (R-007) |

All NEEDS CLARIFICATION items are resolved. Phase 1 design may proceed.
