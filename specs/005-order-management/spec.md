# Feature Specification: Order Management

**Feature Branch**: `005-order-management`

**Created**: 2026-05-25

**Status**: Draft

**Input**: User description: "phase 5 in PLAN.md — Order Management (no tests)"

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Admin Manages Orders (Priority: P1)

A restaurant admin views all incoming orders in a central dashboard. They can filter orders by status and date, open any order to see full details (items, customer, address, payment method, notes), confirm new pending orders, cancel orders that have not yet been delivered, and assign a delivery staff member when an order is ready to go out.

**Why this priority**: Admin order management is the control centre of the fulfilment workflow. Without it, orders placed at checkout cannot be confirmed, routed to the kitchen, or dispatched to delivery staff.

**Independent Test**: Can be fully verified by logging in as admin, viewing the order list, opening a pending order, confirming it, and verifying the status changes to "confirmed".

**Acceptance Scenarios**:

1. **Given** an admin is on the orders dashboard, **When** the page loads, **Then** all orders are listed with order ID, customer name, status, total, and order date.
2. **Given** orders exist in multiple statuses, **When** the admin filters by status (e.g., "pending"), **Then** only orders in that status are shown.
3. **Given** a pending order exists, **When** the admin confirms it, **Then** the order status changes to "confirmed" and the order becomes visible to kitchen staff.
4. **Given** a confirmed or preparing order exists, **When** the admin cancels it with a reason, **Then** the order status changes to "cancelled" and it is removed from active kitchen and delivery queues.
5. **Given** an order is in "ready_for_delivery" status, **When** the admin assigns a delivery staff member, **Then** the order appears in that staff member's delivery queue.
6. **Given** an admin opens an order detail view, **When** they review it, **Then** they see all order items with quantities and prices, delivery address, customer contact, payment method, notes, and a status history timeline.

---

### User Story 2 - Kitchen Staff Prepares Orders (Priority: P2)

Kitchen staff access a dedicated dashboard showing orders that need preparation. They see a queue of confirmed orders sorted by order time, open an order to view item details, mark an order as "preparing" when work begins, and mark it "ready for delivery" when all items are prepared.

**Why this priority**: The kitchen is the operational heart of order fulfilment. Once admin confirms an order, kitchen staff must be able to see and progress it through preparation without admin intervention.

**Independent Test**: Can be fully verified by logging in as kitchen staff, viewing the incoming order queue, marking a confirmed order as preparing, then marking it ready for delivery.

**Acceptance Scenarios**:

1. **Given** a kitchen staff member opens the kitchen dashboard, **When** the page loads, **Then** they see all orders with status "confirmed" or "preparing", sorted oldest first.
2. **Given** a confirmed order is in the queue, **When** kitchen staff mark it as "preparing", **Then** the order status updates to "preparing" and it remains in the active kitchen queue.
3. **Given** a preparing order exists, **When** kitchen staff mark it as "ready for delivery", **Then** the order status updates to "ready_for_delivery" and it is removed from the kitchen queue.
4. **Given** a kitchen staff member opens an order, **When** they view the details, **Then** they see each item name, quantity, and any customer notes relevant to preparation.
5. **Given** an order has been cancelled by admin, **When** the kitchen dashboard refreshes, **Then** the cancelled order no longer appears in the active queue.

---

### User Story 3 - Delivery Staff Completes Deliveries (Priority: P3)

Delivery staff access a dashboard showing orders assigned to them. They can view delivery details including the customer's address and phone number, mark an order as "out for delivery" when they leave the restaurant, and mark it "delivered" upon successful handoff to the customer.

**Why this priority**: Delivery is the final step in the customer journey. Without a delivery workflow, prepared orders cannot reach customers and the order lifecycle cannot be completed.

**Independent Test**: Can be fully verified by logging in as delivery staff, viewing an assigned order, marking it out for delivery, then marking it delivered.

**Acceptance Scenarios**:

1. **Given** a delivery staff member opens the delivery dashboard, **When** the page loads, **Then** they see all orders assigned to them with status "ready_for_delivery" or "out_for_delivery".
2. **Given** an assigned order in "ready_for_delivery" status, **When** delivery staff mark it as "out for delivery", **Then** the order status updates to "out_for_delivery".
3. **Given** an order is out for delivery, **When** delivery staff mark it as "delivered", **Then** the order status updates to "delivered" and it moves to the completed deliveries history.
4. **Given** a delivery staff member opens an order, **When** they view the details, **Then** they see the delivery address, customer phone number, order items summary, and payment method (to confirm cash on delivery if applicable).
5. **Given** a delivery staff member views their history, **When** they filter completed deliveries, **Then** they see all orders they have delivered, sorted by most recent first.

---

### User Story 4 - Customer Tracks Order Status (Priority: P4)

A logged-in customer views their order history and opens any order to see its current status and a timeline of status changes (e.g., placed → confirmed → preparing → ready → out for delivery → delivered). The timeline gives them confidence about when their food will arrive.

**Why this priority**: Order tracking closes the loop for customers who placed orders in Phase 4. It reduces support inquiries and improves satisfaction, but depends on the status workflow being operational first.

**Independent Test**: Can be fully verified by placing an order as a customer, then viewing the order detail page and confirming the current status and timeline are displayed correctly as staff progress the order.

**Acceptance Scenarios**:

1. **Given** a customer has placed orders, **When** they visit their order history, **Then** all their orders are listed with order ID, date, status, and total, sorted newest first.
2. **Given** a customer opens an order detail page, **When** they view it, **Then** they see the current status prominently displayed along with items ordered, delivery address, and total paid.
3. **Given** an order has progressed through multiple statuses, **When** the customer views the order timeline, **Then** each status change is shown with its timestamp in chronological order.
4. **Given** an order has been cancelled, **When** the customer views it, **Then** the status shows "cancelled" and the timeline reflects the cancellation.

---

### Edge Cases

- What happens when kitchen staff try to mark an order ready that was cancelled by admin mid-preparation?
- How does the system handle an admin trying to cancel an order that is already out for delivery?
- What happens when no delivery staff are available to assign to a ready order?
- How does the system prevent invalid status jumps (e.g., skipping from "pending" directly to "delivered")?
- What happens when a customer views an order that is still in "pending" status awaiting admin confirmation?
- How does the delivery dashboard behave when an order is reassigned from one delivery staff member to another?

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: System MUST support the following order statuses: pending, confirmed, preparing, ready_for_delivery, out_for_delivery, delivered, and cancelled.
- **FR-002**: System MUST enforce valid status transitions — orders may only move forward through the defined workflow or to cancelled from any pre-delivery status; direct jumps (e.g., pending to delivered) MUST be rejected.
- **FR-003**: System MUST record a timestamped status history entry each time an order's status changes, including who performed the change.
- **FR-004**: System MUST provide an admin orders dashboard listing all orders with filterable status and date range.
- **FR-005**: System MUST allow admins to view full order details including items, customer, address, payment method, notes, and status history.
- **FR-006**: System MUST allow admins to confirm pending orders (pending → confirmed).
- **FR-007**: System MUST allow admins to cancel orders that have not reached "out_for_delivery" or "delivered" status, requiring a cancellation reason.
- **FR-008**: System MUST allow admins to assign a delivery staff member to an order in "ready_for_delivery" status.
- **FR-009**: System MUST provide a kitchen dashboard accessible only to kitchen staff, showing orders in "confirmed" and "preparing" statuses sorted by order time (oldest first).
- **FR-010**: System MUST allow kitchen staff to advance an order from "confirmed" to "preparing" and from "preparing" to "ready_for_delivery".
- **FR-011**: System MUST provide a delivery dashboard accessible only to delivery staff, showing orders assigned to the logged-in staff member in "ready_for_delivery" and "out_for_delivery" statuses.
- **FR-012**: System MUST allow delivery staff to advance an order from "ready_for_delivery" to "out_for_delivery" and from "out_for_delivery" to "delivered".
- **FR-013**: System MUST allow delivery staff to view a history of their completed (delivered) orders.
- **FR-014**: System MUST allow customers to view their order history listing all their orders with status, date, and total.
- **FR-015**: System MUST allow customers to view an individual order detail page showing current status, items, address, total, and a chronological status timeline.
- **FR-016**: System MUST restrict each dashboard and status-changing action to the appropriate role (admin, kitchen staff, delivery staff, or customer as applicable).
- **FR-017**: System MUST remove cancelled orders from active kitchen and delivery queues immediately upon cancellation.

### Key Entities *(include if feature involves data)*

- **Order**: Represents a customer purchase; holds financial summary, current status, payment method, notes, and relationships to customer, address, and assigned delivery staff.
- **Order Item**: Links an order to a product with quantity and price snapshot (created in Phase 4; read-only in this phase).
- **Order Status History**: Records each status transition on an order with the new status, previous status, timestamp, and the user who made the change.
- **User (Delivery Assignment)**: A delivery staff user who can be assigned to fulfil an order; an order may have zero or one assigned delivery staff member at a time.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Admin can locate and confirm a pending order within 30 seconds of opening the orders dashboard.
- **SC-002**: Kitchen staff can progress an order from confirmed to ready for delivery in no more than two actions.
- **SC-003**: Delivery staff can complete the delivery workflow (pick up to delivered) in no more than two actions per order.
- **SC-004**: Customers can view their order's current status and full timeline on the order detail page without needing to contact support.
- **SC-005**: 100% of status changes follow the defined valid transition rules — no invalid status jumps are permitted.
- **SC-006**: Each role (admin, kitchen, delivery, customer) can only access dashboards and actions appropriate to their role.
- **SC-007**: Status updates are visible on the relevant dashboard within 10 seconds of a page refresh under normal load (real-time push is out of scope).

## Assumptions

- No automated tests will be written for this feature (per user instruction).
- Phase 4 (Cart & Checkout) is complete — customers can place orders that start in "pending" status with order items and address already captured.
- Phase 1 (authentication & roles) is complete — admin, kitchen staff, delivery staff, and customer roles exist and are enforced.
- Phase 3 (data seeding) includes demo users for each role and sample orders in various statuses for demonstration purposes.
- Real-time push updates (WebSockets, live polling) are out of scope; dashboards rely on manual page refresh or simple periodic refresh. Real-time features belong to Phase 7.
- Email and in-app notifications for status changes are out of scope; they belong to Phase 6.
- Payment processing and payment status changes are out of scope; only Cash on Delivery is recorded, with no payment gateway integration.
- Delivery fee and order pricing are fixed at order placement time (Phase 4); no repricing occurs during status changes.
- Admin is the only role that can cancel orders; customers cannot self-cancel after placing an order in this phase.
- An order may be assigned to one delivery staff member at a time; reassignment by admin replaces the previous assignment.
- Partial order fulfilment (marking individual items as prepared) is out of scope; status applies to the entire order.
- Analytics, reporting, and export features for orders are out of scope; they belong to Phase 6.
