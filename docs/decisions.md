**Purpose**: Record technical decisions and rationale for future reference
**Last Updated**: 2025-11-18

# Technical Decision Records

## Decision Template

Decision: [Title] - [YYYY-MM-DD]

**Context**: [What situation led to this decision?]

**Options Considered**:

1. **Option A**: [Description]
   - ✅ Pros: [Benefits]
   - ❌ Cons: [Drawbacks]
2. **Option B**: [Description]
   - ✅ Pros: [Benefits]
   - ❌ Cons: [Drawbacks]

**Decision**: [What we chose]

**Rationale**: [Why we chose this option]

**Implementation**: [How this affects the codebase]

**Review Date**: [When to revisit this decision]

---

## Recent Decisions

Decision: Adopt Spatie RBAC & Local AdminLTE Bundle - 2025-11-13

**Context**: We needed a production-ready authentication, role, and permission system along with an enterprise-grade UI baseline without relying on third-party CDNs.

**Options Considered**:

1. **Laravel Breeze + Alpine.js**  
   - ✅ Pros: Lightweight, quickly scaffolded  
   - ❌ Cons: Requires significant customisation to reach AdminLTE parity, lacks RBAC out of the box
2. **Spatie Laravel-Permission + AdminLTE (local)**  
   - ✅ Pros: Battle-tested RBAC, integrates cleanly with Laravel 12, fully offline AdminLTE assets  
   - ❌ Cons: Larger asset footprint, manual sidebar/menu curation needed

**Decision**: Implement Spatie Laravel-Permission and bundle AdminLTE assets under `public/adminlte`, wiring layouts manually to match desired IA.

**Rationale**: Provides enterprise-ready RBAC and UI foundation quickly, honours requirement to avoid CDN usage, and keeps future SAP B1 integration unrestricted.

**Implementation**:  
- Installed and configured Spatie package, published config/migrations, seeded default roles & permissions.  
- Added custom auth controllers/requests for username/email login and session handling.  
- Refactored layouts to load AdminLTE/SweetAlert2/Toastr/DataTables from local asset directory.

**Review Date**: 2026-01-13 (validate against upcoming SAP B1 integration requirements)

---

Decision: Laravel Excel for Accounting Data Import - 2025-01-21

**Context**: We needed to import Chart of Accounts (~600+ accounts) and Journal Entries from Excel files into the database. The system should handle hierarchical account structures and transaction grouping.

**Options Considered**:

1. **Manual Data Entry Interface**  
   - ✅ Pros: Full control over data validation  
   - ❌ Cons: Time-consuming, error-prone for large datasets, not scalable

2. **Laravel Excel (Maatwebsite/Laravel-Excel)**  
   - ✅ Pros: Battle-tested package, handles Excel parsing, supports batch processing, integrates cleanly with Laravel  
   - ❌ Cons: Additional dependency, learning curve for import classes

**Decision**: Use Laravel Excel package for importing Chart of Accounts and Journal Entries from Excel files.

**Rationale**: Provides robust Excel file handling, supports large datasets efficiently, and allows for complex validation logic during import. The package is well-maintained and widely used in Laravel ecosystem.

**Implementation**:  
- Installed `maatwebsite/excel` package via Composer
- Created `AccountImportService` for Chart of Accounts with hierarchy building
- Created `JournalEntryImportService` for Journal Entries with transaction grouping
- Implemented import controllers with file upload handling
- Added duplicate detection based on `tx_num` for journal entries

**Review Date**: 2026-07-21 (evaluate if CSV import or API integration needed)

---

Decision: Service Layer Architecture for Financial Calculations - 2025-01-21

**Context**: Financial statements (Balance Sheet, P&L) require complex calculations involving account types, normal balances, date filtering, and hierarchical organization. This logic needs to be reusable and testable.

**Options Considered**:

1. **Controller-Based Logic**  
   - ✅ Pros: Simpler structure, fewer files  
   - ❌ Cons: Difficult to test, code duplication, violates SRP

2. **Service Layer Pattern**  
   - ✅ Pros: Separation of concerns, testable, reusable, follows SOLID principles  
   - ❌ Cons: Additional abstraction layer, more files to maintain

**Decision**: Implement dedicated service classes (`FinancialStatementService`, `AccountStatementService`, `AccountingDashboardService`) to handle all financial calculations and data aggregation.

**Rationale**: Financial calculations are complex and business-critical. Service layer provides better testability, maintainability, and allows reuse across multiple controllers. This pattern aligns with Laravel best practices.

**Implementation**:  
- Created `FinancialStatementService` for Balance Sheet and P&L calculations
- Created `AccountStatementService` for account statement generation
- Created `AccountingDashboardService` for multi-dimensional analytics
- All services handle date filtering, account type logic, and balance calculations
- Controllers remain thin, delegating to services

**Review Date**: 2026-07-21 (evaluate performance and consider caching strategies)

---

Decision: Chart.js v2 for Dashboard Visualizations - 2025-01-21

**Context**: Dashboard needed interactive charts for financial data visualization. AdminLTE bundle includes Chart.js v2.9.4.

**Options Considered**:

1. **Upgrade to Chart.js v3/v4**  
   - ✅ Pros: Latest features, better performance, modern API  
   - ❌ Cons: Breaking changes, additional dependency, requires refactoring

2. **Use AdminLTE Bundled Chart.js v2.9.4**  
   - ✅ Pros: Already available, no additional dependencies, consistent with AdminLTE examples  
   - ❌ Cons: Older API, less features than v3+

**Decision**: Use Chart.js v2.9.4 bundled with AdminLTE for all dashboard charts.

**Rationale**: Chart.js v2.9.4 is stable, well-documented, and sufficient for our visualization needs. Using the bundled version avoids dependency conflicts and keeps the asset footprint consistent. The v2 API is well-understood and matches AdminLTE's example implementations.

**Implementation**:  
- Used Chart.js v2 syntax (tooltips, yAxes, etc.)
- Implemented line charts for monthly trends
- Implemented doughnut chart for account type breakdown
- Implemented horizontal bar charts for top accounts
- Implemented grouped bar charts for project/department summaries
- All charts are responsive and formatted for currency display

**Review Date**: 2026-07-21 (evaluate if v3+ features needed for future requirements)

---

Decision: API-Key Secured Account Statement API - 2025-11-16

**Context**: External applications need programmatic access to detailed account statements (opening/closing balances, running balances, dimensional data) from SAP-Bridge without relying on user sessions or RBAC.

**Options Considered**:

1. **Session + RBAC Protected JSON Endpoints**  
   - ✅ Pros: Reuses existing auth stack and permissions model  
   - ❌ Cons: Harder for system-to-system integration, requires interactive login/token handling

2. **Dedicated API Key Header (Shared Secret)**  
   - ✅ Pros: Simple for external systems, easy to configure via `.env`, decoupled from user accounts  
   - ❌ Cons: Single shared secret, needs careful distribution and rotation if compromised

**Decision**: Implement `GET /api/account-statements` secured via `x-sap-bridge-api-key` header using env `SAP_BRIDGE_API_KEY`, with no role/permission checks.

**Rationale**: A shared API key is sufficient for the current integration scope, keeps external access simple, and avoids over-complicating the authentication model while still preventing unauthorised public access.

**Implementation**:  
- Added `ApiKeyMiddleware` and registered it as `api.key` in `bootstrap/app.php`.  
- Created `routes/api.php` with `GET /api/account-statements` guarded by `api.key` middleware.  
- Implemented `AccountStatementApiController` using `AccountStatementService`, resolving accounts by `accounts.code` and enforcing a 6-month maximum date range.  
- Documented the API in `docs/api-account-statements.md` and referenced it in `docs/architecture.md`.

**Review Date**: 2026-11-16 (assess if we need per-client keys, rate limiting, or expanded accounting APIs).

---

Decision: Direct SAP SQL Journal Sync with Preview & Batch Rollback - 2025-11-17

**Context**: Accounting users relied solely on Excel uploads to bring SAP B1 journal entries into SAP-Bridge, creating manual effort, duplicate risk, and no reliable rollback once data was committed. SAP provided SQL Server access and the canonical `je_daily.sql` query.

**Options Considered**:

1. **Keep Excel-only import**  
   - ✅ Pros: No new infrastructure, proven workflow  
   - ❌ Cons: Manual exports, inconsistent column ordering, no automated deduplication, error-prone

2. **Direct SQL Sync with Confirmation Flow**  
   - ✅ Pros: Pulls live SAP data, enforces consistent schema, enables dedupe + batch rollback, faster operations  
   - ❌ Cons: Requires SQL Server connectivity, caching preview payloads, new UI work

**Decision**: Implement `SapJournalSyncService` + `SapSyncController` to execute `je_daily.sql` over a dedicated `sap_sql` connection, present a preview summary, cache datasets for 30 minutes, and reuse `JournalEntryImportService` for persistence with batch numbers (enabling rollback UI).

**Rationale**: Direct SQL sync eliminates Excel dependencies, guarantees data parity with SAP, and adds enterprise safeguards (permission-gated menu, dedupe, confirmation, rollback). Reusing the existing import service keeps validation/business logic centralized.

**Implementation**:  
- Added `sap_sql` connection in `config/database.php` plus `.env` mappings.  
- Built `SapJournalSyncService` for SQL execution, normalisation, deduplication summary, and preview caching.  
- Created `SapSyncController` + Blade UI (`accounting/journal-entries/sap-sync.blade.php`) with date presets (today/yesterday/custom), summary metrics, confirmation options, and batch rollback modal.  
- Added `sap-sync` permission/migration, sidebar menu entry, and documented architecture/decision context.

**Review Date**: 2026-05-17 (evaluate need for scheduling, partial syncs, or auto-retry jobs).

---

Decision: SAP Journal Sync Artisan Command (Scheduled Runs) - 2026-03-26

**Context**: Operations needed unattended sync (hourly “today” plus daily “yesterday” overlap) without manual UI confirmation, using Windows Task Scheduler. The web flow relies on preview cache tokens and browser confirmation.

**Options Considered**:

1. **Drive the browser or internal HTTP calls to preview/confirm**  
   - ❌ Fragile, needs session/auth, harder to monitor; overkill for server-side jobs.

2. **Dedicated Artisan command reusing `SapJournalSyncService` + `JournalEntryImportService`**  
   - ✅ Same SQL and import rules as UI; no preview cache; explicit `--user=` for attribution; exit codes for Task Scheduler.

**Decision**: Ship `php artisan sap:journal-sync` with `--range=today|yesterday|custom`, `--start`/`--end` for custom, required `--user=`, and the same skip-duplicate / reject-unbalanced semantics as the UI (`--no-skip-duplicates`, `--no-reject-unbalanced`). Refactor date resolution and row mapping into `SapJournalSyncService` so the controller and command stay aligned.

**Rationale**: One import path reduces drift; CLI fits scheduler automation; exit `0` when the run completes successfully (including zero new imports); exit `1` on fetch/import failures.

**Implementation**: `app/Console/Commands/SapJournalSyncCommand.php`; `SapJournalSyncService::resolveDateRange()`, `rowsToImportCollection()`; `SapSyncController` delegates date resolution to the service.

**Review Date**: 2027-03-26 (revisit if SAP adds webhooks or queue-based incremental sync).

---

Decision: Normalise Journal Entry Migration Ordering - 2025-11-18

**Context**: Fresh installations failed during `2025_11_14_014030_add_user_name_to_journal_entries_table` because the base table no longer existed—the original create migration had been removed and later reintroduced with a newer timestamp than the alter migrations, causing `SQLSTATE[42S02]`.

**Options Considered**:

1. **Guard Alter Migrations**  
   - ✅ Pros: Minimal file movements, simple `Schema::hasTable` checks  
   - ❌ Cons: Skips column/index creation entirely on greenfield databases because the guards run before the table exists; results in incomplete schema.
2. **Reorder Create Migrations Ahead of Alters**  
   - ✅ Pros: Restores deterministic migration chain for fresh databases, preserves historical alter migrations for existing environments, keeps schema source of truth explicit  
   - ❌ Cons: Requires renaming files (timestamp updates) and auditing downstream migrations for duplicate statements (indexes)

**Decision**: Rename the new `journal_entries` and `journal_entry_lines` create migrations to timestamps immediately preceding their first alter counterparts (`2025_11_14_014024` and `2025_11_14_014032` respectively) and trim duplicate index definitions so later enhancement migrations own all secondary indexes.

**Rationale**: Reordering ensures Laravel’s chronological migration runner always creates the base tables before any incremental modifications. Removing duplicate indexes from the base migration avoids MySQL “duplicate key name” errors once enhancements add the performance indexes. Existing environments remain unaffected because their migration history already includes the alter files.

**Implementation**:  
- Renamed `2025_11_18_152654_journal_entries.php` → `2025_11_14_014024_create_journal_entries_table.php`.  
- Renamed `2025_11_18_152824_journal_entry_lines.php` → `2025_11_14_014032_create_journal_entry_lines_table.php`.  
- Removed base index definitions from the create migration and reran `php artisan migrate:fresh` to validate the sequence.  
- Updated architecture documentation to reflect the two-phase journal entry schema provisioning.

**Review Date**: 2026-05-18 (confirm no new alter migrations depend on deprecated ordering).