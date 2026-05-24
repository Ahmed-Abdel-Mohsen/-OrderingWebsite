# Restaurant Ordering Website

A Laravel-based restaurant ordering platform with role-based dashboards for admins, kitchen staff, delivery drivers, and customers. This project includes a seeded demo menu (categories, products, and images) so you can explore the admin and customer flows immediately after setup.

## Requirements

- PHP 8.3+
- [Composer](https://getcomposer.org/)
- MySQL (e.g. via [XAMPP](https://www.apachefriends.org/))

## Setup

1. Install dependencies:

   ```bash
   composer install
   ```

2. Copy the environment file and configure your database connection:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   Set `DB_*` values in `.env` for your local MySQL instance.

3. Run migrations and seed the demo database:

   ```bash
   php artisan migrate:fresh --seed
   ```

   This creates 4 roles, 4 demo users, 5 categories, and 20 products. Category and product images are copied from `database/seeders/assets/` into `public/images/` automatically — no `storage:link` step is required.

4. Start the development server (if not using XAMPP's document root):

   ```bash
   php artisan serve
   ```

## Demo Credentials

| Role | Email | Password | Dashboard URL |
|------|-------|----------|---------------|
| Admin | `admin@demo.com` | `password` | `/admin/dashboard` |
| Kitchen | `kitchen@demo.com` | `password` | `/kitchen/dashboard` |
| Delivery | `delivery@demo.com` | `password` | `/delivery/dashboard` |
| Customer | `customer@demo.com` | `password` | `/customer/dashboard` |

Log in at `/login`. Browse the public menu at `/menu`.

## Verification

For full seeding verification steps (admin UI checks, idempotent re-seed, troubleshooting), see [specs/003-data-seeding/quickstart.md](specs/003-data-seeding/quickstart.md).

## Re-seeding (without dropping tables)

To fill in any missing demo records without resetting the database:

```bash
php artisan db:seed
```

This is safe to run multiple times — existing records are not overwritten.

> **Warning**: Do not run `migrate:fresh --seed` on a production database.
