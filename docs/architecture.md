**Purpose**: Technical reference for understanding system design and development patterns  
**Last Updated**: 2025-11-18

# System Architecture

## Project Overview
SAP-Bridge is a Laravel 12 web application that centralises administrative workflows (user management, role assignment, departmental coordination) with an SAP B1 integration roadmap. The current iteration delivers a production-ready authentication and RBAC foundation with an AdminLTE-powered UI layer styled entirely from locally bundled assets (no external CDNs).

## Technology Stack
- **Backend**: Laravel 12, PHP 8.2, SQLite (local dev) / MySQL (target production), Microsoft SQL Server (read-only SAP access), Spatie Laravel-Permission for RBAC
- **Frontend**: Blade templates, AdminLTE 3.2 (bundled under `public/adminlte`), jQuery, SweetAlert2, Toastr, DataTables
- **Tooling**: Vite asset pipeline (default Laravel 12 setup), PHPUnit for automated tests

## Core Components
### Authentication & Session Management
- Custom controllers (`AuthenticatedSessionController`, `RegisteredUserController`) handle login, logout, and registration.
- Users authenticate via either email or username; `LoginRequest` normalises credentials before attempting guard authentication.
- Session middleware stack (`EncryptCookies`, `StartSession`, `AuthenticateSession`, CSRF, `SubstituteBindings`) is explicitly registered in `bootstrap/app.php`.

### Role-Based Access Control
- Spatie Laravel-Permission seeds baseline roles (`super-admin`, `admin`, `staff`) and permissions (`view dashboard`, `manage users`, `manage roles`, `manage permissions`).
- `User` model now uses the `HasRoles` trait and includes a unique `username` column for dual-factor authentication lookups.
- Navigation and route access leverage Blade `@can` checks and `can` middleware to surface functionality based on assigned permissions.

### Layout & UI
- Global layout (`resources/views/layouts/main.blade.php`) includes AdminLTE navbar, sidebar, breadcrumb, and footer partials.
- All CSS/JS assets (AdminLTE core, plugins, SweetAlert2, Toastr, DataTables) are sourced from `public/adminlte` ensuring offline capability.
- Dashboard and management pages initialise DataTables and SweetAlert2 interactions through per-page script stacks.

## Database Schema
### Users
- `users`: `id`, `name`, `username` (unique), `email` (unique), `email_verified_at`, `password`, `remember_token`, timestamps.
- Passwords leverage Laravel’s `hashed` attribute cast, so plain-text assignments within models are automatically hashed.

### RBAC Tables (Spatie)
- `roles`, `permissions`, pivot tables `model_has_roles`, `model_has_permissions`, `role_has_permissions` seeded with defaults via `RolePermissionSeeder`.
- Seeder provisions two starter accounts: `admin` (super-admin role) and `staff` (staff role).

```mermaid
erDiagram
    users {
        bigint id PK
        string name
        string username
        string email
        datetime email_verified_at
        string password
    }
    roles {
        bigint id PK
        string name
        string guard_name
    }
    permissions {
        bigint id PK
        string name
        string guard_name
    }
    model_has_roles {
        bigint role_id FK
        bigint model_id
        string model_type
    }
    role_has_permissions {
        bigint role_id FK
        bigint permission_id FK
    }
    users ||--o{ model_has_roles : "assigned"
    roles ||--o{ model_has_roles : "linked"
    roles ||--o{ role_has_permissions : "grants"
    permissions ||--o{ role_has_permissions : "included"
```

## API & Routing
- Root (`/`) redirects unauthenticated visitors to `/login`; authenticated users land on `/dashboard` (handled by `DashboardController::__invoke`).
- Auth routes provide login, registration, and logout endpoints under guest/auth middleware groups.
- Admin routes for Users, Roles, and Permissions lists are protected via `can:manage …` middleware and feed Blade DataTables views.

## Data Flow – Authentication
```mermaid
flowchart LR
    A[Login Form] --> B[LoginRequest validation]
    B --> C{Detect identifier}
    C -->|Email| D[Auth::attempt email/password]
    C -->|Username| D
    D -->|Success| E[Session regenerate]
    E --> F[Redirect to dashboard]
    D -->|Failure| G[ValidationException -> Toastr error]
```

## Security Implementation
- CSRF protection enforced globally via `VerifyCsrfToken` middleware.
- Session fixation prevented through regeneration on login/logout.
- Permission checks guard both navigation display and route access, ensuring defence-in-depth.
- Registration sanitises username/email (`lowercase`) and enforces strong password requirements (`min:8`, confirmation).

## Accounting Module

### Overview
The accounting module provides comprehensive financial management capabilities including Chart of Accounts management, Journal Entry import, financial reporting (Balance Sheet, Profit & Loss), account statements, and multi-dimensional dashboard analytics.

### Database Schema

#### Accounts Table
- `accounts`: Hierarchical Chart of Accounts with parent-child relationships
  - `id`, `code` (unique), `name`, `account_type` (ASSET, LIABILITY, EQUITY, REVENUE, EXPENSE), `description`, `parent_id`, `level`, `sap_b1_code`, `is_active`, timestamps
  - Supports nested account structures for financial statement organization

#### Journal Entries Tables
- `journal_entries`: Transaction headers with validation fields
  - `id`, `entry_date`, `posting_date`, `tx_num`, `doc_num`, `doc_type`, `description`, `status` (default: 'posted'), `sap_user`, `user_name`, `created_by_user_id`, `batch_number`, `total_debit`, `total_credit`, `sap_doc_entry`, `sap_obj_type`, timestamps
  - Base migration `2025_11_14_014024_create_journal_entries_table` now runs before any enhancement/alter migrations, ensuring greenfield databases create the table before older incremental migrations execute.
  - Secondary migration `2025_11_14_014037_enhance_journal_entries_table` layers on project metadata, totals, and all query-critical indexes (tx_num, doc_num, posting_date, entry_date, status, batch_number, posting_date+status composite).

- `journal_entry_lines`: Transaction line items with dimensional attributes
  - `id`, `journal_entry_id`, `account_id`, `line_number`, `description`, `unit_no` (indexed), `project_code` (indexed), `department_name` (indexed), `debit_amount`, `credit_amount`, `fc_debit_amount`, `fc_credit_amount`, `fc_currency_code`, timestamps
  - Multi-dimensional analysis support (project, department, unit)

```mermaid
erDiagram
    accounts {
        bigint id PK
        string code UK
        string name
        enum account_type
        bigint parent_id FK
        tinyint level
        string sap_b1_code
        boolean is_active
    }
    journal_entries {
        bigint id PK
        date entry_date
        date posting_date
        string tx_num UK
        string doc_num
        string status
        string user_name
        decimal total_debit
        decimal total_credit
    }
    journal_entry_lines {
        bigint id PK
        bigint journal_entry_id FK
        bigint account_id FK
        tinyint line_number
        string unit_no
        string project_code
        string department_name
        decimal debit_amount
        decimal credit_amount
    }
    accounts ||--o{ accounts : "parent"
    accounts ||--o{ journal_entry_lines : "has"
    journal_entries ||--o{ journal_entry_lines : "contains"
```

### Services Architecture

#### AccountImportService
- Handles Chart of Accounts import from Excel files
- Builds hierarchical account structure automatically
- Infers account types based on account codes if not provided
- Creates parent accounts when needed for hierarchical relationships

#### JournalEntryImportService
- Imports journal entries from Excel with grouping by transaction number
- Validates entry balances (debit == credit) before creation
- Skips duplicate entries based on `tx_num` or `doc_num`
- Groups rows by transaction and creates header + line items
- Skips zero-value debit/credit lines (logs warnings) so MySQL `check_debit_credit_exclusive` constraint remains satisfied during SAP sync imports

#### SapJournalSyncService
- Executes `database/je_daily.sql` over the `sap_sql` SQL Server connection with bound date parameters.
- Normalises SQL results into the same schema expected by `JournalEntryImportService`.
- Produces aggregate summaries (line/transaction counts, totals, duplicate detection) used for the confirmation UI.
- Caches preview datasets for 30 minutes and exposes helpers to build import payloads + flush cache post-sync.

#### FinancialStatementService
- Generates Balance Sheet (Assets, Liabilities, Equity)
- Generates Profit & Loss Statement (Revenue, Expenses)
- Calculates account balances considering account type and normal balances
- Supports date range filtering and "as of date" queries
- Organizes accounts hierarchically for statement presentation

#### AccountStatementService
- Generates detailed account statements with running balances
- Calculates opening and closing balances for date ranges
- Includes transaction details with dimensional attributes

#### Accounting API
- Exposes JSON API for external systems to retrieve account statements
- `GET /api/account-statements` secured via `x-sap-bridge-api-key` header
- Uses `AccountStatementService` internally and identifies accounts by `accounts.code`
- Enforces a maximum reporting window of 6 months per request

#### AccountingDashboardService
- Provides multi-dimensional analytics (project, department, unit, account type)
- Calculates monthly trends for time-series analysis
- Generates summary statistics and top accounts
- Supports comprehensive filtering by multiple dimensions

### Data Flow - Journal Entry Import
```mermaid
flowchart TD
    A[Excel File Upload] --> B[JournalEntriesImport]
    B --> C[JournalEntryImportService]
    C --> D[Group Rows by tx_num]
    D --> E{Validate Balance}
    E -->|Balanced| F[Create Journal Entry]
    E -->|Not Balanced| G[Skip Entry + Log Error]
    F --> H[Create Journal Entry Lines]
    H --> I[Update Entry Totals]
    I --> J[Return Results]
```

### Data Flow - Financial Reporting
```mermaid
flowchart TD
    A[User Request] --> B[FinancialStatementController]
    B --> C[FinancialStatementService]
    C --> D[Get Account Balances by Type]
    D --> E[Join Journal Entries + Lines + Accounts]
    E --> F[Filter by Date Range]
    F --> G[Calculate Balances]
    G --> H[Organize Hierarchically]
    H --> I[Render Statement View]
```

### Dashboard Analytics
- **Monthly Trends Chart**: Line chart showing debit, credit, and net amounts over time
- **Account Type Breakdown**: Doughnut chart showing distribution by account type
- **Top Accounts**: Horizontal bar chart of top 10 accounts by amount
- **Project/Department Summaries**: Grouped bar charts comparing debit/credit across dimensions
- **Multi-dimensional Filtering**: All charts respond to project, department, unit, and date range filters
- **Chart.js Integration**: Uses Chart.js v2.9.4 (bundled with AdminLTE) for visualization

### Import & Sync Features
- Excel import via Laravel Excel (Maatwebsite/Laravel-Excel)
- Chart of Accounts: Hierarchical import with automatic parent creation
- Journal Entries: Transaction grouping with balance validation
- SAP Journal Sync: Direct SQL pull via `sap_sql` connection running `database/je_daily.sql`, preview + confirmation workflow with deduplication and batch rollback
- SAP Journal Sync (CLI): `php artisan sap:journal-sync` runs the same fetch → `JournalEntryImportService` pipeline without preview cache; intended for scheduled jobs (e.g. hourly `--range=today`, daily `--range=yesterday` via Windows Task Scheduler). Requires `--user=` (local user id for `created_by`). Exit `0` on success including zero new imports; `1` on real failures.
- Duplicate detection: Skips entries when `tx_num` already exists
- Error handling: Comprehensive validation with detailed error reporting

### SAP SQL Direct Access
- Dedicated `sap_sql` connection (SQL Server driver) configured via `.env` (`SAP_SQL_HOST`, `SAP_SQL_DATABASE`, etc.) reusing fallback SAP credentials when specific values are absent.
- `SapJournalSyncService` executes the canonical `je_daily.sql` query with parameterised `:start_date` / `:end_date` bindings, guaranteeing parity with SAP’s JE reports. Shared helpers: `resolveDateRange()` (today/yesterday/custom, app timezone) and `rowsToImportCollection()` (normalised rows → same header layout as Excel import).
- **Web** sync workflow caches previews for 30 minutes (`sap_sync_preview_*` keys) to avoid re-querying SQL unnecessarily before confirmation.
- **CLI** sync (`SapJournalSyncCommand`) skips preview cache: fetch → summarise (logging) → `rowsToImportCollection` → import in one process.
- Permission-gated UI (`sap-sync`) renders under Accounting → Import → SAP-Sync menu entry and requires AdminLTE form interaction for fetch + confirmation. CLI is not HTTP-gated; server operators control access via OS permissions on `php` / Task Scheduler.
- Each confirmed sync (web or CLI) writes through `JournalEntryImportService`, ensuring batching, validation, account auto-creation, and consistency with Excel imports.

```mermaid
flowchart TD
    subgraph WebUI [Web UI]
        A[User selects date range] --> B[SapSyncController@preview]
        B --> C[SapJournalSyncService::fetch (sap_sql)]
        C --> D[Summarize + cache preview]
        D --> E[User reviews summary/table]
        E --> F[Confirm import request]
    end
    subgraph CLI [Artisan CLI]
        L[Task Scheduler / cron] --> M[sap:journal-sync]
        M --> C
    end
    F --> G[JournalEntryImportService]
    M --> G
    G --> H[Journal Entries + Lines stored with batch #]
    H --> I[Rollback UI (optional)]
```

## Deployment Notes
- AdminLTE assets live under `public/adminlte`; ensure the directory is published in production deployments.
- Seeder-driven RBAC defaults should be executed (`php artisan migrate --seed`) when provisioning new environments.
- Default logins: `admin@example.com` / `password` (super-admin), `staff@example.com` / `password` (staff).
- Accounting module requires `php artisan migrate` to create accounts, journal_entries, and journal_entry_lines tables.
- Timezone configured as `Asia/Kuala_Lumpur` in `config/app.php`.
