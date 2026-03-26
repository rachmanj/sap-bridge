# Opening Balance Setup Guide

## Overview

This document explains how to set up beginning balances for accounts when starting the accounting system on **January 1, 2025**.

## Recommended Approach: Opening Balance Journal Entry

The system uses **dynamic balance calculation** from journal entries. To establish beginning balances, create a special **Opening Balance Journal Entry** with `posting_date = 2024-12-31` (or `2025-01-01`).

### Why This Approach?

✅ **Standard Accounting Practice**: Opening balance entries are the standard way to establish beginning balances  
✅ **No Code Changes Required**: Works with existing balance calculation services  
✅ **Fully Auditable**: All beginning balances are visible as a journal entry  
✅ **Automatic Integration**: All reports, statements, and balance calculations automatically include opening balances  
✅ **Flexible**: Can be imported via Excel or created programmatically  

## Implementation Options

### Option 1: Excel Import (Recommended for Bulk Setup)

**Best for**: Setting up beginning balances for many accounts at once

#### Step 1: Prepare Excel File

Create an Excel file with the following columns:

| posting_date | entry_date | tx_num | doc_num | doc_type | account | account_name | debit_amount | credit_amount | description |
|--------------|------------|--------|---------|----------|---------|--------------|--------------|---------------|-------------|
| 2024-12-31 | 2024-12-31 | OB-20241231 | OB-20241231 | Opening Balance | 1010 | Cash | 100000.00 | 0.00 | Opening Balance |
| 2024-12-31 | 2024-12-31 | OB-20241231 | OB-20241231 | Opening Balance | 1020 | Accounts Receivable | 50000.00 | 0.00 | Opening Balance |
| 2024-12-31 | 2024-12-31 | OB-20241231 | OB-20241231 | Opening Balance | 2010 | Accounts Payable | 0.00 | 30000.00 | Opening Balance |
| 2024-12-31 | 2024-12-31 | OB-20241231 | OB-20241231 | Opening Balance | 3010 | Retained Earnings | 0.00 | 120000.00 | Opening Balance |

**Important Notes:**
- All rows must have the **same `tx_num`** (e.g., `OB-20241231`) to group them as one journal entry
- Use `posting_date = 2024-12-31` (or `2025-01-01`) to ensure it's included in opening balance calculations
- Set `doc_type = 'Opening Balance'` for easy identification
- **The entry MUST be balanced**: Total debits = Total credits
- Use `account` column with account codes (e.g., `1010`, `1020`)
- For **ASSET** and **EXPENSE** accounts: Use `debit_amount` for positive balances
- For **LIABILITY**, **EQUITY**, and **REVENUE** accounts: Use `credit_amount` for positive balances

#### Step 2: Import via UI

1. Navigate to **Accounting > Journal Entries > Import**
2. Upload your Excel file
3. Ensure "Reject unbalanced entries" is checked
4. Click "Import"
5. Verify the import summary shows 1 entry imported

#### Step 3: Verify Opening Balance

1. Navigate to **Accounting > Financial Statements > Trial Balance**
2. Set date to `2025-01-01` or later
3. Verify all accounts show correct beginning balances

### Option 2: Artisan Command (Programmatic Creation)

**Best for**: Automated setup, validation, or integration with other systems

Use the `OpeningBalanceService` to create opening balance entries programmatically:

```php
use App\Services\OpeningBalanceService;

$service = new OpeningBalanceService();

$balances = [
    ['account_code' => '1010', 'amount' => 100000.00, 'description' => 'Opening Balance - Cash'],
    ['account_code' => '1020', 'amount' => 50000.00, 'description' => 'Opening Balance - AR'],
    ['account_code' => '2010', 'amount' => -30000.00, 'description' => 'Opening Balance - AP'], // Negative for liability
    ['account_code' => '3010', 'amount' => -120000.00, 'description' => 'Opening Balance - Retained Earnings'],
];

// Validate first
$validation = $service->validateOpeningBalance($balances);
if (!$validation['is_valid']) {
    // Handle errors
    dd($validation['errors']);
}

// Create entry
$result = $service->createOpeningBalanceEntry(
    $balances,
    '2024-12-31', // posting_date
    auth()->id() // user_id
);

if ($result['success']) {
    echo "Opening balance created: {$result['tx_num']}\n";
} else {
    echo "Error: {$result['message']}\n";
}
```

**Note**: The service automatically handles account type logic:
- For **ASSET/EXPENSE**: Positive amount = debit, negative = credit
- For **LIABILITY/EQUITY/REVENUE**: Positive amount = credit, negative = debit

### Option 3: Manual Entry via Database (Not Recommended)

While technically possible, manual database entry is error-prone and not recommended. Use Excel import or the service instead.

## Account Type Balance Rules

When setting up opening balances, remember:

| Account Type | Normal Balance | Opening Balance Entry |
|--------------|----------------|----------------------|
| **ASSET** | Debit | Use `debit_amount` for positive balances |
| **LIABILITY** | Credit | Use `credit_amount` for positive balances |
| **EQUITY** | Credit | Use `credit_amount` for positive balances |
| **REVENUE** | Credit | Use `credit_amount` for positive balances |
| **EXPENSE** | Debit | Use `debit_amount` for positive balances |

## Validation Checklist

Before finalizing opening balances:

- [ ] **Balanced Entry**: Total debits = Total credits
- [ ] **All Accounts Exist**: All account codes exist in Chart of Accounts
- [ ] **Correct Account Types**: Balances match account type normal balances
- [ ] **Posting Date**: Use `2024-12-31` or `2025-01-01`
- [ ] **Unique Transaction**: Use unique `tx_num` (e.g., `OB-20241231`)
- [ ] **Trial Balance Verification**: Run Trial Balance report to verify balances

## Example: Complete Opening Balance Entry

### Scenario
Starting balances as of December 31, 2024:
- Cash: $100,000 (Asset - Debit)
- Accounts Receivable: $50,000 (Asset - Debit)
- Inventory: $75,000 (Asset - Debit)
- Accounts Payable: $30,000 (Liability - Credit)
- Long-term Debt: $100,000 (Liability - Credit)
- Retained Earnings: $95,000 (Equity - Credit)

### Excel Format

```
posting_date | entry_date | tx_num | doc_num | doc_type | account | account_name | debit_amount | credit_amount | description
2024-12-31 | 2024-12-31 | OB-20241231 | OB-20241231 | Opening Balance | 1010 | Cash | 100000.00 | 0.00 | Opening Balance
2024-12-31 | 2024-12-31 | OB-20241231 | OB-20241231 | Opening Balance | 1020 | Accounts Receivable | 50000.00 | 0.00 | Opening Balance
2024-12-31 | 2024-12-31 | OB-20241231 | OB-20241231 | Opening Balance | 1030 | Inventory | 75000.00 | 0.00 | Opening Balance
2024-12-31 | 2024-12-31 | OB-20241231 | OB-20241231 | Opening Balance | 2010 | Accounts Payable | 0.00 | 30000.00 | Opening Balance
2024-12-31 | 2024-12-31 | OB-20241231 | OB-20241231 | Opening Balance | 2020 | Long-term Debt | 0.00 | 100000.00 | Opening Balance
2024-12-31 | 2024-12-31 | OB-20241231 | OB-20241231 | Opening Balance | 3010 | Retained Earnings | 0.00 | 95000.00 | Opening Balance
```

**Total Debit**: $225,000  
**Total Credit**: $225,000  
**Balanced**: ✅ Yes

## Troubleshooting

### Issue: "Unbalanced entry" error
**Solution**: Ensure total debits = total credits. Check that all account types are using correct debit/credit columns.

### Issue: "Account not found" error
**Solution**: Verify all account codes exist in Chart of Accounts. Import Chart of Accounts first if needed.

### Issue: Opening balances not showing in reports
**Solution**: 
1. Verify `posting_date` is `2024-12-31` or earlier
2. Check that journal entry status is `posted`
3. Ensure report date range includes the opening balance date

### Issue: Wrong balance direction
**Solution**: Remember account type normal balances:
- Assets/Expenses: Positive = Debit
- Liabilities/Equity/Revenue: Positive = Credit

## Related Documentation

- [Journal Accounting System Design](./journal-accounting-system-design.md)
- [Account Statement API](./api-account-statements.md)
- [Architecture Documentation](./architecture.md)

## Service Reference

The `OpeningBalanceService` provides:

- `createOpeningBalanceEntry(array $balances, string $postingDate, ?int $userId)`: Creates opening balance journal entry
- `validateOpeningBalance(array $balances)`: Validates balances before creation
- `getExistingOpeningBalance(string $postingDate)`: Checks if opening balance already exists

See `app/Services/OpeningBalanceService.php` for full implementation.

