<?php

namespace App\Imports;

use App\Services\AccountImportService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithStartRow;

class AccountsImport implements ToCollection, WithStartRow
{
    protected AccountImportService $service;
    protected array $result = [];

    public function __construct()
    {
        $this->service = new AccountImportService();
    }

    public function startRow(): int
    {
        return 2;
    }

    public function collection(Collection $rows)
    {
        $this->result = $this->service->import($rows);
    }

    public function getResult(): array
    {
        return $this->result;
    }
}
