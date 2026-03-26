Keep your task management simple and focused on what you're actually working on:

```markdown
**Purpose**: Track current work and immediate priorities
**Last Updated**: 2026-03-26

## Task Management Guidelines

### Entry Format

Each task entry must follow this format:
[status] priority: task description [context] (completed: YYYY-MM-DD)

### Context Information

Include relevant context in brackets to help with future AI-assisted coding:

- **Files**: `[src/components/Search.tsx:45]` - specific file and line numbers
- **Functions**: `[handleSearch(), validateInput()]` - relevant function names
- **APIs**: `[/api/jobs/search, POST /api/profile]` - API endpoints
- **Database**: `[job_results table, profiles.skills column]` - tables/columns
- **Error Messages**: `["Unexpected token '<'", "404 Page Not Found"]` - exact errors
- **Dependencies**: `[blocked by auth system, needs API key]` - blockers

### Status Options

- `[ ]` - pending/not started
- `[WIP]` - work in progress
- `[blocked]` - blocked by dependency
- `[testing]` - testing in progress
- `[done]` - completed (add completion date)

### Priority Levels

- `P0` - Critical (app won't work without this)
- `P1` - Important (significantly impacts user experience)
- `P2` - Nice to have (improvements and polish)
- `P3` - Future (ideas for later)

---

# Current Tasks

## Working On Now

- _None — SAP sync UI + CLI documented._

## Up Next (This Week)

- `[ ] P0: Build user CRUD with role assignment UI [app/Http/Controllers/Admin/UserController.php, resources/views/admin/users]`
- `[ ] P1: Expose role/permission management actions (create/edit/delete) [resources/views/admin/roles, admin/permissions]`

## Blocked/Waiting

- _None at the moment – SAP connectivity unlocked via direct SQL access._

## Recently Completed

- `[done] P1: SAP journal sync Artisan command for Task Scheduler [app/Console/Commands/SapJournalSyncCommand.php, app/Services/SapJournalSyncService.php, app/Http/Controllers/Accounting/SapSyncController.php] (completed: 2026-03-26)`
  - `php artisan sap:journal-sync` — `--range=today|yesterday|custom`, required `--user=`, same import options as UI via `--no-skip-duplicates` / `--no-reject-unbalanced`
  - Shared `resolveDateRange()` and `rowsToImportCollection()` on `SapJournalSyncService`; controller uses service for dates
  - Documented in `docs/architecture.md`, `docs/decisions.md`, `docs/SAP-SQL-DIRECT-ACCESS.md`, `MEMORY.md`

- `[done] P0: Prevent SAP sync from inserting zero-value journal lines [app/Services/JournalEntryImportService.php, app/Http/Controllers/Accounting/SapSyncController.php] (completed: 2025-11-18)`
  - Added guard to log + skip SAP rows where both debit and credit equal zero
  - Ensured fc amounts persist via cached data while respecting MySQL check constraints
  - Retested SAP sync (Today range) → imported 102 transactions / 239 lines under Batch #1

- `[done] P1: Ensure Excel journal importer keeps header row so first transaction lines aren’t dropped [app/Imports/JournalEntriesImport.php] (completed: 2025-11-18)`
  - Updated importer to start at row 1 (header) so data rows aren’t misidentified as headings
  - Verified `tests/je_daily07112025.xlsx` now imports fully (2,417 entries, Batch #3)
  - Zero-value SAP housekeeping rows are skipped with warnings, preserving downstream integrity

- `[done] P0: Normalise journal entry migration ordering for fresh installs [database/migrations/2025_11_14_014024_create_journal_entries_table.php, database/migrations/2025_11_14_014032_create_journal_entry_lines_table.php, database/migrations/2025_11_14_014037_enhance_journal_entries_table.php] (completed: 2025-11-18)`
  - Renamed create migrations so they execute before historic alter files
  - Removed duplicate indexes from the base journal_entries migration
  - Validated the full chain with `php artisan migrate:fresh` on MySQL

- `[done] P0: Implement accounting module database schema [database/migrations, app/Models] (completed: 2025-01-21)`
  - Created accounts table with hierarchical structure
  - Created journal_entries and journal_entry_lines tables
  - Added indexes for performance (tx_num, posting_date, project_code, department_name, unit_no)
  - Implemented Account, JournalEntry, JournalEntryLine models with relationships

- `[done] P1: Build Chart of Accounts import functionality [app/Services/AccountImportService, app/Imports/AccountsImport, app/Http/Controllers/Accounting/AccountImportController] (completed: 2025-01-21)`
  - Excel import with hierarchical account structure building
  - Automatic account type inference
  - Parent account creation when needed
  - Blade view for import form

- `[done] P1: Build Journal Entry import functionality [app/Services/JournalEntryImportService, app/Imports/JournalEntriesImport, app/Http/Controllers/Accounting/JournalEntryImportController] (completed: 2025-01-21)`
  - Excel import with transaction grouping
  - Balance validation (debit == credit)
  - Duplicate detection based on tx_num
  - Automatic total calculation and status assignment

- `[done] P0: Implement financial reporting services [app/Services/FinancialStatementService, app/Services/AccountStatementService] (completed: 2025-01-21)`
  - Balance Sheet generation with hierarchical account organization
  - Profit & Loss statement with date range filtering
  - Account statement with running balance calculation
  - Support for opening/closing balances

- `[done] P1: Create accounting dashboard with multi-dimensional analytics [app/Services/AccountingDashboardService, app/Http/Controllers/Accounting/AccountingDashboardController] (completed: 2025-01-21)`
  - Multi-dimensional filtering (project, department, unit, date range)
  - Monthly trends calculation
  - Top accounts analysis
  - Project/Department/Unit summaries
  - Account type breakdown

- `[done] P1: Add Chart.js visualizations to dashboard [resources/views/accounting/dashboard/index.blade.php] (completed: 2025-01-21)`
  - Monthly trends line chart
  - Account type breakdown doughnut chart
  - Top accounts horizontal bar chart
  - Project/department summary bar charts
  - Chart.js v2.9.4 integration with proper syntax

- `[done] P2: Add back-to-top floating button to dashboard [resources/views/accounting/dashboard/index.blade.php] (completed: 2025-01-21)`
  - Fixed position button with smooth scroll
  - Auto show/hide based on scroll position
  - Responsive design for mobile

- `[done] P1: Switch UI to local AdminLTE bundle with SweetAlert2/Toastr/DataTables integrations [resources/views/layouts, public/adminlte] (completed: 2025-11-13)`
- `[done] P0: Implement Spatie-based authentication with username/email support [app/Http/Requests/Auth, routes/web.php] (completed: 2025-11-13)`

- `[done] P1: Implement API-key secured account statement endpoint for external integrations [routes/api.php, app/Http/Controllers/Api/Accounting/AccountStatementApiController.php, app/Http/Middleware/ApiKeyMiddleware.php] (completed: 2025-11-16)`

## Quick Notes

- Seeded default accounts: `admin@example.com` / `password` (super-admin), `staff@example.com` / `password` (staff).
- Use artisan `migrate --seed` after pulling changes to ensure RBAC tables are populated.
```
