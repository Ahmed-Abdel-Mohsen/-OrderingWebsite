# Feature Specification: Phase 1 — Foundation (Authentication, Roles & Layouts)

**Feature Branch**: `001-phase1-foundation`

**Created**: 2026-05-25

**Status**: Draft

**Input**: User description: "Phase 1 in PLAN.md — project setup, authentication (register, login, password reset, email verification), role-based access (customer, admin, kitchen, delivery), and shared layouts for the restaurant ordering system."

## User Scenarios & Testing *(mandatory)*

### User Story 1 — Customer Registration & Login (Priority: P1)

A new visitor to the restaurant platform creates an account as a customer, verifies their email, and logs in to access the ordering interface.

**Why this priority**: Authentication is the entry gate to all other platform features. Without it, nothing else can be built or tested. This is the single most blocking requirement.

**Independent Test**: A new user can visit the registration page, fill in name/email/password, receive a verification email (or use a test bypass), and log in successfully — delivering a working authenticated session.

**Acceptance Scenarios**:

1. **Given** a visitor on the registration page, **When** they submit valid name, email, and password, **Then** their account is created and they are sent a verification email.
2. **Given** an unverified account, **When** the user clicks the verification link in the email, **Then** their account is marked verified and they are redirected to the customer home page.
3. **Given** a verified account, **When** the user submits correct credentials on the login page, **Then** they are authenticated and redirected to the customer dashboard.
4. **Given** a visitor on the login page, **When** they submit incorrect credentials, **Then** they see a clear error message and remain on the login page.
5. **Given** an authenticated user, **When** they click "Logout", **Then** their session ends and they are redirected to the login page.
6. **Given** a verified account with "Remember Me" checked, **When** the user closes and reopens the browser, **Then** they remain authenticated for up to 30 days without needing to log in again.

---

### User Story 2 — Password Reset Flow (Priority: P2)

A customer who has forgotten their password requests a reset link via email and sets a new password.

**Why this priority**: Essential for user retention and reducing support overhead. Builds on the registration/login foundation.

**Independent Test**: A registered user can trigger a password reset, receive an email, follow the link, and set a new password — restoring access to their account.

**Acceptance Scenarios**:

1. **Given** a registered user on the "Forgot Password" page, **When** they enter their email and submit, **Then** they receive a password reset email.
2. **Given** a valid reset link, **When** the user opens it and submits a new password, **Then** the password is updated and they can log in with the new credentials.
3. **Given** an expired or invalid reset link, **When** the user attempts to use it, **Then** they see an informative error and are prompted to request a new link.

---

### User Story 3 — Role-Based Dashboard Routing (Priority: P2)

After login, users are routed to role-appropriate dashboards: customers see the ordering interface, admins see the admin panel, kitchen staff see the kitchen queue, and delivery staff see the delivery panel.

**Why this priority**: Role routing establishes the structural backbone for all future modules. Each role's panel is developed in isolation; without routing, integration is impossible.

**Independent Test**: Logging in as each of the four demo accounts lands on the correct dashboard with appropriate navigation, proving that role-based routing and middleware are working end-to-end.

**Acceptance Scenarios**:

1. **Given** a logged-in customer, **When** they visit `/dashboard`, **Then** they see the customer-facing home with menu navigation.
2. **Given** a logged-in admin, **When** they visit `/admin`, **Then** they see the admin dashboard.
3. **Given** a logged-in kitchen staff member, **When** they visit `/kitchen`, **Then** they see the kitchen dashboard.
4. **Given** a logged-in delivery staff member, **When** they visit `/delivery`, **Then** they see the delivery dashboard.
5. **Given** a customer attempting to access `/admin`, **When** the request is made, **Then** they are denied access and see a 403 or redirect to their own dashboard.

---

### User Story 4 — Shared Layout & Navigation (Priority: P3)

Every authenticated page inherits a consistent, role-aware layout: a navigation bar showing links appropriate to the current user's role, a footer, and a mobile-responsive structure.

**Why this priority**: A shared layout avoids duplicating UI across modules and ensures future features inherit a consistent look and feel out of the box.

**Independent Test**: All four role dashboards display correctly on desktop and mobile with role-specific navigation links visible and irrelevant links hidden.

**Acceptance Scenarios**:

1. **Given** any authenticated user, **When** they view any protected page, **Then** the page renders within a consistent layout including a navigation bar, main content area, and footer.
2. **Given** a customer, **When** viewing the navigation bar, **Then** they see links for Menu, Cart, Orders, and Profile — and do not see admin/kitchen/delivery links.
3. **Given** an admin, **When** viewing the navigation bar, **Then** they see admin-specific navigation links.
4. **Given** any user on a mobile viewport, **When** the page loads, **Then** the layout is responsive and all navigation is accessible.

---

### Edge Cases

- What happens when a user tries to register with an email already in use? They should see a clear validation error.
- What happens when an admin manually assigns multiple roles to one user? The system should grant the union of all permissions.
- What happens when a session expires while the user is actively browsing? They should be redirected to login with a message.
- What happens if the email service is unavailable during registration? The account should still be created; the verification email should be retried via the queue.
- What happens when a user accesses a route they don't have permission for? They receive a 403 response or a role-appropriate redirect.
- What happens when a user exceeds the login attempt threshold? Further login attempts from the same IP/email are temporarily blocked for a cooldown period (approximately 60 seconds); a clear message informs the user to try again later.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: The system MUST allow new visitors to register an account with name, email address, and password.
- **FR-002**: The system MUST validate all registration inputs and display user-friendly error messages for invalid or duplicate data.
- **FR-003**: The system MUST send an email verification link upon successful registration.
- **FR-004**: The system MUST restrict unverified accounts to public pages only (landing page, public menu). Unverified users MUST NOT access any authenticated route including cart, checkout, profile, orders, or any role dashboard.
- **FR-005**: The system MUST allow registered and verified users to log in using their email and password.
- **FR-006**: The system MUST allow authenticated users to log out, terminating their session.
- **FR-007**: The system MUST provide a "Forgot Password" flow that sends a time-limited reset link to the user's email.
- **FR-008**: The system MUST allow users to set a new password via a valid, unexpired reset link.
- **FR-009**: The system MUST support four user roles: Customer, Admin, Kitchen Staff, and Delivery Staff.
- **FR-010**: The system MUST assign the "Customer" role to all users who self-register.
- **FR-011**: The system MUST route authenticated users to a role-appropriate dashboard immediately after login.
- **FR-012**: The system MUST protect role-specific routes so that only users with the required role can access them.
- **FR-013**: The system MUST render a role-aware navigation bar that shows only the links relevant to the authenticated user's role.
- **FR-014**: All pages MUST be rendered within a shared, responsive layout that works on both desktop and mobile viewports.
- **FR-015**: The system MUST include at least one demo account for each of the four roles to support testing and demonstration.
- **FR-016**: The system MUST rate-limit login attempts — after 5 consecutive failed attempts from the same IP address or email, further attempts MUST be blocked for at least 60 seconds, and the user MUST see an informative message.
- **FR-017**: The login form MUST include a "Remember Me" checkbox. When selected, the authenticated session MUST persist for 30 days across browser restarts. When not selected, the session MUST end when the browser is closed.

### Key Entities *(include if feature involves data)*

- **User**: A person who can authenticate with the platform. Has an identity (name, email, password hash), an email-verification status, and one or more roles. Self-registered users default to the Customer role.
- **Role**: A named category of platform access (Customer, Admin, Kitchen Staff, Delivery Staff). Determines which routes and dashboards a user may access.
- **Permission**: A granular capability attached to a role (e.g., "manage products", "view kitchen queue"). Permissions are grouped by role and enforced at the route and controller levels.
- **Password Reset Token**: A time-limited token sent to a user's email that grants a one-time opportunity to set a new password.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: A new visitor can complete the full registration-to-verified-login flow in under 3 minutes on a first attempt.
- **SC-002**: A returning user can log in and reach their role-appropriate dashboard in under 30 seconds.
- **SC-003**: 100% of protected routes reject unauthenticated access and redirect to the login page.
- **SC-004**: 100% of role-protected routes reject access from users with incorrect roles.
- **SC-005**: All four role dashboards render without errors on both desktop (1280px+) and mobile (375px) viewports.
- **SC-006**: Demo accounts for all four roles can be provisioned by running a single database seed command.
- **SC-007**: The password reset flow completes successfully within the token's validity window (standard: 60 minutes).

## Clarifications

### Session 2026-05-25

- Q: Is a role assignment UI in scope for Phase 1, or is role management handled exclusively through database seeders? → A: Seeders only — roles are assigned via database seeders; no admin UI needed in Phase 1.
- Q: Should the system throttle or lock out users after repeated failed login attempts? → A: Rate-limit login — after N consecutive failures from the same IP/email, further attempts are temporarily blocked (e.g., 5 attempts, then 60-second cooldown).
- Q: What can an unverified (registered but not yet verified) user access? → A: Public pages only — unverified users can browse the public menu and landing page, but cannot access any authenticated routes.
- Q: Should the login form include a "Remember Me" option that extends the session beyond browser close? → A: Yes — login form includes a "Remember Me" checkbox; when checked, the session persists for 30 days across browser restarts.

## Assumptions

- The project starts as a fresh Laravel installation; no existing codebase or legacy data needs to be migrated.
- Email delivery in development uses a local mail-catching service (e.g., Mailtrap); production email configuration is handled separately.
- Only self-registered users receive the Customer role automatically; Admin, Kitchen, and Delivery roles are assigned exclusively via database seeders in Phase 1. No role management UI is included in this phase.
- The initial frontend stack is Blade + Tailwind CSS + Alpine.js; React/Vue/Inertia is deferred to a later phase.
- Mobile support means responsive layouts for common viewport sizes; a dedicated native mobile app is out of scope for this phase.
- A single application domain is used; there is no subdomain separation by role.
- Social login (Google, Facebook, etc.) is out of scope for Phase 1.
- Two-factor authentication (2FA) is out of scope for Phase 1.
- The roles and permissions structure follows a standard RBAC (role-based access control) model; attribute-based access control is not required at this stage.
