# Feature Specification: Advanced Features

**Feature Branch**: `007-advanced-features`

**Created**: 2026-05-25

**Status**: Draft

**Input**: User description: "phase 7 in PLAN.md — Advanced Features (no tests)"

## User Scenarios

### User Story 1 - Customer Pays Online at Checkout (Priority: P1)

A customer placing an order can choose between cash on delivery and online card payment. When they select online payment, they are guided through a secure payment flow, and the order is only confirmed once payment succeeds. If payment fails or is abandoned, the order is not placed and the customer sees a clear message with the option to retry or switch to cash on delivery.

**Why this priority**: Online payment unlocks revenue beyond cash-only orders and is a core expectation for a production ordering platform. It extends the existing checkout flow from Phase 4.

**Acceptance Scenarios**:

1. **Given** a customer is on the checkout page, **When** they view payment options, **Then** they can choose cash on delivery or online card payment.
2. **Given** a customer selects online payment and submits checkout, **When** payment succeeds, **Then** the order is created with a paid status and the customer sees an order confirmation.
3. **Given** a customer selects online payment, **When** payment fails or is declined, **Then** no order is created (or a pending payment order is clearly marked unpaid) and the customer sees a helpful error with retry options.
4. **Given** a customer selects cash on delivery, **When** they complete checkout, **Then** the order is placed as today with payment method recorded as cash on delivery — no online payment step is required.
5. **Given** an admin views an order paid online, **When** they open order details, **Then** they see the payment method, payment status, and a reference to the payment transaction.
6. **Given** the payment provider sends an asynchronous confirmation (webhook), **When** the system receives it, **Then** the order payment status is updated to match the provider's outcome without requiring manual admin action.

---

### User Story 2 - Customer Tracks Order Status in Real Time (Priority: P2)

A logged-in customer viewing an active order sees status changes appear automatically — without manually refreshing the page — as the restaurant progresses the order through confirmed, preparing, ready, out for delivery, and delivered. A visible timeline updates in near real time so the customer knows when to expect their food.

**Why this priority**: Real-time tracking directly improves customer satisfaction and reduces support inquiries. It builds on the order timeline from Phase 5.

**Acceptance Scenarios**:

1. **Given** a customer has an active (non-delivered, non-cancelled) order open, **When** kitchen or delivery staff update the order status, **Then** the customer sees the new status on their order page within a few seconds without refreshing.
2. **Given** an order progresses through multiple statuses, **When** each change occurs, **Then** the timeline adds a new entry with the status label and timestamp in chronological order.
3. **Given** an order is delivered or cancelled, **When** the final status is reached, **Then** the live connection stops and the page shows the completed state.
4. **Given** the customer's connection is temporarily interrupted, **When** they reconnect or refresh, **Then** they see the current accurate status and full timeline history.

---

### User Story 3 - Kitchen and Delivery Staff See Live Queue Updates (Priority: P3)

Kitchen staff and delivery staff dashboards update automatically when new work arrives or when colleagues change order statuses. New confirmed orders appear in the kitchen queue without a manual refresh. Delivery staff see newly assigned orders and status changes from colleagues in near real time.

**Why this priority**: Live operational dashboards reduce missed orders and coordination delays between kitchen and delivery teams. This replaces the manual or periodic refresh approach from Phase 5.

**Acceptance Scenarios**:

1. **Given** a kitchen staff member has the kitchen dashboard open, **When** an admin confirms a new order, **Then** the order appears in the kitchen queue within a few seconds without refreshing.
2. **Given** a kitchen staff member marks an order as ready for delivery, **When** the status change is saved, **Then** the order is removed from the kitchen active queue on all open kitchen dashboards within a few seconds.
3. **Given** a delivery staff member has their dashboard open, **When** an admin assigns them an order, **Then** the order appears in their queue within a few seconds.
4. **Given** multiple staff members have the same dashboard open, **When** one person updates an order status, **Then** all other open dashboards reflect the change consistently.
5. **Given** the real-time connection is unavailable, **When** a staff member refreshes the page, **Then** they still see accurate current data (live updates degrade gracefully to manual refresh).

---

### User Story 4 - Mobile Client Uses Versioned REST API (Priority: P4)

A mobile application (or any external client) can authenticate, browse the menu, manage a cart, place orders, and view order history through a documented, versioned REST API. All responses use a consistent JSON format with appropriate error messages, pagination for lists, and token-based authentication so the mobile client does not rely on browser sessions.

**Why this priority**: A mobile-ready API opens the platform to native apps and third-party integrations. It reuses existing business logic from Phases 2–5 while exposing it through a stable, versioned contract.

**Acceptance Scenarios**:

1. **Given** a registered customer, **When** they authenticate via the API with valid credentials, **Then** they receive a token usable for subsequent authenticated requests.
2. **Given** an authenticated mobile client, **When** they request the product/menu list, **Then** they receive paginated JSON with product name, description, price, availability, category, and image URL.
3. **Given** an authenticated mobile client, **When** they add, update, or remove cart items via the API, **Then** the cart state and totals match what the web cart would show for the same user.
4. **Given** an authenticated mobile client with items in cart and a saved address, **When** they submit checkout via the API, **Then** an order is created with the same validation rules as web checkout (including coupon support).
5. **Given** an authenticated mobile client, **When** they request their order history or a single order detail, **Then** they receive JSON including status, items, totals, and timeline entries.
6. **Given** an authenticated mobile client, **When** they request their profile and saved addresses, **Then** they can view and manage addresses consistent with the web profile.
7. **Given** any API request to a versioned endpoint, **When** the client includes the version prefix (e.g., v1), **Then** the response follows the v1 contract; breaking changes in future releases use a new version prefix without disrupting existing clients.

---

### User Story 5 - Users Receive Live In-App Notifications (Priority: P5)

Building on the notification system from Phase 6, users now receive new in-app notifications in near real time when relevant events occur (order confirmed, assigned, out for delivery, delivered). The notification indicator updates without requiring a page refresh.

**Why this priority**: Live notifications complement real-time order tracking and staff dashboards. They enhance Phase 6's stored notifications but are lower priority than payment and core API capabilities.

**Acceptance Scenarios**:

1. **Given** a logged-in customer has the site open, **When** their order status changes to confirmed, **Then** their notification indicator updates within a few seconds and the new notification appears in their notification list.
2. **Given** a delivery staff member has the site open, **When** an order is assigned to them, **Then** they receive a live in-app notification without refreshing.
3. **Given** a user receives a live notification, **When** they click it, **Then** they are taken to the relevant order or page and the notification is marked as read.
4. **Given** the live connection fails, **When** the user navigates to their notifications page, **Then** all notifications (including any missed during downtime) are still visible from stored records.

---

### Edge Cases

- What happens when a customer initiates online payment but closes the browser before completing it?
- How does the system handle duplicate webhook deliveries from the payment provider?
- What happens when a payment succeeds at the provider but the webhook arrives before the customer returns to the confirmation page?
- How does the API respond when an unauthenticated client requests protected resources?
- What happens when a mobile client uses an expired or revoked authentication token?
- How does the system handle concurrent cart updates from web and mobile for the same user?
- What happens when real-time connections exceed expected load — do dashboards still function via refresh?
- How are partially refunded or disputed online payments represented (out of scope vs. recorded status)?
- What happens when a customer applies a coupon via the API that is expired or over its usage limit?
- How does API versioning behave when a client requests a deprecated version?

## Requirements *(mandatory)*

### Functional Requirements

#### Online Payments

- **FR-001**: System MUST offer cash on delivery and online card payment as checkout options.
- **FR-002**: System MUST process online payments through a pluggable payment provider abstraction so additional regional providers can be added without rewriting checkout logic.
- **FR-003**: System MUST integrate at least one online payment provider for card payments in this phase.
- **FR-004**: System MUST record payment method, payment status (e.g., pending, paid, failed, refunded), and an external transaction reference for online payments on each order.
- **FR-005**: System MUST NOT confirm an order as fully paid until the payment provider reports success.
- **FR-006**: System MUST handle payment provider webhooks to reconcile payment status asynchronously.
- **FR-007**: System MUST present clear, user-friendly messages when payment fails, is declined, or times out, with options to retry or choose cash on delivery.
- **FR-008**: System MUST protect webhook endpoints from unauthorized or spoofed requests.
- **FR-009**: System MUST display payment details to admins on the order detail view for online-paid orders.

#### Real-Time Updates

- **FR-010**: System MUST push order status changes to the customer's active order view in near real time (within 5 seconds under normal conditions).
- **FR-011**: System MUST push new and updated orders to open kitchen dashboards in near real time.
- **FR-012**: System MUST push assigned and updated orders to open delivery staff dashboards in near real time.
- **FR-013**: System MUST push new in-app notifications to logged-in users in near real time.
- **FR-014**: System MUST degrade gracefully when live connections are unavailable — users can still obtain accurate data by refreshing.
- **FR-015**: System MUST ensure all connected clients viewing the same order or queue see consistent status after any update.

#### Versioned REST API

- **FR-016**: System MUST expose a versioned REST API (starting with v1) for mobile and external clients.
- **FR-017**: System MUST authenticate API clients using token-based authentication (issued after login/registration).
- **FR-018**: System MUST provide API endpoints for: menu/products (list and detail), cart (view, add, update, remove), checkout/order placement, orders (list and detail with timeline), profile, and addresses (list, create, update, delete).
- **FR-019**: System MUST return consistent JSON response structures including success data, error messages, and validation errors.
- **FR-020**: System MUST paginate list endpoints (products, orders) with page size and total count metadata.
- **FR-021**: System MUST apply the same business validation rules on API requests as on the web interface (availability, coupons, address requirements, etc.).
- **FR-022**: System MUST version the API via a URL prefix so future breaking changes can be introduced in a new version without disrupting existing clients.
- **FR-023**: System MUST rate-limit API endpoints to prevent abuse.
- **FR-024**: System MUST return appropriate HTTP status codes for success, validation errors, authentication failures, and not-found resources.

#### Cross-Cutting

- **FR-025**: System MUST reuse existing order, cart, coupon, and menu business logic for both web and API channels rather than duplicating rules.
- **FR-026**: System MUST log payment events and webhook processing outcomes for admin troubleshooting.

### Key Entities *(include if feature involves data)*

- **Payment Transaction**: A record of an online payment attempt linked to an order; includes provider reference, amount, status, and timestamps for creation and completion.
- **Payment Provider Configuration**: Settings required to connect to an online payment provider (credentials, webhook secrets, enabled/disabled state); managed by system configuration, not customer-facing.
- **API Token**: A credential issued to an authenticated user for mobile/external API access; can be revoked on logout or password change.
- **API Version**: A labelled contract (e.g., v1) defining the set of endpoints and response shapes available to clients; new versions introduced for breaking changes.
- **Broadcast Event**: A real-time message delivered to subscribed clients when order status, queue membership, or notification state changes; not persisted independently but triggers UI updates.
- **Webhook Event**: An inbound notification from the payment provider confirming payment outcome; processed idempotently to update order payment status.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Customers can complete an online card payment checkout in under 3 minutes, including payment provider interaction.
- **SC-002**: 95% of successful payments are reflected as "paid" on the order within 30 seconds of provider confirmation (including webhook processing).
- **SC-003**: Order status changes are visible on the customer's active order page within 5 seconds of the status being updated by staff, without manual refresh.
- **SC-004**: New confirmed orders appear on open kitchen dashboards within 5 seconds of admin confirmation.
- **SC-005**: A mobile client developer can authenticate, browse the menu, add items to cart, and place an order using only the documented API in a single integration session.
- **SC-006**: API list endpoints return results within 2 seconds for catalog sizes up to 500 products under normal load.
- **SC-007**: 100% of API validation errors return a structured JSON error body identifying the failing field(s).
- **SC-008**: When live connections fail, users see accurate order data after a single page refresh with zero data loss.
- **SC-009**: Duplicate webhook deliveries do not cause duplicate charges or inconsistent payment status on the same order.
- **SC-010**: Cash on delivery checkout continues to work unchanged — existing Phase 4 checkout flow is not regressed.

## Assumptions

- No automated tests will be written for this feature (per user instruction).
- Phases 1–6 are complete: authentication, menu, seeding, cart/checkout, order management, and polish (notifications, analytics, reviews, coupons) are all functioning.
- Cash on delivery from Phase 4 remains available and is the default payment method; online payment is an additional option.
- One online payment provider (card payments) is implemented in this phase; the abstraction layer allows Paymob and Moyasar to be added in a future iteration without spec changes.
- Real-time updates use a push/broadcast mechanism; simple periodic polling from Phase 5 is replaced or supplemented for users who opt into live dashboards.
- API covers the core customer journey (menu, cart, checkout, orders, profile/addresses); admin, kitchen, and delivery workflows remain web-only in this phase.
- API authentication uses token-based access; social login and OAuth for mobile are out of scope.
- Partial refunds, chargebacks, and split payments are out of scope; payment statuses are limited to pending, paid, failed, and refunded (full refund only, admin-initiated).
- Guest (unauthenticated) API ordering is out of scope; customers must register or log in via the API.
- API documentation is provided as part of the deliverable (endpoint list with request/response examples); an interactive API explorer is optional.
- Real-time features require a broadcast/message service; self-hosted or third-party services are acceptable.
- Mobile push notifications (OS-level alerts when the app is closed) are out of scope; only in-app live notifications while the client is connected are included.
- Multi-currency support is out of scope; all amounts remain in the restaurant's single currency.
- API v1 is the initial and only version shipped in this phase; deprecation policy for future v2 is documented but not implemented.
