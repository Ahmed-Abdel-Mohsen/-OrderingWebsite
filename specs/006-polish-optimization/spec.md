# Feature Specification: Polish & Optimization

**Feature Branch**: `006-polish-optimization`

**Created**: 2026-05-25

**Status**: Draft

**Input**: User description: "phase 6 in PLAN.md — Polish & Optimization (no tests)"

## User Scenarios

### User Story 1 - Admin Views Business Analytics (Priority: P1)

A restaurant admin opens the admin dashboard and sees at-a-glance business metrics: daily sales, monthly revenue, count of active (in-progress) orders, top-selling products, and total registered customers. They can filter key metrics by date range to understand trends and make operational decisions.

**Why this priority**: The admin dashboard is the command centre for restaurant owners. Without aggregated analytics, admins cannot assess performance or identify popular products without manually reviewing individual orders.

**Acceptance Scenarios**:

1. **Given** an admin opens the dashboard, **When** the page loads, **Then** they see widgets for daily sales, monthly revenue, active orders count, top-selling products, and customer count.
2. **Given** orders and sales exist in the system, **When** the admin views daily sales, **Then** the figure reflects the total revenue from orders placed today.
3. **Given** orders exist across multiple months, **When** the admin views monthly revenue, **Then** the figure reflects the total revenue for the current calendar month.
4. **Given** orders are in various statuses, **When** the admin views active orders, **Then** the count includes only orders that are not yet delivered or cancelled.
5. **Given** products have been ordered multiple times, **When** the admin views top-selling products, **Then** products are ranked by total quantity sold with name and units sold shown.
6. **Given** the admin selects a date range filter, **When** they apply it, **Then** revenue and order metrics update to reflect only orders within that range.

---

### User Story 2 - Admin Accesses Reports (Priority: P2)

An admin navigates to dedicated reporting pages to explore revenue trends over time, order volume patterns, customer activity, and individual product performance. Reports help the admin understand growth, peak periods, and underperforming menu items.

**Why this priority**: Detailed reports extend the dashboard with deeper insights needed for menu planning, staffing, and marketing decisions.

**Acceptance Scenarios**:

1. **Given** an admin opens the revenue report, **When** they view it, **Then** they see revenue broken down by day, week, or month over a selectable period.
2. **Given** an admin opens the order trends report, **When** they view it, **Then** they see order counts over time with the ability to compare periods.
3. **Given** an admin opens the customer insights report, **When** they view it, **Then** they see metrics such as total customers, new customers in the selected period, and repeat order rate.
4. **Given** an admin opens the product performance report, **When** they view it, **Then** they see each product's total orders, revenue generated, and average rating (if reviews exist).
5. **Given** an admin applies a date range to any report, **When** the filter is applied, **Then** all report data reflects only the selected period.

---

### User Story 3 - Admin Manages Coupons (Priority: P3)

An admin creates, edits, and deactivates discount coupons from a dedicated coupons management area. Each coupon has a unique code, discount type (percentage or fixed amount), value, optional expiry date, and optional usage limit. Customers can apply these coupons at checkout (already supported in Phase 4); this story covers the admin side of coupon lifecycle management.

**Why this priority**: Checkout already accepts coupon codes, but admins need full control to create promotional campaigns, set limits, and retire expired codes without developer intervention.

**Acceptance Scenarios**:

1. **Given** an admin opens the coupons list, **When** the page loads, **Then** all coupons are shown with code, discount type, value, expiry, usage count, and active status.
2. **Given** an admin creates a new percentage coupon, **When** they save it with a code, value, and optional expiry, **Then** the coupon is available for customers to apply at checkout.
3. **Given** an admin creates a fixed-amount coupon, **When** they save it, **Then** customers applying the code receive the fixed discount off their order total at checkout.
4. **Given** a coupon has reached its usage limit, **When** a customer tries to apply it at checkout, **Then** the system rejects it with a clear message.
5. **Given** an admin deactivates or deletes a coupon, **When** a customer tries to apply it, **Then** the system rejects it.
6. **Given** an admin edits a coupon's value or expiry, **When** they save changes, **Then** the updated rules apply to future checkout attempts only; past orders retain their original discount.

---

### User Story 4 - Admin Manages Users (Priority: P4)

An admin views all registered users, filters by role, and can assign or change roles (customer, admin, kitchen staff, delivery staff). This enables onboarding new staff and correcting role assignments without database access.

**Why this priority**: User management supports day-to-day restaurant operations — hiring kitchen and delivery staff and ensuring customers retain appropriate access.

**Acceptance Scenarios**:

1. **Given** an admin opens the users list, **When** the page loads, **Then** all users are shown with name, email, role, and registration date.
2. **Given** users exist with different roles, **When** the admin filters by role, **Then** only users with that role are shown.
3. **Given** an admin selects a user, **When** they change the user's role and save, **Then** the user gains access appropriate to the new role on next login.
4. **Given** an admin views a user detail, **When** they review it, **Then** they see the user's profile information, current role, and order count (for customers).

---

### User Story 5 - Customers and Staff Receive Order Notifications (Priority: P5)

When an order's status changes at key milestones, relevant parties are notified. Customers receive email and in-app notifications when their order is confirmed, out for delivery, and delivered. Kitchen and delivery staff receive in-app notifications when new work is assigned to them. Notifications reduce the need to manually refresh dashboards.

**Why this priority**: Notifications keep all parties informed proactively, improving satisfaction and reducing missed orders, but depend on the order workflow from Phase 5 being operational.

**Acceptance Scenarios**:

1. **Given** an admin confirms a customer's order, **When** the status changes to confirmed, **Then** the customer receives an email notification and an in-app notification.
2. **Given** a delivery staff member marks an order as out for delivery, **When** the status changes, **Then** the customer receives an email and in-app notification.
3. **Given** an order is marked delivered, **When** the status changes, **Then** the customer receives a delivery confirmation notification.
4. **Given** an admin assigns an order to a delivery staff member, **When** the assignment is saved, **Then** the delivery staff member receives an in-app notification.
5. **Given** a new confirmed order enters the kitchen queue, **When** it appears, **Then** kitchen staff receive an in-app notification (or see a visible alert on their dashboard).
6. **Given** a logged-in user has unread notifications, **When** they view the notification area, **Then** they see a list of recent notifications with timestamps and can mark them as read.
7. **Given** a notification fails to send (e.g., invalid email), **When** the failure occurs, **Then** the order status change still succeeds and the failure is logged for admin review without blocking the workflow.

---

### User Story 6 - Customers Leave Product Reviews (Priority: P6)

A customer who has received a delivered order can leave a star rating (1–5) and optional written comment on products they ordered. Product detail pages display the average rating and recent reviews. Admins can moderate reviews by hiding inappropriate content.

**Why this priority**: Reviews build trust and help other customers choose menu items, but require completed orders and are lower priority than operational features.

**Acceptance Scenarios**:

1. **Given** a customer has a delivered order containing a product, **When** they submit a rating and optional comment for that product, **Then** the review is saved and associated with the customer and product.
2. **Given** a customer tries to review a product they have not ordered, **When** they attempt to submit, **Then** the system rejects the review.
3. **Given** a customer has already reviewed a product from a delivered order, **When** they try to submit another review for the same product, **Then** the system either updates their existing review or rejects the duplicate (one review per customer per product).
4. **Given** reviews exist for a product, **When** any user views the product detail page, **Then** they see the average star rating and a list of visible reviews with rating, comment, and date.
5. **Given** an admin views the reviews moderation list, **When** they hide a review, **Then** it no longer appears on the product detail page but remains in admin records.
6. **Given** a customer submits a review with only a star rating and no comment, **When** it is saved, **Then** the rating contributes to the product average.

---

### User Story 7 - System Performs Reliably Under Load (Priority: P7)

Background work (such as sending notifications) is processed asynchronously so that user-facing actions remain fast. Frequently accessed data (such as menu listings and dashboard aggregates) is cached and refreshed appropriately, so pages load quickly even as order volume grows.

**Why this priority**: Queues and caching are infrastructure improvements that enhance reliability and performance but do not deliver standalone user-facing features on their own.

**Acceptance Scenarios**:

1. **Given** an order status change triggers a notification, **When** the status is saved, **Then** the user sees the status update immediately without waiting for the notification to be sent.
2. **Given** multiple notifications are queued, **When** the queue worker processes them, **Then** each notification is delivered in order without blocking other system operations.
3. **Given** a customer browses the menu, **When** the page loads, **Then** product and category data is served from cache when available, with cache invalidated when an admin updates menu items.
4. **Given** an admin opens the dashboard, **When** aggregate metrics are requested, **Then** cached summary data is used where appropriate and refreshed within a reasonable interval (e.g., every few minutes) to balance accuracy and speed.
5. **Given** the queue worker is temporarily unavailable, **When** notifications are triggered, **Then** they are queued for later delivery rather than lost, and the order workflow is not blocked.

---

### Edge Cases

- What happens when an admin creates a coupon code that duplicates an existing active code?
- How does the system handle a percentage coupon that would discount more than the order subtotal?
- What happens when a customer tries to review a product from an order that was later cancelled?
- How does the dashboard behave when there are no orders yet (empty state)?
- What happens when an admin removes a user's admin role — can at least one admin always remain?
- How are notifications handled for guest checkout users (if applicable) vs. registered customers?
- What happens when cached dashboard data is stale and a large order is just placed?
- How does the system handle review submissions with profanity or empty comments with only whitespace?

## Requirements *(mandatory)*

### Functional Requirements

#### Admin Dashboard & Analytics

- **FR-001**: System MUST provide an admin dashboard displaying daily sales, monthly revenue, active orders count, top-selling products, and total customer count.
- **FR-002**: System MUST allow admins to filter dashboard metrics by date range.
- **FR-003**: System MUST rank top-selling products by total quantity sold within the selected period.
- **FR-004**: System MUST count active orders as those not in "delivered" or "cancelled" status.
- **FR-005**: System MUST provide dedicated reporting pages for revenue trends, order volume trends, customer insights, and product performance.
- **FR-006**: System MUST allow admins to filter all reports by selectable date ranges.

#### Coupon Management

- **FR-007**: System MUST allow admins to create coupons with a unique code, discount type (percentage or fixed), value, optional expiry date, and optional usage limit.
- **FR-008**: System MUST allow admins to edit, deactivate, and delete coupons.
- **FR-009**: System MUST display coupon usage count and active status in the admin coupons list.
- **FR-010**: System MUST enforce coupon validation at checkout (Phase 4) using admin-managed coupon rules, rejecting expired, inactive, exhausted, or invalid codes.
- **FR-011**: System MUST prevent percentage discounts from reducing an order total below zero.

#### User Management

- **FR-012**: System MUST allow admins to view a list of all registered users with name, email, role, and registration date.
- **FR-013**: System MUST allow admins to filter users by role.
- **FR-014**: System MUST allow admins to assign or change a user's role among: customer, admin, kitchen staff, and delivery staff.
- **FR-015**: System MUST prevent removal of the last remaining admin account.

#### Notifications

- **FR-016**: System MUST send email notifications to customers when their order status changes to confirmed, out for delivery, and delivered.
- **FR-017**: System MUST provide in-app notifications for customers, kitchen staff, and delivery staff for relevant order events.
- **FR-018**: System MUST allow logged-in users to view a list of their notifications and mark them as read.
- **FR-019**: System MUST process notification delivery asynchronously so that order status changes are not blocked by email delivery.
- **FR-020**: System MUST log notification delivery failures without rolling back the triggering status change.

#### Reviews & Ratings

- **FR-021**: System MUST allow customers to submit a star rating (1–5) and optional comment for products from their delivered orders.
- **FR-022**: System MUST restrict review submission to customers who have received the product in a delivered order.
- **FR-023**: System MUST display average star rating and visible reviews on product detail pages.
- **FR-024**: System MUST allow admins to view all reviews and hide inappropriate reviews from public display.
- **FR-025**: System MUST enforce one review per customer per product (update or reject duplicates).

#### Performance & Infrastructure

- **FR-026**: System MUST queue background jobs (starting with notifications) for asynchronous processing.
- **FR-027**: System MUST cache frequently accessed read-heavy data (menu listings, dashboard aggregates) with appropriate invalidation when underlying data changes.
- **FR-028**: System MUST retain queued jobs for retry when the queue worker is temporarily unavailable.

### Key Entities *(include if feature involves data)*

- **Coupon**: A discount code with type (percentage or fixed), value, optional expiry, optional usage limit, active status, and usage count; created and managed by admins, applied by customers at checkout.
- **Review**: A customer's rating (1–5 stars) and optional comment on a product; linked to customer and product; may be hidden by admin moderation.
- **Notification**: An in-app message to a user about an order or system event; has content, timestamp, and read/unread status.
- **Notification (Email)**: An outbound email triggered by order status changes; not persisted as a browsable entity but delivery failures are logged.
- **Dashboard Metric**: Aggregated computed values (sales, revenue, counts, rankings) derived from orders, products, and users over a time period.
- **User (Role Assignment)**: An existing user account whose role can be changed by an admin to control access to admin, kitchen, delivery, or customer areas.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Admin can view all five dashboard widgets and understand current business performance within 10 seconds of opening the dashboard.
- **SC-002**: Admin can create a new coupon and have it accepted at checkout within 2 minutes.
- **SC-003**: Customers receive order status email notifications within 5 minutes of the status change under normal operating conditions.
- **SC-004**: In-app notifications appear in the user's notification list immediately after the triggering event.
- **SC-005**: Customers can submit a product review in under 1 minute from their order history.
- **SC-006**: Product detail pages display accurate average ratings reflecting all visible (non-hidden) reviews.
- **SC-007**: Order status changes complete for the user within 3 seconds regardless of notification queue state.
- **SC-008**: Menu and dashboard pages load within 3 seconds under normal load when caching is active.
- **SC-009**: Admin can locate and change a user's role within 30 seconds from the users list.
- **SC-010**: Reports reflect accurate aggregated data matching the underlying order records for any selected date range.

## Assumptions

- No automated tests will be written for this feature (per user instruction).
- Phase 1 (authentication & roles), Phase 2 (menu & products), Phase 3 (data seeding), Phase 4 (cart & checkout), and Phase 5 (order management) are complete and functioning.
- Coupon application logic at checkout exists from Phase 4; this phase adds admin coupon CRUD and ensures validation rules are fully enforced.
- Cash on Delivery is the only payment method; payment-related notifications are out of scope.
- Real-time push notifications (WebSockets, live polling) are out of scope; in-app notifications are stored and visible on page load or manual refresh. Real-time delivery belongs to Phase 7.
- CSV/PDF export of reports is out of scope for this phase ("export CSV later" in PLAN.md).
- Review moderation is limited to hide/show; editing review content or automated profanity filtering is out of scope.
- Restaurant-wide rating (separate from per-product ratings) is out of scope; only product-level reviews are included.
- Caching strategy uses application-level cache with reasonable TTL; distributed cache infrastructure (Redis) is optional and not required.
- A single queue worker processing notifications is sufficient for demo and development scale.
- Email delivery uses a configured mail service; email template branding customization is minimal.
- Admin dashboard and reports use data from existing orders, products, and users — no external analytics integrations.
- Customer self-service account deletion and admin user creation (new account registration by admin) are out of scope; admins manage roles for existing registered users only.
- Latitude/longitude on addresses remain unused; geo-based analytics are out of scope.
