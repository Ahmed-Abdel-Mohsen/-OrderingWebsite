# Research: Data Seeding & Content Population

**Branch**: `003-data-seeding` | **Phase**: 0 | **Date**: 2026-05-25

All open questions were resolved via the spec clarification session (2026-05-25) and codebase inspection.
No NEEDS CLARIFICATION items remain.

---

## Decision 1: Idempotent Seeder Strategy — `firstOrCreate` vs `updateOrCreate`

**Decision**: Use `firstOrCreate` (match on slug, insert on absence; leave existing records unchanged).

**Rationale**: The spec requires that re-running seeders "never overwrite admin edits" (FR-008, spec clarification). `updateOrCreate` would silently reset an admin's `is_active`, `image_path`, or price changes back to seeded defaults on every re-run. `firstOrCreate` skips existing records entirely, preserving any UI edits.

**Alternatives considered**:
- `updateOrCreate` — simpler but violates FR-008; discarded.
- `insert` with try/catch on duplicate-key exception — verbose, database-specific; discarded.

**Codebase gap**: `CategorySeeder` and `ProductSeeder` currently use `updateOrCreate`; must be changed to `firstOrCreate`.

---

## Decision 2: Image Destination — `public/images/` Direct Copy vs Storage Disk

**Decision**: Copy image assets directly to `public/images/categories/` and `public/images/products/` using `File::copy()` / `File::ensureDirectoryExists()` (no Laravel storage disk, no symlink).

**Rationale**: FR-009 is explicit: "copy them into `public/images/categories/` and `public/images/products/` during seeding — no storage symlink or `storage:link` step is required." The current `MenuImageHelper` implementation uses `Storage::disk('public')` which writes to `storage/app/public/` and requires `php artisan storage:link` to be publicly accessible. This violates the spec.

**Impact on models**: After the fix, `Category` and `Product` models must derive image URLs via `asset($this->image_path)` instead of `Storage::disk('public')->url($this->image_path)`. The `image_path` column stores a path relative to the `public/` directory (e.g., `images/categories/appetisers.jpg`).

**Alternatives considered**:
- Add a custom `images` filesystem disk pointing to `public_path()` — works but adds config complexity; discarded.
- Keep `Storage::disk('public')` and run `storage:link` as a setup step — violates spec; discarded.

---

## Decision 3: Demo User Credentials Domain

**Decision**: Use `@demo.com` domain (e.g., `admin@demo.com`) as already seeded; document in README.

**Rationale**: The spec acceptance scenario used `@restaurant.test` as an *example* (`e.g.,`), not a mandate. The existing DemoUserSeeder already seeds `admin@demo.com` / `kitchen@demo.com` / etc. with password `password`. Changing now would break any environments already seeded. The critical requirement is FR-012: credentials must be documented in README. The domain is immaterial.

**Alternatives considered**: Change to `@restaurant.test` — unnecessary churn; discarded.

---

## Decision 4: Future-Phase Stubs in DatabaseSeeder

**Decision**: Add four commented stub entries in `DatabaseSeeder` (after the Phase 3 seeders) for: `AddressSeeder`, `OrderSeeder`, `CouponSeeder`, `ReviewSeeder`. Stub seeder class files are created under `database/seeders/` as empty `Seeder` subclasses with a prominent comment.

**Rationale**: FR-013 requires that "seeders for future modules MUST be scaffolded as empty stubs, clearly commented as 'add after Module N'." Without stubs, future developers must locate and restructure `DatabaseSeeder`. With stubs, they only need to fill in the `run()` body.

**Alternatives considered**: Leave `DatabaseSeeder` pristine and add stubs later — violates FR-013; discarded.

---

## Decision 5: No Automated Tests

**Decision**: No PHPUnit tests, feature tests, or seeders tests are created for this phase.

**Rationale**: Constitution v1.1.0 explicitly removed the automated testing mandate. Manual verification via the admin UI and `migrate:fresh --seed` run is the accepted quality gate. Spec assumption: "No automated tests are included in this phase."

---

## Resolution Summary

| # | Question | Answer |
|---|----------|--------|
| 1 | `firstOrCreate` vs `updateOrCreate`? | `firstOrCreate` (never overwrite UI edits) |
| 2 | Images to `public/images/` or `storage/`? | `public/images/` direct copy, no symlink |
| 3 | Demo email domain? | `@demo.com` as seeded; document in README |
| 4 | Future-phase stubs required? | Yes — 4 stub seeders + commented DatabaseSeeder entries |
| 5 | Automated tests? | None (constitution v1.1.0) |
