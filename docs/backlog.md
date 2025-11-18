**Purpose**: Future features and improvements prioritized by value
**Last Updated**: [Auto-updated by AI]

# Feature Backlog

## Next Sprint (High Priority)

### User Administration Console

- **Description**: Implement full CRUD for users with inline role assignment and status toggles.
- **User Value**: Enables HR/admin staff to onboard employees without database access.
- **Effort**: Medium
- **Dependencies**: RBAC foundation (complete), decision on mandatory user metadata (pending).
- **Files Affected**: `app/Http/Controllers/Admin/UserController.php`, `resources/views/admin/users`, `routes/web.php`

### Role & Permission Editor

- **Description**: Provide UI to create/edit roles, attach/detach permissions, and manage permission catalog.
- **User Value**: Gives administrators granular control over access without developer intervention.
- **Effort**: Medium
- **Dependencies**: User administration console (for live testing), audit logging strategy.
- **Files Affected**: `app/Http/Controllers/Admin/RoleController.php`, `app/Http/Controllers/Admin/PermissionController.php`, `resources/views/admin/roles`, `resources/views/admin/permissions`

## Upcoming Features (Medium Priority)

### Department & Project Directory

- **Description**: Manage organisational departments and project codes used across General Affairs workflows.
- **Effort**: Large
- **Value**: Provides master data for future SAP B1 synchronisation and resource allocation views.

### Dashboard Analytics Widgets

- **Description**: Surface key metrics (pending approvals, active users, upcoming expirations) with charts.
- **Effort**: Medium
- **Value**: Improves situational awareness for GA managers at login.

## Ideas & Future Considerations (Low Priority)

### SAP B1 Sync Service

- **Concept**: Extend newly built SAP SQL journal sync into scheduled jobs plus master-data (departments, items, assets) synchronisation.
- **Potential Value**: Eliminates manual fetch steps, keeps operational data real-time across systems.
- **Complexity**: High (requires background job orchestration, delta tracking, conflict resolution, broader SAP mapping).

### Notification Center

- **Concept**: Centralised notification inbox with granular topic subscriptions.
- **Potential Value**: Keeps users informed about approvals, requests, and asset changes.
- **Complexity**: Medium (needs database schema + broadcasting strategy).

## Technical Improvements

### Performance & Code Quality

- Extract reusable DataTable initialisation helper - Impact: Medium
- Harden auth feature tests with guard + permission scenarios - Effort: Medium

### Infrastructure

- Configure queue + cache stores for production deployment (Redis recommended)
- Set up GitHub Actions workflow for continuous testing and Laravel Pint formatting
