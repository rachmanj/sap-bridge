<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class JournalEntry extends Model
{
    protected $fillable = [
        'entry_date',
        'posting_date',
        'tx_num',
        'doc_num',
        'doc_type',
        'description',
        'project_code',
        'status',
        'sap_user',
        'user_name',
        'created_by_user_id',
        'batch_number',
        'total_debit',
        'total_credit',
        'is_balanced',
        'sap_b1_doc_entry',
        'sap_b1_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'entry_date' => 'date',
            'posting_date' => 'date',
            'total_debit' => 'decimal:2',
            'total_credit' => 'decimal:2',
            'is_balanced' => 'boolean',
            'sap_b1_synced_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (JournalEntry $entry) {
            if ($entry->isDirty(['total_debit', 'total_credit'])) {
                $entry->is_balanced = abs($entry->total_debit - $entry->total_credit) < 0.01;
            }
        });
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JournalEntryLine::class)->orderBy('line_number');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function scopePosted($query)
    {
        return $query->where('status', 'posted');
    }

    public function scopeByProject($query, string $projectCode)
    {
        return $query->where('project_code', $projectCode);
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('posting_date', [$startDate, $endDate]);
    }

    public function scopeByTxNum($query, string $txNum)
    {
        return $query->where('tx_num', $txNum);
    }

    public function calculateTotals(): void
    {
        $totals = $this->lines()
            ->selectRaw('SUM(debit_amount) as total_debit, SUM(credit_amount) as total_credit')
            ->first();

        $this->total_debit = $totals->total_debit ?? 0;
        $this->total_credit = $totals->total_credit ?? 0;
        $this->is_balanced = abs($this->total_debit - $this->total_credit) < 0.01;
        $this->save();
    }

    public function isBalanced(): bool
    {
        return abs($this->total_debit - $this->total_credit) < 0.01;
    }
}
