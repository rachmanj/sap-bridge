**Purpose**: AI's persistent knowledge base for project context and learnings
**Last Updated**: 2026-03-26

## Memory Maintenance Guidelines

### Structure Standards

- Entry Format: ### [ID] [Title (YYYY-MM-DD)] ✅ STATUS
- Required Fields: Date, Challenge/Decision, Solution, Key Learning
- Length Limit: 3-6 lines per entry (excluding sub-bullets)
- Status Indicators: ✅ COMPLETE, ⚠️ PARTIAL, ❌ BLOCKED

### Content Guidelines

- Focus: Architecture decisions, critical bugs, security fixes, major technical challenges
- Exclude: Routine features, minor bug fixes, documentation updates
- Learning: Each entry must include actionable learning or decision rationale
- Redundancy: Remove duplicate information, consolidate similar issues

### File Management

- Archive Trigger: When file exceeds 500 lines or 6 months old
- Archive Format: `memory-YYYY-MM.md` (e.g., `memory-2025-01.md`)
- New File: Start fresh with current date and carry forward only active decisions

---

## Project Memory Entries

### [0001] RBAC & AdminLTE Foundation (2025-11-13) ✅ COMPLETE
- **Challenge**: Project needed secure authentication with role-permission controls while enforcing offline-capable AdminLTE styling.
- **Solution**: Integrated Spatie Laravel-Permission, added username/email login flow, seeded default roles/users, and wired layouts/scripts to local AdminLTE assets (SweetAlert2, Toastr, DataTables).
- **Key Learning**: Centralising middleware configuration in `bootstrap/app.php` is mandatory in Laravel 12 for auth/session features; bundling AdminLTE locally avoids CDN latency and satisfies air-gapped deployment requirements.

### [0002] Accounting Module Implementation (2025-01-21) ✅ COMPLETE
- **Challenge**: Needed comprehensive accounting system with Chart of Accounts management, Journal Entry import, financial reporting (Balance Sheet, P&L), account statements, and multi-dimensional dashboard analytics.
- **Solution**: Created hierarchical accounts table with parent-child relationships, journal_entries/journal_entry_lines tables with multi-dimensional attributes (project, department, unit). Implemented Laravel Excel imports for CoA and journal entries. Built service layer (FinancialStatementService, AccountStatementService, AccountingDashboardService) for all calculations. Added Chart.js visualizations to dashboard with filtering support.
- **Key Learning**: Service layer pattern essential for financial calculations - provides testability and reusability. Chart.js v2.9.4 (bundled with AdminLTE) sufficient for visualization needs without additional dependencies. Hierarchical account structure requires recursive queries for financial statement organization. Duplicate detection critical for journal entry imports - use tx_num as unique identifier.
- **Files**: `app/Services/Accounting*.php`, `app/Models/Account.php`, `app/Models/JournalEntry*.php`, `database/migrations/*_create_accounts*.php`, `resources/views/accounting/**/*.blade.php`

### [0003] Account Statement External API (2025-11-16) ✅ COMPLETE
- **Challenge**: Needed a simple, secure way for external systems to retrieve detailed account statements (including running balances) without tying into user sessions or RBAC.
- **Solution**: Introduced an API-key protected endpoint `GET /api/account-statements` guarded by `ApiKeyMiddleware` using `SAP_BRIDGE_API_KEY` and `x-sap-bridge-api-key` header. Endpoint resolves accounts by `accounts.code`, delegates to `AccountStatementService`, and enforces a maximum 6-month reporting window.
- **Key Learning**: For limited-scope integrations, a shared API key is sufficient and easier to operate than full OAuth/RBAC-based APIs, as long as the key is managed securely. Keeping the API response identical to the internal service output reduces duplication and keeps accounting logic in one place.
- **Files**: `routes/api.php`, `app/Http/Controllers/Api/Accounting/AccountStatementApiController.php`, `app/Http/Middleware/ApiKeyMiddleware.php`, `docs/api-account-statements.md`

### [0004] SAP SQL Journal Sync (2025-11-17) ✅ COMPLETE
- **Challenge**: Excel-only journal imports were slow, error-prone, and lacked rollback, while SAP stakeholders supplied a vetted `je_daily.sql` query and SQL Server credentials.
- **Solution**: Added `sap_sql` connection, built `SapJournalSyncService` to execute `je_daily.sql`, surface preview summaries (line/tx counts, duplicates, totals), cache payloads, and created `SapSyncController` + AdminLTE UI with date presets, confirmation options, and batch rollback.
- **Key Learning**: Reusing `JournalEntryImportService` for both Excel and SQL paths keeps validation/dedup logic centralized; caching preview payloads avoids re-querying SAP while still enforcing deliberate confirmation before persistence.
- **Files**: `config/database.php`, `app/Services/SapJournalSyncService.php`, `app/Http/Controllers/Accounting/SapSyncController.php`, `resources/views/accounting/journal-entries/sap-sync.blade.php`, `database/migrations/2025_11_17_100000_add_sap_sync_permission.php`

### [0005] Journal Entry Migration Ordering Fix (2025-11-18) ✅ COMPLETE
- **Challenge**: Fresh database setups failed with `SQLSTATE[42S02]` because alter migrations for `journal_entries` ran before the recreated base table, and subsequent index additions double-defined keys.
- **Solution**: Renamed the base create migrations to timestamps preceding their alter counterparts, removed duplicate index definitions from the base table, and validated the sequence with `php artisan migrate:fresh`.
- **Key Learning**: When reintroducing foundational tables, ensure migration filenames place them chronologically ahead of legacy alters; otherwise greenfield installs will break even though existing environments continue to work.
- **Files**: `database/migrations/2025_11_14_014024_create_journal_entries_table.php`, `database/migrations/2025_11_14_014032_create_journal_entry_lines_table.php`, `database/migrations/2025_11_14_014037_enhance_journal_entries_table.php`

### [0006] SAP Sync Zero-Value Line Guard (2025-11-18) ✅ COMPLETE
- **Challenge**: SAP journal sync confirmations failed with MySQL constraint `check_debit_credit_exclusive` because some SAP rows carried both debit and credit as zero, leading to inserts with no local currency value.
- **Solution**: Updated `JournalEntryImportService` to detect and skip zero-value lines (logging warnings) while retaining foreign-currency metadata, then re-verified SAP sync successfully imported 102 transactions/239 lines (Batch #1).
- **Key Learning**: SAP feeds occasionally emit housekeeping rows with zero local currency; the importer must guard against persisting them to satisfy downstream integrity constraints without blocking the overall batch.
- **Files**: `app/Services/JournalEntryImportService.php`

### [0007] Excel Journal Import Header Handling (2025-11-18) ✅ COMPLETE
- **Challenge**: Excel-based journal imports silently discarded the first data row (causing "unbalanced entry" errors) because the importer skipped the header row, so the first transaction line was treated as metadata.
- **Solution**: Adjusted `JournalEntriesImport` to start at row 1, ensuring the real header row is passed to `JournalEntryImportService` and no transaction lines are dropped; retested `tests/je_daily07112025.xlsx` successfully importing 2,417 entries (Batch #3).
- **Key Learning**: When downstream services expect the header row, the Excel importer must include it; otherwise the first data record is lost and validation falsely fails.
- **Files**: `app/Imports/JournalEntriesImport.php`

### [0008] SAP Sync Preview Cache Size Fix (2025-11-19) ✅ COMPLETE
- **Challenge**: Production SAP sync previews with 4000+ rows failed with "MySQL server has gone away" when caching large datasets (exceeded `max_allowed_packet` limit) via database cache driver.
- **Solution**: Modified `SapJournalSyncService::cachePreview()` to automatically use file-based cache for datasets > 1MB or > 1000 rows, with `retrievePreview()` and `flushPreview()` checking both stores for backward compatibility.
- **Key Learning**: Database cache has strict size limits; file cache can handle much larger serialized payloads. Hybrid approach (size-based store selection) maintains performance for small previews while supporting large datasets without MySQL configuration changes.
- **Files**: `app/Services/SapJournalSyncService.php`

### [0009] Multi-App Session Conflicts Analysis (2025-11-18) ✅ COMPLETE
- **Challenge**: When deployed to XAMPP production server alongside other Laravel apps, all apps became unstable - users frequently logged out accidentally. Other apps were stable before this app deployment.
- **Solution**: Comprehensive analysis identified critical conflicts: shared `sessions` table (default name), shared `cache`/`jobs` tables, cookie name conflicts (based on `APP_NAME`), cookie path set to `/`, and resource-intensive sync operations. Created isolation checklist requiring unique table names (`SESSION_TABLE`, `DB_CACHE_TABLE`, `DB_QUEUE_TABLE`), unique cookie names, app-specific cookie paths, and separate databases ideally.
- **Key Learning**: Multiple Laravel apps sharing the same database MUST use unique table names and cookie names to prevent cross-app session deletion, cache conflicts, and cookie interference. Session garbage collection (lottery) from one app can delete sessions from other apps if they share the same table. Always isolate production apps via unique identifiers or separate databases.
- **Files**: `docs/PRODUCTION-MULTI-APP-ISSUE-ANALYSIS.md`, `config/session.php`, `config/cache.php`, `config/queue.php`

### [0010] Opening Balance Setup Strategy (2025-01-21) ✅ COMPLETE
- **Challenge**: Needed to establish beginning balances for all accounts as of January 1, 2025, while maintaining system integrity and auditability without modifying existing balance calculation logic.
- **Solution**: Implemented standard accounting practice of creating an Opening Balance Journal Entry with `posting_date = 2024-12-31`. Created `OpeningBalanceService` for programmatic creation/validation, artisan command `accounting:create-opening-balance` for CLI setup, and comprehensive documentation. System automatically includes opening balances in all reports since balance calculations filter by `posting_date`.
- **Key Learning**: Opening balance journal entries are superior to storing balances in account tables because they maintain audit trail, require no code changes to existing services, and follow standard accounting practices. Service automatically handles account type logic (ASSET/EXPENSE = debit normal, LIABILITY/EQUITY/REVENUE = credit normal) when converting amounts to debit/credit columns.
- **Files**: `app/Services/OpeningBalanceService.php`, `app/Console/Commands/CreateOpeningBalance.php`, `docs/opening-balance-setup.md`, `docs/examples/opening-balance-example.json`

### [0011] SAP Journal Sync CLI (Scheduled) (2026-03-26) ✅ COMPLETE
- **Challenge**: Needed the same SAP → MySQL journal import as the UI without manual preview/confirm, for hourly/daily Windows Task Scheduler runs.
- **Solution**: Added `php artisan sap:journal-sync` (`SapJournalSyncCommand`) using `resolveDateRange()` + `rowsToImportCollection()` on `SapJournalSyncService`, then `JournalEntryImportService` with required `--user=` for `created_by`. Exit `0` on success (including all duplicates skipped); `1` on failure.
- **Key Learning**: Sharing date resolution and row normalisation in the service keeps web and CLI behaviour aligned; CLI bypasses preview cache by design. Recommended ops pattern: hourly `--range=today` plus daily `--range=yesterday` with skip-duplicates to catch late-posted prior-day `CreateDate` rows.
- **Files**: `app/Console/Commands/SapJournalSyncCommand.php`, `app/Services/SapJournalSyncService.php`, `app/Http/Controllers/Accounting/SapSyncController.php`