# Web Route Contracts: Phase 1 — Foundation

**Date**: 2026-05-25 | **Plan**: [plan.md](../plan.md)

This document defines the HTTP route contracts for the Phase 1 authentication and role-routing system. These are Blade-rendered web routes (not API endpoints). Routes are defined in `routes/web.php` and `routes/auth.php`.

---

## Public Routes (no authentication required)

### GET `/`
- **Controller**: None (inline redirect) or `WelcomeController@index`
- **Purpose**: Landing page / public menu teaser
- **Response**: 200 — renders `welcome.blade.php`
- **Middleware**: `guest` (redirects authenticated users to their dashboard)

---

## Authentication Routes (from `routes/auth.php` — Breeze)

### GET `/register`
- **Controller**: `Auth\RegisteredUserController@create`
- **Purpose**: Show registration form
- **Response**: 200 — renders `auth/register.blade.php`
- **Middleware**: `guest`

### POST `/register`
- **Controller**: `Auth\RegisteredUserController@store`
- **Form Request**: `StoreRegisterRequest`
- **Purpose**: Create new user account, assign `customer` role, dispatch verification email
- **Inputs**:
  | Field | Type | Validation |
  |-------|------|-----------|
  | `name` | string | required, max:255 |
  | `email` | string | required, email, unique:users |
  | `password` | string | required, min:8, confirmed |
  | `password_confirmation` | string | required |
- **Success**: Redirect to `/verify-email` (302)
- **Failure**: Redirect back with validation errors (422 / redirect)
- **Middleware**: `guest`

---

### GET `/login`
- **Controller**: `Auth\AuthenticatedSessionController@create`
- **Purpose**: Show login form
- **Response**: 200 — renders `auth/login.blade.php`
- **Middleware**: `guest`

### POST `/login`
- **Controller**: `Auth\AuthenticatedSessionController@store`
- **Form Request**: `LoginRequest` (extended Breeze — includes rate limit check)
- **Purpose**: Authenticate user and redirect to role-appropriate dashboard
- **Inputs**:
  | Field | Type | Validation |
  |-------|------|-----------|
  | `email` | string | required, email |
  | `password` | string | required |
  | `remember` | boolean | optional |
- **Rate Limit**: `throttle:login` — 5 attempts per IP+email per 60 seconds
- **Success**: Redirect to role dashboard (302)
  - admin → `/admin`
  - kitchen → `/kitchen`
  - delivery → `/delivery`
  - customer (default) → `/dashboard`
- **Failure (wrong credentials)**: Redirect back with `errors.email` (redirect)
- **Failure (rate limited)**: Redirect back with `errors.email` — "Too many login attempts. Please try again in X seconds." (redirect)
- **Middleware**: `guest`, `throttle:login`

---

### POST `/logout`
- **Controller**: `Auth\AuthenticatedSessionController@destroy`
- **Purpose**: Invalidate session and redirect to login
- **Success**: Redirect to `/login` (302)
- **Middleware**: `auth`

---

### GET `/verify-email`
- **Controller**: `Auth\EmailVerificationPromptController@__invoke`
- **Purpose**: Show "please verify your email" notice
- **Response**: 200 — renders `auth/verify-email.blade.php`
- **Middleware**: `auth`

### GET `/verify-email/{id}/{hash}`
- **Controller**: `Auth\VerifyEmailController@__invoke`
- **Purpose**: Mark email as verified via signed URL link
- **Success**: Redirect to role dashboard (302)
- **Failure (invalid/expired signature)**: 403 / redirect to `/verify-email`
- **Middleware**: `auth`, `signed`, `throttle:6,1`

### POST `/email/verification-notification`
- **Controller**: `Auth\EmailVerificationNotificationController@store`
- **Purpose**: Resend verification email
- **Success**: Redirect back with `status = 'verification-link-sent'`
- **Middleware**: `auth`, `throttle:6,1`

---

### GET `/forgot-password`
- **Controller**: `Auth\PasswordResetLinkController@create`
- **Purpose**: Show "forgot password" form
- **Response**: 200 — renders `auth/forgot-password.blade.php`
- **Middleware**: `guest`

### POST `/forgot-password`
- **Controller**: `Auth\PasswordResetLinkController@store`
- **Form Request**: `StorePasswordResetLinkRequest`
- **Purpose**: Send password reset link email
- **Inputs**:
  | Field | Type | Validation |
  |-------|------|-----------|
  | `email` | string | required, email |
- **Success**: Redirect back with `status = 'passwords.sent'` (always, even if email not found — prevents enumeration)
- **Middleware**: `guest`, `throttle:6,1`

### GET `/reset-password/{token}`
- **Controller**: `Auth\NewPasswordController@create`
- **Purpose**: Show reset password form
- **Response**: 200 — renders `auth/reset-password.blade.php`
- **Middleware**: `guest`

### POST `/reset-password`
- **Controller**: `Auth\NewPasswordController@store`
- **Form Request**: `ResetPasswordRequest`
- **Purpose**: Update password, invalidate token
- **Inputs**:
  | Field | Type | Validation |
  |-------|------|-----------|
  | `token` | string | required |
  | `email` | string | required, email |
  | `password` | string | required, min:8, confirmed |
  | `password_confirmation` | string | required |
- **Success**: Redirect to `/login` with `status = 'passwords.reset'` (302)
- **Failure (invalid/expired token)**: Redirect back with `errors.email`
- **Middleware**: `guest`

---

## Protected Routes (authentication + email verification required)

### GET `/dashboard` → Customer
- **Controller**: `Customer\DashboardController@index`
- **Purpose**: Customer landing page (menu, recent orders overview)
- **Response**: 200 — renders `customer/dashboard.blade.php`
- **Middleware**: `auth`, `verified`, `role:customer`

---

### GET `/admin` → Admin
- **Controller**: `Admin\DashboardController@index`
- **Purpose**: Admin overview panel
- **Response**: 200 — renders `admin/dashboard.blade.php`
- **Middleware**: `auth`, `verified`, `role:admin`
- **Failure (wrong role)**: 403 (or redirect to own dashboard)

---

### GET `/kitchen` → Kitchen Staff
- **Controller**: `Kitchen\DashboardController@index`
- **Purpose**: Kitchen order queue overview
- **Response**: 200 — renders `kitchen/dashboard.blade.php`
- **Middleware**: `auth`, `verified`, `role:kitchen`
- **Failure (wrong role)**: 403

---

### GET `/delivery` → Delivery Staff
- **Controller**: `Delivery\DashboardController@index`
- **Purpose**: Delivery assignments overview
- **Response**: 200 — renders `delivery/dashboard.blade.php`
- **Middleware**: `auth`, `verified`, `role:delivery`
- **Failure (wrong role)**: 403

---

## Error Contracts

| Scenario | HTTP Status | Behaviour |
|----------|-------------|-----------|
| Unauthenticated access to protected route | 302 | Redirect to `/login` |
| Authenticated but unverified on protected route | 302 | Redirect to `/verify-email` |
| Authenticated with wrong role | 403 | Laravel Spatie throws `UnauthorizedException` → shows 403 page or redirects to own dashboard |
| Rate limit exceeded on login | 302 | Redirect back with lockout message |
| Invalid/expired password reset token | 302 | Redirect back with error |
| Duplicate email on registration | 302 | Redirect back with validation error |
| Session expired during active browsing | 302 | Redirect to `/login` with appropriate flash message |

---

## Route Naming Conventions

| Route Name | URI |
|-----------|-----|
| `register` | GET `/register` |
| `login` | GET `/login` |
| `logout` | POST `/logout` |
| `verification.notice` | GET `/verify-email` |
| `verification.verify` | GET `/verify-email/{id}/{hash}` |
| `verification.send` | POST `/email/verification-notification` |
| `password.request` | GET `/forgot-password` |
| `password.email` | POST `/forgot-password` |
| `password.reset` | GET `/reset-password/{token}` |
| `password.store` | POST `/reset-password` |
| `customer.dashboard` | GET `/dashboard` |
| `admin.dashboard` | GET `/admin` |
| `kitchen.dashboard` | GET `/kitchen` |
| `delivery.dashboard` | GET `/delivery` |
