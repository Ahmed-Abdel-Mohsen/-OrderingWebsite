Restaurant Ordering & Admin System — Full Project Plan

Project Overview

A full-stack restaurant ordering and management platform built with Laravel.

The application will have a single entry point/domain with role-based access.

Example:

* Customers can browse and place orders.
* Restaurant admins can manage products/orders.
* Kitchen staff can manage preparation workflows.
* Delivery staff can manage delivery statuses.

The goal is to build a medium-to-large production-style system with clean architecture and scalable backend/frontend structure.

⸻

Core Goals

This project should teach:

* Laravel architecture
* Authentication & authorization
* Role-based systems
* REST APIs
* Database design
* Payment integration
* Real-time updates
* Queue systems
* File uploads
* Notifications
* Admin dashboards
* Frontend architecture
* Deployment basics

⸻

Recommended Stack

Backend

* Laravel 12+
* PHP 8.3+
* MySQL
* Laravel Sanctum
* Spatie Permission
* Laravel Queues
* Laravel Events
* Laravel Notifications

Frontend

Recommended Beginner Setup

* Blade
* Tailwind CSS
* Alpine.js

Optional Advanced Setup Later

* React + Inertia
    OR
* Vue + Inertia

Infrastructure

* Redis (optional later)
* Mailtrap for emails
* Pusher/WebSockets later

⸻

Application Architecture

Single Entry Point

Example routes:

/
/menu
/cart
/checkout
/dashboard
/admin
/kitchen
/delivery

Authentication determines what users can access.

⸻

User Roles

1. Customer

Can:

* Register/login
* Browse menu
* Add to cart
* Place orders
* Track orders
* Save addresses
* Leave reviews

⸻

2. Admin

Can:

* Manage products
* Manage categories
* Manage orders
* Manage users
* Manage coupons
* Manage restaurant settings
* View analytics

⸻

3. Kitchen Staff

Can:

* View incoming orders
* Update cooking status
* Mark items prepared

⸻

4. Delivery Staff

Can:

* View assigned deliveries
* Update delivery status
* Mark orders delivered

⸻

Feature Breakdown

MODULE 1 — Authentication & Authorization

Features

* Register
* Login
* Forgot password
* Email verification
* Role management
* Permission system

Packages

* Laravel Breeze
* Spatie Permission

Database Tables

* users
* roles
* permissions
* model_has_roles

Tasks

* Install Breeze
* Configure authentication
* Create roles
* Middleware for route protection
* Role-based dashboards

⸻

MODULE 2 — Restaurant Menu System

Features

* Categories
* Product listing
* Product details
* Product search
* Product filtering
* Availability status
* Product images

Database Tables

categories

id
name
slug
image
is_active
created_at

products

id
category_id
name
slug
description
price
image
is_available
preparation_time
created_at

Tasks

* CRUD categories
* CRUD products
* Upload product images
* Product detail page
* Search implementation
* Responsive menu UI

⸻

MODULE 3 — Cart System

Features

* Add/remove products
* Quantity updates
* Dynamic total calculation
* Session cart
* Database cart for logged users

Database Tables

carts

id
user_id
created_at

cart_items

id
cart_id
product_id
quantity
price
created_at

Tasks

* Cart service class
* Add to cart API
* Quantity handling
* Cart sidebar/page
* Price calculation

⸻

MODULE 4 — Checkout System

Features

* Delivery addresses
* Order summary
* Coupon support
* Payment methods
* Notes for restaurant

Database Tables

addresses

id
user_id
label
address
city
phone
latitude
longitude
created_at

coupons

id
code
discount_type
value
expires_at
usage_limit
created_at

Tasks

* Address CRUD
* Checkout validation
* Coupon logic
* Order pricing calculation

⸻

MODULE 5 — Orders System

Features

* Place orders
* Order statuses
* Order timeline
* Order tracking
* Order history

Order Statuses

pending
confirmed
preparing
ready_for_delivery
out_for_delivery
delivered
cancelled

Database Tables

orders

id
user_id
address_id
status
subtotal
delivery_fee
discount
total
payment_method
notes
created_at

order_items

id
order_id
product_id
quantity
price
created_at

Tasks

* Create order service
* Store order snapshot
* Order details page
* Status transitions
* Notifications

⸻

MODULE 6 — Admin Dashboard

Features

* Dashboard analytics
* Revenue overview
* Orders overview
* Top products
* User management

Dashboard Widgets

* Daily sales
* Monthly revenue
* Active orders
* Top-selling products
* Customer count

Tasks

* Admin layout
* Charts
* Data aggregation queries
* Filters

⸻

MODULE 7 — Kitchen Dashboard

Features

* Real-time incoming orders
* Order preparation queue
* Cooking status updates

Tasks

* Kitchen UI
* Real-time polling
* Update order states
* Timer indicators

⸻

MODULE 8 — Delivery Dashboard

Features

* Assigned deliveries
* Delivery status updates
* Delivery history

Tasks

* Delivery assignment
* Delivery timeline
* Geo-ready structure

⸻

MODULE 9 — Notifications System

Features

* Email notifications
* In-app notifications
* Order updates

Notification Examples

* Order confirmed
* Order out for delivery
* Order delivered

Tasks

* Laravel notifications
* Queue notifications
* Toast UI notifications

⸻

MODULE 10 — Reviews & Ratings

Features

* Product reviews
* Restaurant ratings
* Review moderation

Database Tables

reviews

id
user_id
product_id
rating
comment
created_at

Tasks

* Review form
* Rating averages
* Admin moderation

⸻

MODULE 11 — Coupons & Discounts

Features

* Percentage discounts
* Fixed discounts
* Expiration dates
* Usage limits

Tasks

* Coupon validation service
* Coupon dashboard
* Apply/remove coupon logic

⸻

MODULE 12 — Analytics & Reporting

Features

* Revenue reports
* Order trends
* Customer insights
* Product performance

Tasks

* Aggregation queries
* Reporting pages
* Export CSV later

⸻

Suggested Folder Architecture

Controllers

app/Http/Controllers
├── Admin
├── Customer
├── Kitchen
├── Delivery
├── API

Services

app/Services
├── CartService.php
├── OrderService.php
├── CouponService.php
├── PaymentService.php

Repositories (Optional)

app/Repositories

Models

app/Models

⸻

Suggested Laravel Packages

Authentication

* Laravel Breeze

Roles & Permissions

* Spatie Permission

Media Uploads

* Spatie Media Library (optional)

Debugging

* Laravel Debugbar

Admin Tables

* Livewire Tables (optional)

⸻

API Planning

Even if using Blade frontend, still structure business logic cleanly.

Potential API routes:

/api/products
/api/cart
/api/orders
/api/profile

⸻

Real-Time Features (Phase 2)

Features

* Live kitchen updates
* Real-time order tracking
* Real-time notifications

Technologies

* Laravel Echo
* Pusher
* WebSockets

⸻

Payment Integration (Phase 2)

Payment Methods

* Cash on delivery
* Stripe
* Paymob
* Moyasar

Tasks

* Payment abstraction layer
* Payment status handling
* Webhook support

⸻

Performance Optimization

Learn About

* Eager loading
* Database indexing
* Queues
* Caching
* Pagination
* Lazy loading

⸻

Security Checklist

Important

* CSRF protection
* Validation everywhere
* Authorization policies
* Secure file uploads
* Rate limiting
* XSS prevention

⸻

Suggested UI Pages

Customer Pages

Home
Menu
Product Details
Cart
Checkout
Profile
Orders
Login/Register

Admin Pages

Dashboard
Products
Categories
Orders
Coupons
Users
Reports
Settings

Kitchen Pages

Incoming Orders
Preparing Orders
Completed Orders

Delivery Pages

Assigned Orders
Completed Deliveries

⸻

Recommended Development Order

PHASE 1 — Foundation

Goal

Project setup and authentication.

Tasks

* Install Laravel
* Setup database
* Setup authentication
* Setup roles
* Create layouts

⸻

PHASE 2 — Menu & Products

Tasks

* Categories CRUD
* Products CRUD
* Product listing
* Product detail page
* Product images

⸻

PHASE 3 — Data Seeding & Content Population

Goal

Populate the website with realistic demo data so every feature can be tested, demonstrated, and developed against a full dataset — not an empty database.

Prerequisites

* Phase 1 complete (users, roles, auth)
* Phase 2 complete (categories & products CRUD)

Seeders to Create

* RoleSeeder — customer, admin, kitchen, delivery roles & permissions
* UserSeeder — demo accounts for each role
* CategorySeeder — restaurant menu categories
* ProductSeeder — products linked to categories with prices & availability
* CouponSeeder — sample discount codes (add after Module 11)
* AddressSeeder — sample delivery addresses for demo customers (add after Module 4)
* OrderSeeder — sample orders in various statuses (add after Module 5)
* ReviewSeeder — sample product reviews (add after Module 10)

Demo Users

| Role            | Email                  | Password   |
|-----------------|------------------------|------------|
| Admin           | admin@restaurant.test  | password   |
| Kitchen Staff   | kitchen@restaurant.test| password   |
| Delivery Staff  | delivery@restaurant.test| password  |
| Customer        | customer@restaurant.test| password  |

Sample Categories

* Appetizers
* Main Courses
* Burgers & Sandwiches
* Salads
* Desserts
* Beverages

Sample Products (per category)

* 4–8 products each with name, description, price, preparation time, and image
* Mix of available and unavailable items for testing filters

Tasks

* Create individual seeders for each entity
* Wire seeders in DatabaseSeeder (respect foreign key order)
* Use factories where random data helps (customers, orders)
* Add placeholder or real product/category images in storage
* Run `php artisan db:seed` and verify data in admin & customer UI
* Document seeder credentials in README for team/demo use
* Re-run safely: `php artisan migrate:fresh --seed` for clean resets

Optional Enhancements

* Faker for realistic names, descriptions, and comments
* Seeder for restaurant settings (name, logo, delivery fee, hours)
* Bulk import command for products from CSV/JSON

⸻

PHASE 4 — Cart & Checkout

Tasks

* Cart system
* Checkout system
* Address management
* Order placement

⸻

PHASE 5 — Order Management

Tasks

* Order statuses
* Admin order management
* Kitchen dashboard
* Delivery dashboard

⸻

PHASE 6 — Polish & Optimization

Tasks

* Notifications
* Analytics
* Reviews
* Coupons
* Queues
* Caching

⸻

PHASE 7 — Advanced Features

Tasks

* Real-time updates
* Payments
* API versioning
* Mobile-ready APIs

⸻

Database Relationship Examples

User

User
├── hasMany Orders
├── hasMany Addresses
├── hasOne Cart

Order

Order
├── belongsTo User
├── hasMany OrderItems

Product

Product
├── belongsTo Category
├── hasMany Reviews

⸻

Example Artisan Commands

Create Model + Migration + Controller

php artisan make:model Product -mcr

Create Seeder

php artisan make:seeder ProductSeeder

Run Migrations

php artisan migrate

⸻

Seeders Plan

See PHASE 3 — Data Seeding & Content Population for the full workflow.

Initial seed (after Phase 2):

* Roles & permissions
* Demo users (admin, kitchen, delivery, customer)
* Categories (6 menu sections)
* Products (24–48 items with images)

Extend seeders as modules are built:

* Addresses — after checkout module
* Orders & order items — after orders module
* Coupons — after coupons module
* Reviews — after reviews module

Run commands:

php artisan make:seeder RoleSeeder
php artisan make:seeder ProductSeeder
php artisan db:seed
php artisan migrate:fresh --seed

⸻

UI/UX Recommendations

Use:

* Tailwind CSS
* Mobile-first layouts
* Clean dashboard cards
* Reusable Blade components