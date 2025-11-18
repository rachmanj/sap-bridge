<?php

namespace App\Imports;

use App\Services\JournalEntryImportService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithStartRow;

class JournalEntriesImport implements ToCollection, WithStartRow
{
    protected JournalEntryImportService $service;
    protected array $result = [];
    protected bool $skipDuplicates;
    protected bool $rejectUnbalanced;

    public function __construct(bool $skipDuplicates = true, bool $rejectUnbalanced = true)
    {
        $this->service = new JournalEntryImportService(null, $rejectUnbalanced);
        $this->skipDuplicates = $skipDuplicates;
        $this->rejectUnbalanced = $rejectUnbalanced;
    }

    public function startRow(): int
    {
        return 1;
    }

    public function collection(Collection $rows)
    {
        $this->result = $this->service->import($rows, $this->skipDuplicates);
    }

    public function getResult(): array
    {
        return $this->result;
    }
}
