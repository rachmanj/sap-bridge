<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JournalEntryLine extends Model
{
    protected $fillable = [
        'journal_entry_id',
        'account_id',
        'line_number',
        'description',
        'unit_no',
        'project_code',
        'department_name',
        'debit_amount',
        'credit_amount',
        'fc_debit_amount',
        'fc_credit_amount',
        'fc_currency_code',
    ];

    protected function casts(): array
    {
        return [
            'line_number' => 'integer',
            'debit_amount' => 'decimal:2',
            'credit_amount' => 'decimal:2',
            'fc_debit_amount' => 'decimal:2',
            'fc_credit_amount' => 'decimal:2',
        ];
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function scopeByAccount($query, int $accountId)
    {
        return $query->where('account_id', $accountId);
    }

    public function scopeByProject($query, string $projectCode)
    {
        return $query->where('project_code', $projectCode);
    }

    public function scopeByDepartment($query, string $department)
    {
        return $query->where('department_name', $department);
    }

    public function scopeByUnit($query, string $unitNo)
    {
        return $query->where('unit_no', $unitNo);
    }

    public function scopeDebits($query)
    {
        return $query->where('debit_amount', '>', 0);
    }

    public function scopeCredits($query)
    {
        return $query->where('credit_amount', '>', 0);
    }

    public function getAmountAttribute(): float
    {
        return $this->debit_amount > 0 ? $this->debit_amount : -$this->credit_amount;
    }
}
