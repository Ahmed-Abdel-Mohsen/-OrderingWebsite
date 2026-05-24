# Feature Specification: Cart & Checkout

**Feature Branch**: `004-cart-checkout`

**Created**: 2026-05-25

**Status**: Draft

**Input**: User description: "phase 4 from PLAN.md — Cart & Checkout (no tests)"

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Add Items to Cart (Priority: P1)

A logged-in customer browses the menu and adds one or more products to their cart. They can adjust quantities and remove items. The cart persists across page reloads and browser sessions. The cart total updates dynamically whenever the cart changes.

**Why this priority**: The cart is the foundational step before any checkout can happen. Without a working cart, order placement is impossible. All downstream features depend on this.

**Independent Test**: Can be fully tested by visiting the menu, clicking "Add to Cart" on a product, and verifying the item appears in the cart sidebar/page with the correct price and quantity.

**Acceptance Scenarios**:

1. **Given** a logged-in customer is on the menu page, **When** they click "Add to Cart" on an available product, **Then** the product appears in their cart with quantity 1 and the cart count badge increments.
2. **Given** a product is already in the cart, **When** the customer increases the quantity, **Then** the cart subtotal updates to reflect the new quantity.
3. **Given** a product is in the cart, **When** the customer removes it, **Then** the product disappears from the cart and the subtotal updates accordingly.
4. **Given** a logged-in customer has items in their cart, **When** they navigate away and return, **Then** their cart items are still present (cart persists).
5. **Given** a guest user adds items to the cart, **When** they log in, **Then** their session cart is merged into their account cart.

---

### User Story 2 - Manage Delivery Address (Priority: P2)

A logged-in customer can add, edit, and delete delivery addresses from their profile. During checkout they select which address to deliver to, or add a new one on the spot.

**Why this priority**: Address management is required before any order can be placed. It enables the checkout flow and supports customers who order frequently with different delivery locations.

**Independent Test**: Can be fully tested by visiting the address management section, adding a new address with all required fields, and verifying it appears in the saved addresses list.

**Acceptance Scenarios**:

1. **Given** a logged-in customer is on the address page, **When** they submit a valid new address form, **Then** the address is saved and appears in their address list.
2. **Given** a saved address exists, **When** the customer edits it, **Then** the updated details are reflected.
3. **Given** a saved address exists, **When** the customer deletes it, **Then** it is removed from their list.
4. **Given** a customer has no saved addresses, **When** they reach checkout, **Then** they are prompted to add an address before proceeding.

---

### User Story 3 - Complete Checkout & Place Order (Priority: P3)

A logged-in customer with items in their cart proceeds through checkout: reviews their order summary, selects a delivery address, optionally applies a coupon code, selects a payment method, adds optional notes for the restaurant, and confirms the order. A new order is created and the cart is cleared.

**Why this priority**: Checkout is the primary revenue-generating action of the entire platform. All prior phases lead to this moment.

**Independent Test**: Can be fully tested by placing a test order end-to-end: adding a product, going through checkout, selecting an address, and confirming. The order should appear in the customer's order history.

**Acceptance Scenarios**:

1. **Given** a customer has items in the cart and a saved address, **When** they complete checkout and confirm the order, **Then** an order record is created with status "pending" and the cart is emptied.
2. **Given** a customer enters a valid coupon code at checkout, **When** the coupon is applied, **Then** the discount is reflected in the order total.
3. **Given** a customer enters an expired or invalid coupon code, **When** they try to apply it, **Then** an error message is shown and the total remains unchanged.
4. **Given** a customer selects "Cash on Delivery" as payment method, **When** they confirm the order, **Then** the order is placed with the payment method recorded.
5. **Given** a customer tries to checkout with an empty cart, **When** they visit the checkout page, **Then** they are redirected back to the menu with an informative message.

---

### User Story 4 - View Order Confirmation (Priority: P4)

After placing an order, the customer sees a confirmation page summarising the order details: items ordered, delivery address, total paid, payment method, and estimated delivery time. A confirmation is also sent to their email.

**Why this priority**: Order confirmation gives customers confidence that their order was received correctly and sets expectations for delivery timing.

**Independent Test**: Can be fully tested by placing an order and verifying the confirmation page shows all correct order details.

**Acceptance Scenarios**:

1. **Given** an order has just been placed, **When** the checkout is confirmed, **Then** the customer is redirected to an order confirmation page showing item list, address, total, and order ID.
2. **Given** an order confirmation page is open, **When** the customer clicks "View My Orders", **Then** they are taken to their order history.

---

### Edge Cases

- What happens when a product becomes unavailable after it was added to the cart?
- How does the system handle a coupon that has reached its usage limit between when it was applied and when the order is submitted?
- What happens if the customer's session expires mid-checkout?
- How does the cart behave when the same product is added multiple times (duplicate add vs. quantity increment)?
- What happens when a customer tries to checkout with a quantity exceeding available stock (if stock tracking is enabled)?

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: System MUST allow logged-in customers to add available products to a cart, with each unique product stored as a cart item with a quantity and the price at the time of adding.
- **FR-002**: System MUST allow customers to update the quantity of any cart item or remove it entirely, with the cart total recalculated after each change.
- **FR-003**: System MUST persist cart data for logged-in users so that their cart survives page refreshes and browser restarts.
- **FR-004**: System MUST maintain a session-based cart for guest users, and merge it into the user's account cart upon login.
- **FR-005**: System MUST allow logged-in customers to create, update, and delete delivery addresses, each containing: label, street address, city, and phone number.
- **FR-006**: System MUST require a valid delivery address to be selected before an order can be confirmed.
- **FR-007**: System MUST display a checkout summary showing all cart items, quantities, unit prices, subtotal, delivery fee, applied discount, and order total.
- **FR-008**: System MUST allow customers to apply a coupon code at checkout; valid coupons MUST reduce the order total by the appropriate amount (percentage or fixed).
- **FR-009**: System MUST reject expired, invalid, or exhausted coupon codes and display a clear error message.
- **FR-010**: System MUST allow customers to select a payment method (minimum: Cash on Delivery).
- **FR-011**: System MUST allow customers to add optional notes for the restaurant when placing an order.
- **FR-012**: System MUST create a new order record when checkout is confirmed, capturing: customer, address, items with prices, subtotal, delivery fee, discount, total, payment method, notes, and initial status of "pending".
- **FR-013**: System MUST clear the cart after a successful order placement.
- **FR-014**: System MUST redirect the customer to an order confirmation page after successful order placement, showing full order details.
- **FR-015**: System MUST prevent checkout with an empty cart, redirecting the customer with an informative message.
- **FR-016**: System MUST store the price of each product at the time of order placement (price snapshot), so that future product price changes do not retroactively alter historical order totals.

### Key Entities *(include if feature involves data)*

- **Cart**: Belongs to a logged-in user; has many cart items; tracks the current shopping session.
- **Cart Item**: Links a cart to a product; stores quantity and the price at time of adding.
- **Address**: Belongs to a user; stores delivery location details (label, address, city, phone, optional coordinates).
- **Order**: Belongs to a customer and an address; holds financial summary (subtotal, delivery fee, discount, total), payment method, notes, and status.
- **Order Item**: Links an order to a product; stores quantity and the price snapshot at time of order.
- **Coupon**: Represents a discount code with a type (percentage or fixed), value, expiry date, and usage limit.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: A customer can add a product to the cart, proceed to checkout, and place an order in under 3 minutes.
- **SC-002**: Cart total always reflects the current items and quantities accurately — zero tolerance for miscalculation.
- **SC-003**: Cart items persist for logged-in users across sessions with 100% reliability.
- **SC-004**: Coupon validation provides instant feedback (accept or reject) before the customer submits the order.
- **SC-005**: Order placement results in a confirmation page within 3 seconds of submission under normal load.
- **SC-006**: 100% of placed orders capture an accurate price snapshot; no order total is affected by subsequent product price changes.

## Assumptions

- No automated tests will be written for this feature (per user instruction).
- Phase 1 (authentication & roles) and Phase 2 (menu & products) are complete and functioning.
- Phase 3 (data seeding) has been run so the menu has product data available.
- Only "Cash on Delivery" payment method is required for this phase; payment gateway integration (Stripe, Paymob) is out of scope.
- Delivery fee is a fixed value configured at the system level (no per-address or per-distance calculation required in this phase).
- Real-time cart updates across multiple browser tabs are not required in this phase.
- Stock/inventory management (limiting quantity based on available stock) is out of scope for this phase.
- Guest cart merging on login is a best-effort behaviour; if merging conflicts arise, the logged-in user's existing cart takes precedence.
- Email notifications for order confirmation are desirable but not a hard requirement for this phase (scope belongs to Phase 6 Notifications).
- The latitude/longitude fields on Address are stored but not validated or used for routing in this phase.
