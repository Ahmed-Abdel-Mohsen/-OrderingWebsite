# Feature Specification: Data Seeding & Content Population

**Feature Branch**: `003-data-seeding`

**Created**: 2026-05-25

**Status**: Draft

**Input**: User description: "phase 3 in PLAN.md with no tests"

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Developer Resets to a Clean Demo State (Priority: P1)

A developer (or team member) runs a single command to wipe the database and re-populate it with a full set of realistic demo data — covering all roles, users, categories, and products — so they can immediately use and demonstrate every feature without any manual data entry.

**Why this priority**: This is the core value of Phase 3. Without this, every developer starts with an empty database and cannot properly develop or demonstrate any feature. It is the prerequisite for all subsequent phases.

**Independent Test**: Can be fully tested by running `php artisan migrate:fresh --seed` on a clean environment and verifying that all expected roles, demo users, categories, and products exist in the database and are visible in the admin UI.

**Acceptance Scenarios**:

1. **Given** a fresh database, **When** the seeding command is run, **Then** the four demo roles (admin, kitchen, delivery, customer) exist with their correct permissions assigned.
2. **Given** the roles exist, **When** the seeding command is run, **Then** one demo user per role is created with predictable credentials (e.g., `admin@restaurant.test` / `password`).
3. **Given** the users exist, **When** the seeding command is run, **Then** at least five menu categories are created and visible in the admin category list.
4. **Given** the categories exist, **When** the seeding command is run, **Then** at least 20 products are created, each linked to a category, with name, description, price, preparation time, and an image reference.
5. **Given** the seeding command is run multiple times, **When** run via `migrate:fresh --seed`, **Then** the database is cleanly reset each time with no duplicate or orphaned records.

---

### User Story 2 - Admin Browses a Realistic Menu (Priority: P2)

An admin logs into the dashboard and can immediately browse a populated menu — real-looking category names, product names, descriptions, prices, and images — without having to create any content manually. This allows admin UI development and testing to proceed against real data.

**Why this priority**: A meaningful admin UI requires representative content. Without realistic data, layout, pagination, search, and filter features cannot be properly evaluated.

**Independent Test**: Log in as `admin@restaurant.test`, navigate to the categories and products admin pages, and confirm that the seeded content is displayed correctly with images, availability status, and pricing.

**Acceptance Scenarios**:

1. **Given** the database is seeded, **When** the admin navigates to the Categories page, **Then** all seeded categories are listed with their names and images.
2. **Given** the database is seeded, **When** the admin navigates to the Products page, **Then** all seeded products are listed, showing name, category, price, availability, and image.
3. **Given** some products are seeded as unavailable, **When** the admin views the product list, **Then** both available and unavailable products appear, allowing filter/status testing.

---

### User Story 3 - Customer Browses a Populated Menu (Priority: P3)

A customer (or developer acting as one) visits the public menu page and sees a realistic, fully populated restaurant menu organised by category — making the customer-facing UI development and demonstration possible from day one.

**Why this priority**: The customer menu view is the primary public-facing feature and must look realistic for stakeholder demos and front-end development.

**Independent Test**: Visit `/menu` as a guest (or as `customer@restaurant.test`) and confirm that all categories and their products are visible with correct details and images.

**Acceptance Scenarios**:

1. **Given** the database is seeded, **When** a visitor opens the menu page, **Then** all active categories are shown, each with their associated available products.
2. **Given** the database is seeded, **When** a visitor views a product listing, **Then** the product name, description, price, and image are all displayed correctly.

---

### Edge Cases

- What happens when the seeder is run without running migrations first? The seeder must fail with a clear error rather than silently producing corrupted data.
- What if a seeder image file is missing from the assets directory? The seeder must fall back to a placeholder image rather than throwing an unhandled exception.
- What if a role already exists (partial seed state)? The seeder must handle duplicate-safe inserts (e.g., `firstOrCreate`) to avoid unique-constraint violations.
- What happens if the seeder is run in a production environment? The seeder should be safe to re-run and must not delete non-seeded production data unless using `migrate:fresh`.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: System MUST provide individual seeders for each entity: Roles & Permissions, Users, Categories, and Products — callable independently or as a group.
- **FR-002**: System MUST provide a `DatabaseSeeder` that wires all Phase 3 seeders in foreign-key-safe order (Roles → Users → Categories → Products).
- **FR-003**: The Phase 3 `DatabaseSeeder` MUST invoke the existing Phase 1 `RolePermissionSeeder` to ensure roles and permissions are present; Phase 3 introduces no new roles or permissions of its own.
- **FR-004**: System MUST seed one demo user per role with fixed, documented credentials usable for login and demonstration.
- **FR-005**: System MUST seed at least five menu categories (e.g., Appetisers, Mains, Burgers & Sandwiches, Desserts, Beverages) with names, slugs, and category images.
- **FR-006**: System MUST seed at least 20 products distributed across the seeded categories, each with: name, slug, description, price, preparation time, availability status, and an image.
- **FR-007**: System MUST include a mix of available and unavailable products to enable filter and status testing.
- **FR-008**: System MUST use `firstOrCreate` for all seeder insertions — if a record already exists it is left unchanged, preserving any edits made via the UI; records are only created when absent.
- **FR-009**: System MUST store seeder image assets under `database/seeders/assets/` and copy them into `public/images/categories/` and `public/images/products/` during seeding — no storage symlink or `storage:link` step is required.
- **FR-010**: System MUST fall back to placeholder images for any product or category whose seeder asset file is missing, rather than throwing an unhandled exception.
- **FR-011**: System MUST support a clean full reset via `php artisan migrate:fresh --seed` that produces a consistent, predictable dataset every time.
- **FR-012**: System MUST document demo user credentials (role, email, password) in the project README so team members and demo participants can log in without assistance.
- **FR-013**: Seeders for future modules (Addresses, Orders, Coupons, Reviews) MUST be scaffolded as empty stubs, clearly commented as "add after Module N", so they can be filled in later without restructuring `DatabaseSeeder`.

### Key Entities

- **Role**: Named permission group (admin, kitchen, delivery, customer) with associated permissions controlling what actions each user type may perform.
- **User**: A demo account tied to a single role, identified by a fixed email and password, used for login and testing role-based access.
- **Category**: A top-level menu grouping with a name, URL-friendly slug, an image, and an active/inactive flag.
- **Product**: A menu item belonging to a category, described by name, slug, description, price, preparation time, availability status, and an image.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Running `php artisan migrate:fresh --seed` on a clean environment completes without errors and takes under 60 seconds on a standard development machine.
- **SC-002**: After seeding, all four demo users can log in successfully using their documented credentials.
- **SC-003**: After seeding, the admin category list shows at least 5 categories and the admin product list shows at least 20 products.
- **SC-004**: After seeding, the public menu page displays a non-empty, categorised product list without any broken image errors.
- **SC-005**: Re-running the seeders (without `migrate:fresh`) produces no duplicate-record errors and leaves the dataset in a consistent state.
- **SC-006**: Any developer can onboard to the project and reach a fully functional demo state by following the README seeding instructions alone, with no manual data entry required.

## Clarifications

### Session 2026-05-25

- Q: When seeders re-run without `migrate:fresh` and a record already exists, should it be updated or left unchanged? → A: Use `firstOrCreate` — skip and preserve existing data; never overwrite admin edits.
- Q: Should Phase 3 define and seed its own role permissions, or re-use the existing Phase 1 `RolePermissionSeeder`? → A: Re-use Phase 1 `RolePermissionSeeder` as-is; Phase 3 adds no new roles or permissions.
- Q: How should seeder image assets be made publicly accessible — copy to `public/images/`, or use Laravel storage with a symlink? → A: Copy directly into `public/images/categories/` and `public/images/products/`; no symlink needed.

## Assumptions

- Phase 1 (authentication, roles, permissions) and Phase 2 (categories & products CRUD with migrations) are fully complete before Phase 3 seeders are run.
- No automated tests are included in this phase; seeder correctness is verified by manual inspection of the admin UI and database.
- Seeder image assets are committed to the repository as static files; no external image hosting or download step is required at seed time.
- Demo user passwords are stored as plain-text defaults (`password`) for development convenience and are never intended for production use.
- The `Salads` category from the PLAN.md is omitted in favour of `Mains` to keep the initial category count at five; this can be adjusted before planning.
- Future-phase seeders (Addresses, Orders, Coupons, Reviews) are out of scope for this phase and will only be stubbed.
