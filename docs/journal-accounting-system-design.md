**Purpose**: Design document for Journal Entries & Accounting System
**Last Updated**: 2025-11-13
**Status**: Design Phase - Pending Approval

# Journal Entries & Accounting System - Design Document

## Overview

This document outlines the design for a comprehensive journal entry and accounting system that will:
1. Import journal entries from Excel files (SAP B1 exports)
2. Support financial statement generation (Balance Sheet, P&L)
3. Generate account statements
4. Provide multi-dimensional dashboard analytics
5. Prepare for SAP B1 integration

---

## 1. Database Schema Design

### 1.1 Accounts Table

**Purpose**: Master data for chart of accounts, supporting hierarchical structure and SAP B1 integration.

```sql
accounts
├── id (bigint, PK)
├── code (varchar(50), unique, indexed)          -- Account code (e.g., "11501004")
├── name (varchar(255))                          -- Account name (e.g., "Inventories - Sparepart")
├── account_type (enum)                          -- ASSET, LIABILITY, EQUITY, REVENUE, EXPENSE
├── parent_id (bigint, FK -> accounts.id, nullable) -- For hierarchical chart
├── level (tinyint)                              -- Hierarchy level (1=main, 2=sub, etc.)
├── is_active (boolean, default true)
├── sap_b1_code (varchar(50), nullable, indexed) -- SAP B1 account code for sync
├── sap_b1_synced_at (timestamp, nullable)       -- Last sync timestamp
├── description (text, nullable)
├── created_at (timestamp)
└── updated_at (timestamp)
```

**Key Design Decisions**:
- **Hierarchical Structure**: Self-referencing `parent_id` supports account grouping (e.g., "1.1.5.0.1.0.0.4" structure)
- **Account Types**: Required for Balance Sheet (Assets/Liabilities/Equity) vs P&L (Revenue/Expense) classification
- **SAP B1 Integration**: `sap_b1_code` and `sap_b1_synced_at` prepare for bidirectional sync
- **Code Uniqueness**: Account codes must be unique for proper reporting

**Indexes**:
- `code` (unique)
- `account_type`
- `parent_id`
- `sap_b1_code`
- Composite: `(account_type, is_active)`

---

### 1.2 Journal Entries Table (Enhanced)

**Purpose**: Header record for each accounting transaction.

```sql
journal_entries
├── id (bigint, PK)
├── entry_date (date, indexed)                   -- create_date from Excel
├── posting_date (date, indexed)                 -- posting_date from Excel
├── tx_num (varchar(255), indexed)               -- Transaction number
├── doc_num (varchar(255), indexed)              -- Document number
├── doc_type (varchar(255))                      -- Document type (e.g., "Goods Issue")
├── description (varchar(255), nullable)         -- General description/remarks
├── project_code (varchar(50), indexed)          -- Project identifier (e.g., "022C", "021C")
├── status (enum: 'draft','posted','reversed')   -- Default: 'posted' for imports
├── sap_user (varchar(255))                      -- user_code from Excel
├── user_name (varchar(255))                     -- user_name from Excel (NEW)
├── created_by_user_id (bigint, FK -> users.id)  -- System user who imported
├── batch_number (int, nullable)                 -- Import batch identifier
├── sap_b1_doc_entry (int, nullable)             -- SAP B1 document entry number
├── sap_b1_synced_at (timestamp, nullable)       -- Last sync to SAP B1
├── total_debit (decimal(15,2), default 0)       -- Calculated sum of line debits
├── total_credit (decimal(15,2), default 0)      -- Calculated sum of line credits
├── is_balanced (boolean, default false)         -- Validation flag
├── created_at (timestamp)
└── updated_at (timestamp)
```

**Key Design Decisions**:
- **Dual Date Fields**: `entry_date` (when created) vs `posting_date` (accounting period) - critical for period-based reporting
- **Project Code at Header**: Supports project-level financial analysis
- **Batch Number**: Tracks which import batch created this entry (useful for audit/rollback)
- **Balance Validation**: `total_debit`, `total_credit`, `is_balanced` ensure data integrity
- **SAP B1 Fields**: `sap_b1_doc_entry` stores SAP document reference for sync

**Indexes**:
- `tx_num`
- `doc_num`
- `posting_date`
- `entry_date`
- `project_code`
- `status`
- `batch_number`
- Composite: `(posting_date, status)`

---

### 1.3 Journal Entry Lines Table

**Purpose**: Detail lines for each journal entry (debit/credit pairs).

```sql
journal_entry_lines
├── id (bigint, PK)
├── journal_entry_id (bigint, FK -> journal_entries.id, indexed)
├── account_id (bigint, FK -> accounts.id, indexed) -- Links to accounts table
├── line_number (tinyint)                         -- Sequence within entry (1, 2, 3...)
├── description (text, nullable)                  -- Line description/remarks
├── unit_no (varchar(255), indexed)               -- Unit identifier (e.g., "ADT 015", "TR 009")
├── project_code (varchar(50), indexed)           -- Project code (redundant but indexed for performance)
├── department_name (varchar(255), indexed)       -- Department (e.g., "Plant")
├── debit_amount (decimal(15,2), default 0)       -- Debit amount
├── credit_amount (decimal(15,2), default 0)      -- Credit amount
├── fc_debit_amount (decimal(15,2), default 0)    -- Foreign currency debit
├── fc_credit_amount (decimal(15,2), default 0)   -- Foreign currency credit
├── fc_currency_code (varchar(3), nullable)       -- Currency code (e.g., "USD")
├── created_at (timestamp)
└── updated_at (timestamp)
```

**Key Design Decisions**:
- **Account Foreign Key**: Links to `accounts` table for proper account statements
- **Line Number**: Maintains order of lines within entry
- **Multi-dimensional Fields**: `unit_no`, `project_code`, `department_name` indexed for dashboard filtering
- **Redundant Project Code**: Stored at line level for performance (avoids joins in queries)
- **Foreign Currency Support**: `fc_*` fields support multi-currency reporting

**Indexes**:
- `journal_entry_id`
- `account_id`
- `unit_no`
- `project_code`
- `department_name`
- Composite: `(account_id, posting_date)` via join for account statements
- Composite: `(project_code, department_name, unit_no)` for multi-dimensional queries

---

## 2. Chart of Accounts Structure

### 2.1 Account Type Classification

**Required for Financial Statements**:

| Account Type | Balance Sheet | P&L Statement | Normal Balance |
|-------------|---------------|---------------|----------------|
| ASSET       | ✅ Assets     | ❌            | Debit          |
| LIABILITY   | ✅ Liabilities| ❌            | Credit         |
| EQUITY      | ✅ Equity     | ❌            | Credit         |
| REVENUE     | ❌            | ✅ Revenue    | Credit         |
| EXPENSE     | ❌            | ✅ Expenses   | Debit          |

### 2.2 Account Code Structure

**Example from Excel**:
- `11501004` = "Inventories - Sparepart" (Asset)
- `51114002` = "Workshop - Consumable" (Expense)
- `26105002` = "Control Fuel - 021C" (Asset/Expense depending on context)

**Recommendation**: Support flexible code formats (numeric, alphanumeric) as SAP B1 may vary.

### 2.3 Chart of Accounts Import Options

**Option A: Excel/CSV Import** (Recommended for initial setup)
- Format: `code, name, account_type, parent_code, sap_b1_code`
- Import via Laravel Excel
- Auto-create hierarchy from parent_code

**Option B: Database Seeder**
- Create `AccountSeeder` class
- You provide account data in array format
- Run: `php artisan db:seed --class=AccountSeeder`

**Option C: Manual Entry UI**
- Admin interface to add/edit accounts
- Supports gradual account setup

**Recommendation**: Start with **Option A** (Excel import) for bulk import, then **Option C** (UI) for maintenance.

**Question for You**: 
- What format is your chart of accounts in? (Excel, CSV, text list, SAP B1 export?)
- How many accounts approximately?
- Do you have account type classifications already?

---

## 3. Excel Import Workflow Design

### 3.1 Import Process Flow

```
1. User uploads Excel file
   ↓
2. Validate file format (columns, data types)
   ↓
3. Parse Excel rows
   ↓
4. Group rows by tx_num or doc_num (identify entries)
   ↓
5. For each entry:
   a. Validate balanced (total debit = total credit)
   b. Lookup/create accounts by code
   c. Create journal_entry record
   d. Create journal_entry_lines records
   ↓
6. Calculate totals and validate balance
   ↓
7. Commit transaction or rollback on error
   ↓
8. Return import summary (success count, errors, warnings)
```

### 3.2 Excel Column Mapping

| Excel Column      | Database Field              | Table           | Transformation |
|-------------------|----------------------------|-----------------|----------------|
| create_date       | entry_date                 | journal_entries | Parse date (DD.MM.YYYY → YYYY-MM-DD) |
| posting_date      | posting_date               | journal_entries | Parse date (DD.MM.YYYY → YYYY-MM-DD) |
| tx_num            | tx_num                     | journal_entries | String |
| doc_num           | doc_num                    | journal_entries | String |
| doc_type          | doc_type                   | journal_entries | String |
| project_code      | project_code               | journal_entries | String |
| department        | department_name            | journal_entry_lines | String |
| account           | account_id (via lookup)    | journal_entry_lines | Lookup accounts.code |
| account_name      | (stored in accounts.name)  | accounts         | Create/update account |
| debit             | debit_amount               | journal_entry_lines | Decimal |
| credit            | credit_amount              | journal_entry_lines | Decimal |
| fc_debit          | fc_debit_amount            | journal_entry_lines | Decimal |
| fc_credit         | fc_credit_amount           | journal_entry_lines | Decimal |
| unit_no           | unit_no                    | journal_entry_lines | String |
| remarks           | description                | journal_entry_lines | Text |
| user_code         | sap_user                   | journal_entries | String |
| user_name         | user_name                  | journal_entries | String |

### 3.3 Import Validation Rules

1. **Required Fields**: `posting_date`, `tx_num`, `doc_num`, `account`, `debit` or `credit`
2. **Balance Validation**: For each `tx_num`, sum of debits = sum of credits
3. **Account Validation**: Account code must exist in `accounts` table (or auto-create if not)
4. **Date Validation**: Dates must be valid and in correct format
5. **Duplicate Prevention**: Check if `tx_num` already exists (skip or update based on setting)

### 3.4 Import Service Architecture

**Class Structure**:
```
app/Services/Journal/
├── JournalImportService.php          -- Main import orchestrator
├── ExcelParserService.php            -- Excel file parsing
├── JournalEntryValidator.php         -- Validation logic
└── AccountResolverService.php        -- Account lookup/creation
```

**Queue Support**: Large imports (>1000 rows) should use Laravel queues for background processing.

---

## 4. Reporting Foundation Design

### 4.1 Financial Statements

#### Balance Sheet
**Query Logic**:
```sql
-- Assets
SELECT account_type, SUM(debit_amount - credit_amount) as balance
FROM journal_entry_lines
JOIN accounts ON journal_entry_lines.account_id = accounts.id
WHERE accounts.account_type = 'ASSET'
AND posting_date <= :report_date
GROUP BY account_type, account_id

-- Liabilities & Equity
SELECT account_type, SUM(credit_amount - debit_amount) as balance
WHERE accounts.account_type IN ('LIABILITY', 'EQUITY')
```

**Requirements**:
- Filter by `posting_date` (as of date)
- Group by account hierarchy
- Support comparative periods (current vs previous period)

#### Profit & Loss Statement
**Query Logic**:
```sql
-- Revenue
SELECT SUM(credit_amount - debit_amount) as revenue
WHERE account_type = 'REVENUE'
AND posting_date BETWEEN :start_date AND :end_date

-- Expenses
SELECT SUM(debit_amount - credit_amount) as expenses
WHERE account_type = 'EXPENSE'
AND posting_date BETWEEN :start_date AND :end_date
```

**Requirements**:
- Filter by date range (`posting_date`)
- Group by account or account category
- Support monthly, quarterly, annual periods

### 4.2 Account Statements

**Query Logic**:
```sql
SELECT 
    posting_date,
    doc_num,
    description,
    debit_amount,
    credit_amount,
    (SUM(debit_amount) OVER (ORDER BY posting_date, id) - 
     SUM(credit_amount) OVER (ORDER BY posting_date, id)) as running_balance
FROM journal_entry_lines
WHERE account_id = :account_id
AND posting_date BETWEEN :start_date AND :end_date
ORDER BY posting_date, id
```

**Requirements**:
- Filter by account, date range
- Show running balance
- Support opening balance calculation
- Export to PDF/Excel
- Provide JSON API access via `GET /api/account-statements` (API key header `x-sap-bridge-api-key`, max 6-month range, payload mirrors internal service)

### 4.3 Multi-Dimensional Dashboard

**Dimensions**:
- **Project**: Filter by `project_code` (e.g., "022C", "021C")
- **Department**: Filter by `department_name` (e.g., "Plant")
- **Unit**: Filter by `unit_no` (e.g., "ADT 015", "TR 009")
- **Account Type**: Filter by account classification
- **Date Range**: Filter by `posting_date`

**Dashboard Cards**:
1. **Total Debits/Credits** (by dimension)
2. **Top Accounts** (by amount)
3. **Project Summary** (total by project)
4. **Department Summary** (total by department)
5. **Unit Summary** (total by unit)
6. **Account Type Breakdown** (pie chart)
7. **Monthly Trends** (line chart)

**Performance Considerations**:
- Use materialized views or cached aggregations for large datasets
- Index all dimension fields
- Consider summary tables for frequently accessed metrics

---

## 5. SAP B1 Integration Considerations

### 5.1 Data Mapping

**SAP B1 → SAP-Bridge**:
- SAP B1 Journal Entry → `journal_entries` + `journal_entry_lines`
- SAP B1 Account Code → `accounts.sap_b1_code`
- SAP B1 Document Entry → `journal_entries.sap_b1_doc_entry`

**SAP-Bridge → SAP B1**:
- Export journal entries via SAP B1 DI API
- Map `accounts.code` → SAP B1 account code
- Handle sync conflicts (which system is source of truth?)

### 5.2 Sync Strategy

**Option A: One-Way Import** (Initial)
- SAP B1 → SAP-Bridge only
- SAP-Bridge is read-only reporting system
- Excel imports from SAP B1 exports

**Option B: Bidirectional Sync** (Future)
- Real-time or scheduled sync
- Conflict resolution rules
- Audit trail of sync operations

**Recommendation**: Start with **Option A**, plan for **Option B** in schema design.

### 5.3 Schema Preparation

**Fields Already Included**:
- `accounts.sap_b1_code` - SAP account code mapping
- `accounts.sap_b1_synced_at` - Sync timestamp
- `journal_entries.sap_b1_doc_entry` - SAP document reference
- `journal_entries.sap_b1_synced_at` - Sync timestamp

**Additional Considerations**:
- May need `sync_status` enum field (pending, synced, failed)
- May need `sync_error_message` for failed syncs
- Consider separate `sync_logs` table for audit trail

---

## 6. Implementation Phases

### Phase 1: Foundation (Current)
- ✅ Create migrations for accounts, journal_entries, journal_entry_lines
- ✅ Create models with relationships
- ✅ Install Laravel Excel
- ✅ Create import service structure

### Phase 2: Import Functionality
- Excel import service implementation
- Account auto-creation during import
- Validation and error handling
- Import UI (upload form, progress, results)

### Phase 3: Chart of Accounts
- Account import/seeder
- Account management UI (CRUD)
- Account hierarchy display

### Phase 4: Reporting Foundation
- Account statement generation
- Basic financial statement queries
- Export functionality (PDF/Excel)

### Phase 5: Dashboard
- Multi-dimensional analytics
- Dashboard UI with charts
- Filtering and drill-down

### Phase 6: SAP B1 Integration
- SAP B1 DI API integration
- Sync service implementation
- Conflict resolution

---

## 7. Open Questions & Decisions Needed

### 7.1 Chart of Accounts
- **Q**: What format is your chart of accounts? (Excel, CSV, text, SAP B1 export?)
- **Q**: How many accounts approximately?
- **Q**: Do you have account type classifications? (ASSET, LIABILITY, etc.)
- **Q**: Do accounts have parent-child relationships? (hierarchical structure)

### 7.2 Import Behavior
- **Q**: If `tx_num` already exists, should we skip, update, or create duplicate?
- **Q**: If account code doesn't exist, auto-create or reject import?
- **Q**: Should imports be queued for large files, or synchronous?

### 7.3 Date Handling
- **Q**: Excel date format is "DD.MM.YYYY" - is this consistent?
- **Q**: What timezone should dates use? (Asia/Singapore per memory?)

### 7.4 Reporting
- **Q**: What date range is typical for reports? (monthly, quarterly, annual?)
- **Q**: Do you need comparative periods? (current vs previous period)
- **Q**: What currency for reports? (base currency, or multi-currency?)

### 7.5 SAP B1 Integration
- **Q**: What SAP B1 version?
- **Q**: Do you have SAP B1 DI API credentials/access?
- **Q**: Initial sync strategy: one-way import or bidirectional?

---

## 8. Next Steps

1. **Review this design document** - Confirm approach and answer open questions
2. **Provide chart of accounts** - Format and structure
3. **Approve schema changes** - Especially `user_name` addition and `accounts` table
4. **Begin Phase 1 implementation** - Migrations, models, Laravel Excel setup

---

**Document Status**: Awaiting review and approval before implementation begins.

