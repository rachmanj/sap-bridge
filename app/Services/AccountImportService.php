<?php

namespace App\Services;

use App\Models\Account;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AccountImportService
{
    protected array $accountCache = [];
    protected array $errors = [];
    protected int $imported = 0;
    protected int $updated = 0;

    public function import(Collection $rows): array
    {
        $this->accountCache = [];
        $this->errors = [];
        $this->imported = 0;
        $this->updated = 0;

        DB::beginTransaction();

        try {
            $accounts = $this->prepareAccounts($rows);
            $sortedAccounts = $this->sortByHierarchy($accounts);

            foreach ($sortedAccounts as $accountData) {
                $this->createOrUpdateAccount($accountData);
            }

            DB::commit();

            return [
                'success' => true,
                'imported' => $this->imported,
                'updated' => $this->updated,
                'errors' => $this->errors,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Account import failed: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage(),
                'errors' => $this->errors,
            ];
        }
    }

    protected function prepareAccounts(Collection $rows): array
    {
        $accounts = [];

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;

            if (empty($row[0]) || empty($row[1])) {
                continue;
            }

            $code = trim((string) $row[0]);
            $name = trim((string) $row[1]);
            $accountType = $this->determineAccountType($row[2] ?? null, $code);
            $parentCode = !empty($row[3]) ? trim((string) $row[3]) : null;
            $sapB1Code = !empty($row[4]) ? trim((string) $row[4]) : null;
            $isActive = isset($row[5]) ? (bool) $row[5] : true;
            $description = !empty($row[6]) ? trim((string) $row[6]) : null;

            if (empty($code) || empty($name)) {
                $this->errors[] = "Row {$rowNumber}: Missing code or name";
                continue;
            }

            if (!in_array($accountType, ['ASSET', 'LIABILITY', 'EQUITY', 'REVENUE', 'EXPENSE'])) {
                $this->errors[] = "Row {$rowNumber}: Invalid account type '{$accountType}'";
                continue;
            }

            $accounts[] = [
                'code' => $code,
                'name' => $name,
                'account_type' => $accountType,
                'parent_code' => $parentCode,
                'sap_b1_code' => $sapB1Code,
                'is_active' => $isActive,
                'description' => $description,
                'row_number' => $rowNumber,
            ];
        }

        return $accounts;
    }

    protected function determineAccountType($type, string $code): string
    {
        if (!empty($type)) {
            $type = strtoupper(trim((string) $type));
            if (in_array($type, ['ASSET', 'LIABILITY', 'EQUITY', 'REVENUE', 'EXPENSE'])) {
                return $type;
            }
        }

        $firstDigit = substr($code, 0, 1);
        return match ($firstDigit) {
            '1' => 'ASSET',
            '2' => 'LIABILITY',
            '3' => 'EQUITY',
            '4' => 'REVENUE',
            '5', '6', '7', '8', '9' => 'EXPENSE',
            default => 'ASSET',
        };
    }

    protected function sortByHierarchy(array $accounts): array
    {
        usort($accounts, function ($a, $b) {
            if ($a['parent_code'] === null && $b['parent_code'] !== null) {
                return -1;
            }
            if ($a['parent_code'] !== null && $b['parent_code'] === null) {
                return 1;
            }
            return strcmp($a['code'], $b['code']);
        });

        return $accounts;
    }

    protected function createOrUpdateAccount(array $data): void
    {
        $account = Account::where('code', $data['code'])->first();

        $parentId = null;
        if ($data['parent_code']) {
            $parent = $this->getAccountByCode($data['parent_code']);
            if (!$parent) {
                $this->errors[] = "Row {$data['row_number']}: Parent account '{$data['parent_code']}' not found";
                return;
            }
            $parentId = $parent->id;
        }

        $level = $this->calculateLevel($parentId);

        $accountData = [
            'name' => $data['name'],
            'account_type' => $data['account_type'],
            'parent_id' => $parentId,
            'level' => $level,
            'is_active' => $data['is_active'],
            'sap_b1_code' => $data['sap_b1_code'],
            'description' => $data['description'],
        ];

        if ($account) {
            $account->update($accountData);
            $this->updated++;
        } else {
            $account = Account::create(array_merge(['code' => $data['code']], $accountData));
            $this->imported++;
        }

        $this->accountCache[$data['code']] = $account;
    }

    protected function getAccountByCode(string $code): ?Account
    {
        if (isset($this->accountCache[$code])) {
            return $this->accountCache[$code];
        }

        $account = Account::where('code', $code)->first();
        if ($account) {
            $this->accountCache[$code] = $account;
        }

        return $account;
    }

    protected function calculateLevel(?int $parentId): int
    {
        if ($parentId === null) {
            return 1;
        }

        $parent = Account::find($parentId);
        return $parent ? $parent->level + 1 : 1;
    }
}

