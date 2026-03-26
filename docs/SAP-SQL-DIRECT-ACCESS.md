# SAP B1 Direct SQL Server Access

## Date: 2025-11-13

**Last updated**: 2026-03-26 (SAP journal sync CLI / Task Scheduler documentation)

## Overview

To overcome OData limitations (field name mismatches, UDFs not exposed, complex joins), we've implemented direct SQL Server access to execute the exact SQL query from `list_ITO.sql`.

## Configuration

Add these environment variables to your `.env` file:

```env
# SAP SQL Server Direct Access
SAP_SQL_HOST=arkasrv2
SAP_SQL_PORT=1433
SAP_SQL_DATABASE=your_sap_database_name
SAP_SQL_USERNAME=your_sql_username
SAP_SQL_PASSWORD=your_sql_password
```

**Note**: If not specified, it will fall back to using `SAP_SERVER_URL`, `SAP_DB_NAME`, `SAP_USER`, and `SAP_PASSWORD` from the existing SAP configuration.

## Database Connection

The connection is configured in `config/database.php` as `sap_sql`:

```php
'sap_sql' => [
    'driver' => 'sqlsrv',
    'host' => env('SAP_SQL_HOST', env('SAP_SERVER_URL')),
    'port' => env('SAP_SQL_PORT', '1433'),
    'database' => env('SAP_SQL_DATABASE', env('SAP_DB_NAME')),
    'username' => env('SAP_SQL_USERNAME', env('SAP_USER')),
    'password' => env('SAP_SQL_PASSWORD', env('SAP_PASSWORD')),
    'charset' => 'utf8',
    'prefix' => '',
    'prefix_indexes' => true,
    'options' => [
        'TrustServerCertificate' => true, // For development
    ],
],
```

## Implementation

### Service Method

`SapService::executeItoSqlQuery($startDate, $endDate)` executes the exact SQL query from `list_ITO.sql`:

- Uses parameterized queries for safety
- Executes on the `sap_sql` connection
- Returns results matching the SQL query structure exactly
- Includes all filters: `CreateDate`, `U_MIS_TransferType = 'OUT'`, warehouse join condition

### Sync Job Priority

The `SyncSapItoDocumentsJob` now tries methods in this order:

1. **SQL Server Direct Query** (new, most accurate)
2. OData Entity Query (fallback)
3. Query Execution via Service Layer (fallback)

### SAP Journal Sync UI

- `SapJournalSyncService` executes `database/je_daily.sql` over the same `sap_sql` connection, normalises the payload, and caches preview data for confirmation.
- `SapSyncController` + `resources/views/accounting/journal-entries/sap-sync.blade.php` provide the AdminLTE UI under Accounting → Import → SAP-Sync, with date presets, preview summary, confirmation options, and batch rollback.

### SAP Journal Sync CLI (scheduled runs)

For unattended imports (e.g. Windows Task Scheduler), use the same pipeline without preview cache:

```bash
php artisan sap:journal-sync --user=1 --range=today -n
php artisan sap:journal-sync --user=1 --range=yesterday -n
```

- **`--user=`** (required): local user id for `created_by` on imported journal entries (use a dedicated “SAP Sync” user in production).
- **`--range=`**: `today` (default), `yesterday`, or `custom` (requires `--start=` and `--end=` as `Y-m-d`).
- **`--no-skip-duplicates`**: import even when `tx_num` exists (default: skip duplicates, same as UI).
- **`--no-reject-unbalanced`**: allow unbalanced entries with warnings (default: reject, same as UI).
- Exit **`0`** when the run finishes successfully (including zero new rows / all skipped); **`1`** on fetch or import failure.

Recommended pattern: **hourly** `--range=today` plus **once daily** `--range=yesterday` so late-posted prior-day SAP rows (same `CreateDate`) are picked up; duplicates are skipped automatically.

## Benefits

✅ **100% Accuracy**: Matches SQL Query 5 results exactly  
✅ **All Filters Work**: `CreateDate`, `U_MIS_TransferType`, warehouse join  
✅ **Complete Data**: All fields from SQL query available  
✅ **No Field Mapping Issues**: Direct SQL field names  

## Requirements

- PHP `sqlsrv` extension installed
- Network access to SAP SQL Server
- SQL Server credentials with read access to `OWTR`, `WTR1`, `OITW`, etc.

## Testing

Test the SQL connection:

```bash
php artisan tinker
```

```php
DB::connection('sap_sql')->select('SELECT TOP 1 * FROM OWTR');
```

Test the sync:

```bash
php artisan sap:test-sync 2025-11-01 2025-11-12 --sync
```

## Security Considerations

- Use read-only SQL user if possible
- Store credentials securely in `.env` (never commit)
- Consider using encrypted connections in production
- Review SQL user permissions regularly

## Related Files

- `config/database.php` - Database connection configuration
- `app/Services/SapService.php` - `executeItoSqlQuery()` method
- `app/Services/SapJournalSyncService.php` - Executes `je_daily.sql` for journal entry sync (web preview + CLI import)
- `app/Console/Commands/SapJournalSyncCommand.php` - `sap:journal-sync` for scheduled/Task Scheduler runs
- `app/Jobs/SyncSapItoDocumentsJob.php` - Updated to use SQL first
- `app/Http/Controllers/Accounting/SapSyncController.php`
- `resources/views/accounting/journal-entries/sap-sync.blade.php`
- `database/list_ITO.sql` - Source SQL query
- `database/je_daily.sql` - Journal entry SQL extracted from SAP B1

