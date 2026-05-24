# Feature Specification: Menu & Products

**Feature Branch**: `002-menu-products`

**Created**: 2026-05-25

**Status**: Draft

**Input**: User description: "phase 2 in PLAN.md — Menu & Products"

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Admin Manages Categories (Priority: P1)

A restaurant admin needs to organise the menu into logical groupings so customers can navigate dishes easily. The admin accesses the admin panel, creates categories such as "Burgers & Sandwiches" or "Desserts", edits their names and images, toggles visibility, and removes categories that are no longer needed.

**Why this priority**: Categories are the structural backbone of the menu. Without them, products cannot be organised or displayed meaningfully to customers.

**Independent Test**: Can be fully tested by logging in as an admin, creating a category, verifying it appears in the category list, editing it, toggling its active state, and deleting it.

**Acceptance Scenarios**:

1. **Given** an admin is logged in, **When** they submit a new category form with a name and optional image, **Then** the category appears in the category list and is available to attach products to.
2. **Given** an existing category, **When** the admin edits its name or image and saves, **Then** the updated details are reflected everywhere the category appears.
3. **Given** an existing active category, **When** the admin toggles it inactive, **Then** the category and all its products are hidden from the public menu.
4. **Given** an existing category with no products, **When** the admin deletes it, **Then** it is permanently removed.
5. **Given** an existing category that still has products attached, **When** the admin attempts to delete it, **Then** the system prevents deletion and shows a clear explanation.

---

### User Story 2 - Admin Manages Products (Priority: P1)

A restaurant admin adds dishes to the menu by creating products under the appropriate category, uploading a photo, setting the price and preparation time, writing a description, and marking whether the item is currently available. The admin can also update or remove products at any time.

**Why this priority**: Products are the core content of the ordering platform. Every other feature (cart, orders, kitchen) depends on products existing.

**Independent Test**: Can be fully tested by logging in as an admin, creating a product under an existing category, verifying it appears in the product list with all entered details, editing it, and deleting it.

**Acceptance Scenarios**:

1. **Given** at least one category exists, **When** an admin fills in the product form (name, description, price, preparation time, category, availability) and submits, **Then** the product is saved and visible in the admin product list.
2. **Given** a product form submission with a missing required field (name or price or category), **When** the admin submits, **Then** validation errors are shown and the product is not saved.
3. **Given** an existing product, **When** the admin uploads an image file, **Then** the image is stored and displayed on the product card and detail page.
4. **Given** an existing available product, **When** the admin marks it unavailable, **Then** it is immediately hidden from customers and shown as unavailable in the admin list.
5. **Given** an existing product, **When** the admin deletes it, **Then** the product is permanently removed from the menu.

---

### User Story 3 - Customer Browses the Menu (Priority: P2)

A customer visits the menu page and sees all available products grouped by category. They can scroll through categories, filter by category, and search for a specific dish by name. Out-of-stock items are either hidden or clearly marked unavailable.

**Why this priority**: The menu listing is the main customer-facing page and the entry point to the ordering flow. It must work before cart or checkout can be used.

**Independent Test**: Can be fully tested with a populated database by visiting the public menu page, browsing categories, using the search field, and verifying only available products appear.

**Acceptance Scenarios**:

1. **Given** the menu page is open, **When** it loads, **Then** all active categories with their available products are displayed in a clear, browsable layout.
2. **Given** the menu page is open, **When** a customer clicks a category tab or filter, **Then** only products belonging to that category are shown.
3. **Given** the menu page is open, **When** a customer types a dish name into the search field, **Then** only products whose name or description matches the query are shown.
4. **Given** a product marked unavailable by the admin, **When** a customer views the menu, **Then** that product does not appear in the listing.
5. **Given** a category marked inactive by the admin, **When** a customer views the menu, **Then** that category and all its products are absent from the public menu.

---

### User Story 4 - Customer Views Product Details (Priority: P2)

A customer taps or clicks a product card on the menu and is taken to a dedicated detail page showing the full description, price, preparation time, category, and a larger photo. An "Add to Cart" action is accessible from this page.

**Why this priority**: The detail page provides the information a customer needs to make a purchase decision and is the natural gateway to adding an item to the cart.

**Independent Test**: Can be fully tested by clicking any product on the menu and confirming all product attributes render correctly on the detail page.

**Acceptance Scenarios**:

1. **Given** a customer taps a product card, **When** the detail page loads, **Then** it shows the product name, description, price, preparation time, category name, and main image.
2. **Given** a customer visits a product detail URL directly, **When** the product is unavailable, **Then** the page shows an appropriate "not available" message rather than allowing an order action.
3. **Given** a customer visits an invalid or deleted product URL, **When** the page loads, **Then** a friendly not-found message is displayed.

---

### Edge Cases

- What happens when a product has no image uploaded? — a placeholder image is shown.
- What happens when the search query matches nothing? — an empty-state message is shown instead of a blank page.
- What happens when an admin tries to create two categories with the same name? — the system prevents duplicate names and shows a validation error.
- What happens when an image file exceeds the maximum upload size? — the admin receives a clear error message and the product is not saved with a broken image reference.
- What happens when a category is deactivated while a customer has the menu page open? — on next page load the category disappears; in-flight sessions are not affected.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: Admins MUST be able to create, view, edit, and delete menu categories.
- **FR-002**: Each category MUST have a name, an optional image, and an active/inactive toggle.
- **FR-003**: The system MUST prevent deletion of a category that has one or more products attached to it.
- **FR-004**: Category names MUST be unique across the system.
- **FR-005**: Admins MUST be able to create, view, edit, and delete products.
- **FR-006**: Each product MUST belong to exactly one category.
- **FR-007**: Each product MUST have a name, price, and availability status as required fields; description, preparation time, and image are optional.
- **FR-008**: Admins MUST be able to upload a single image per product.
- **FR-009**: Admins MUST be able to toggle product availability without deleting the product.
- **FR-010**: The public menu page MUST display only active categories and available products.
- **FR-011**: Customers MUST be able to filter the menu by category.
- **FR-012**: Customers MUST be able to search products by name or description.
- **FR-013**: A product detail page MUST exist for every product and show all its attributes.
- **FR-014**: Accessing a detail page for an unavailable or deleted product MUST display an appropriate message rather than cause an application error.
- **FR-015**: Only users with the Admin role MAY access the category and product management pages.

### Key Entities *(include if feature involves data)*

- **Category**: Represents a logical grouping of menu items (e.g., "Burgers", "Desserts"). Has a name, URL-friendly slug, optional image, and an active/inactive state. A category can contain many products.
- **Product**: Represents a single dish or item available for ordering. Has a name, URL-friendly slug, description, price, preparation time, availability flag, and optional image. Always belongs to one category.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: An admin can create a new category and have it appear on the public menu within 3 seconds of saving.
- **SC-002**: An admin can create a new product with an image upload in under 2 minutes.
- **SC-003**: Toggling a product's availability is reflected on the public menu within 5 seconds without a full page rebuild.
- **SC-004**: A customer can locate any product using the search field in under 30 seconds on a fully populated menu of 50+ items.
- **SC-005**: The menu listing page renders with full content in under 3 seconds on a standard connection.
- **SC-006**: 100% of admin CRUD operations display a clear success or error message to the user.

## Assumptions

- Phase 1 (authentication, roles, layouts) is fully complete and working before this phase begins.
- Only the Admin role can create, edit, or delete categories and products; all other roles have read-only or no access.
- Image storage uses the local filesystem for this phase; a CDN or cloud storage migration is out of scope.
- Each product has exactly one image; multi-image galleries are out of scope for this phase.
- Product prices are stored in a single currency; multi-currency support is out of scope.
- Slug generation is automatic from the name and does not require manual input by the admin.
- No automated tests will be written for this phase as explicitly requested.
- The cart and checkout modules (Phase 4) will consume the product data produced in this phase; the "Add to Cart" button on the detail page is a UI placeholder for now.
