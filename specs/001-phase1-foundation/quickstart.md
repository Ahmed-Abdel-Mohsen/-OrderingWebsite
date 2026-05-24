# Quickstart: Phase 1 — Foundation

**Date**: 2026-05-25 | **Plan**: [plan.md](./plan.md)

Step-by-step commands to bootstrap the Laravel application and run Phase 1 from zero to a working, seeded, multi-role authenticated system.

---

## Prerequisites

- PHP 8.3+ with extensions: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`
- Composer 2.x
- Node.js 20+ + npm
- MySQL 8.x (running via XAMPP)
- XAMPP Apache running (for local URL access)

Verify:
```bash
php --version       # PHP 8.3.x
composer --version  # Composer 2.x
node --version      # v20.x
mysql --version     # mysql  Ver 8.x
```

---

## Step 1: Create a Fresh Laravel 12 Application

```bash
cd /Applications/XAMPP/xamppfiles/htdocs
composer create-project laravel/laravel restaurant-app "^12.0"
cd restaurant-app
```

> If you are working in an existing repo, skip this step and ensure the project root is a clean Laravel 12 install.

---

## Step 2: Configure the Environment

Copy and edit `.env`:
```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env` with your XAMPP MySQL credentials:
```dotenv
APP_NAME="Restaurant Ordering"
APP_URL=http://localhost/restaurant-app/public

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=restaurant_db
DB_USERNAME=root
DB_PASSWORD=          # leave empty if XAMPP default

QUEUE_CONNECTION=database

MAIL_MAILER=smtp
MAIL_HOST=sandbox.smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=<your-mailtrap-username>
MAIL_PASSWORD=<your-mailtrap-password>
MAIL_FROM_ADDRESS="noreply@restaurant.local"
MAIL_FROM_NAME="${APP_NAME}"

SESSION_DRIVER=database
SESSION_LIFETIME=43200
```

Create the database in MySQL:
```sql
CREATE DATABASE restaurant_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

---

## Step 3: Install Laravel Breeze (Blade Stack)

```bash
composer require laravel/breeze --dev
php artisan breeze:install blade
npm install
npm run build
```

This generates:
- `routes/auth.php` (all auth routes)
- `app/Http/Controllers/Auth/` (all auth controllers)
- `resources/views/auth/` (login, register, forgot-password, reset-password, verify-email views)
- `resources/views/layouts/` (app.blade.php, guest.blade.php)
- `resources/views/components/` (nav links, application logo)

---

## Step 4: Install Spatie Laravel Permission

```bash
composer require spatie/laravel-permission
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
```

This publishes `config/permission.php` and the Spatie migration file.

---

## Step 5: Create the Sessions Table

```bash
php artisan make:session-table
# or
php artisan session:table
```

---

## Step 6: Run All Migrations

```bash
php artisan migrate
```

This runs (in order):
1. `create_users_table`
2. `create_password_reset_tokens_table`
3. `create_sessions_table`
4. Spatie's `create_permission_tables`

---

## Step 7: Add `HasRoles` to the User Model

Edit `app/Models/User.php`:
```php
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable, HasRoles;
    // ...
}
```

---

## Step 8: Create Service, Requests, Notifications, Controllers, Policies

```bash
# AuthService (no artisan generator — create manually)
# app/Services/AuthService.php

# Form Requests
php artisan make:request Auth/StoreRegisterRequest
php artisan make:request Auth/StorePasswordResetLinkRequest
php artisan make:request Auth/ResetPasswordRequest

# Queued Notifications
php artisan make:notification VerifyEmailNotification
php artisan make:notification ResetPasswordNotification

# Role Dashboard Controllers
php artisan make:controller Admin/DashboardController
php artisan make:controller Customer/DashboardController
php artisan make:controller Kitchen/DashboardController
php artisan make:controller Delivery/DashboardController

# Policy
php artisan make:policy UserPolicy --model=User
```

---

## Step 9: Create the Jobs Table (for queued emails)

```bash
php artisan queue:table
php artisan migrate
```

---

## Step 10: Define Routes in `routes/web.php`

Add role-gated dashboard routes:
```php
use App\Http\Controllers\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\Customer\DashboardController as CustomerDashboard;
use App\Http\Controllers\Kitchen\DashboardController as KitchenDashboard;
use App\Http\Controllers\Delivery\DashboardController as DeliveryDashboard;

// Customer Dashboard
Route::middleware(['auth', 'verified', 'role:customer'])
    ->group(function () {
        Route::get('/dashboard', [CustomerDashboard::class, 'index'])
            ->name('customer.dashboard');
    });

// Admin Dashboard
Route::middleware(['auth', 'verified', 'role:admin'])
    ->prefix('admin')
    ->group(function () {
        Route::get('/', [AdminDashboard::class, 'index'])
            ->name('admin.dashboard');
    });

// Kitchen Dashboard
Route::middleware(['auth', 'verified', 'role:kitchen'])
    ->group(function () {
        Route::get('/kitchen', [KitchenDashboard::class, 'index'])
            ->name('kitchen.dashboard');
    });

// Delivery Dashboard
Route::middleware(['auth', 'verified', 'role:delivery'])
    ->group(function () {
        Route::get('/delivery', [DeliveryDashboard::class, 'index'])
            ->name('delivery.dashboard');
    });
```

---

## Step 11: Create and Run Seeders

```bash
php artisan make:seeder RolePermissionSeeder
php artisan make:seeder DemoUserSeeder
```

Update `database/seeders/DatabaseSeeder.php`:
```php
public function run(): void
{
    $this->call([
        RolePermissionSeeder::class,
        DemoUserSeeder::class,
    ]);
}
```

Seed the database:
```bash
php artisan db:seed
```

Or fresh migrate + seed:
```bash
php artisan migrate:fresh --seed
```

---

## Step 12: Start the Queue Worker

```bash
php artisan queue:work --queue=notifications,default
```

> Keep this running in a separate terminal during development so verification and password reset emails are dispatched.

---

## Step 13: Configure Rate Limiting

In `app/Providers/AppServiceProvider.php` `boot()` method:
```php
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

RateLimiter::for('login', function (Request $request) {
    $key = Str::transliterate(Str::lower($request->input('email')).'|'.$request->ip());
    return Limit::perMinute(5)->by($key);
});
```

Update `routes/auth.php` to attach `throttle:login` to the POST `/login` route.

---

## Step 14: Verify the Setup

Open your browser to `http://localhost/restaurant-app/public` and:

1. **Register** a new account — should receive a verification email in Mailtrap.
2. **Verify** by clicking the email link.
3. **Login** — should redirect to `/dashboard` (customer role).
4. **Login** as demo admin — should redirect to `/admin`.
5. **Login** as demo kitchen — should redirect to `/kitchen`.
6. **Login** as demo delivery — should redirect to `/delivery`.
7. **Try accessing `/admin` as a customer** — should receive 403.
8. **Trigger rate limit** — submit wrong credentials 5+ times, confirm lockout message.

---

## Demo Account Credentials (after seeding)

| Role | Email | Password |
|------|-------|----------|
| Customer | customer@demo.com | password |
| Admin | admin@demo.com | password |
| Kitchen | kitchen@demo.com | password |
| Delivery | delivery@demo.com | password |

---

## Useful Artisan Commands

```bash
php artisan migrate:fresh --seed   # Reset DB + re-seed all demo data
php artisan queue:work             # Start queue worker for emails
php artisan route:list             # Verify all routes + middleware
php artisan tinker                 # Interactive shell for debugging
php artisan config:clear           # Clear config cache after .env changes
```
