<?php

namespace App\Services;

use App\Models\JournalEntry;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class SapJournalSyncService
{
    public const PREVIEW_CACHE_PREFIX = 'sap_sync_preview_';
    public const PREVIEW_TTL_MINUTES = 30;

    protected const HEADER = [
        'create_date',
        'posting_date',
        'tx_num',
        'doc_num',
        'doc_type',
        'project_code',
        'department',
        'account',
        'account_name',
        'debit',
        'credit',
        'fc_debit',
        'fc_credit',
        'unit_no',
        'remarks',
        'user_code',
        'user_name',
    ];

    /**
     * @return array{0: Carbon, 1: Carbon, 2: string}
     */
    public function resolveDateRange(string $range, ?string $customStart, ?string $customEnd): array
    {
        $tz = config('app.timezone', 'Asia/Singapore');
        $now = now()->setTimezone($tz);

        return match ($range) {
            'today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay(), 'Today'],
            'yesterday' => [
                $now->copy()->subDay()->startOfDay(),
                $now->copy()->subDay()->endOfDay(),
                'Yesterday',
            ],
            'custom' => [
                Carbon::parse($customStart)->startOfDay(),
                Carbon::parse($customEnd)->endOfDay(),
                'Custom',
            ],
            default => [$now->copy()->startOfDay(), $now->copy()->endOfDay(), 'Today'],
        };
    }

    public function rowsToImportCollection(Collection $rows): Collection
    {
        $mapped = $rows->map(function ($row) {
            $row = is_array($row) ? $row : (array) $row;

            return $this->mapRowToArray($row);
        });

        return $this->buildImportPayload($mapped->values()->all());
    }

    public function fetch(Carbon $startDate, Carbon $endDate): Collection
    {
        $connection = config('database.connections.sap_sql');

        if (empty($connection)) {
            throw new RuntimeException('SAP SQL Server connection (sap_sql) is not configured.');
        }

        $sql = <<<'SQL'
SELECT
    CONVERT(date, T0.CreateDate) AS create_date,
    CONVERT(date, T0.RefDate) AS posting_date,
    T0.TransId AS tx_num,
    T0.BaseRef AS doc_num,
    CASE T1.TransType
        WHEN '-2' THEN 'Opening Balance'
        WHEN '13' THEN 'AR Invoice'
        WHEN '14' THEN 'AR Credit Memo'
        WHEN '203' THEN 'AR Down Payment'
        WHEN '15' THEN 'Material Issue'
        WHEN '16' THEN 'Material Return'
        WHEN '18' THEN 'AP Invoice'
        WHEN '19' THEN 'AP Credit Memo'
        WHEN '204' THEN 'AP Down Payment'
        WHEN '20' THEN 'Goods Receipt PO'
        WHEN '202' THEN 'Production Order'
        WHEN '21' THEN 'Goods Return'
        WHEN '24' THEN 'Incoming Payments'
        WHEN '30' THEN 'Journal Entry'
        WHEN '46' THEN 'Outgoing Payments'
        WHEN '59' THEN 'Goods Receipt'
        WHEN '60' THEN 'Goods Issue'
        WHEN '67' THEN 'Inventory Transfer'
        WHEN '69' THEN 'Landed Costs'
        WHEN '321' THEN 'Internal Reconciliation'
        WHEN '162' THEN 'Inventory Revaluation'
        ELSE 'Unknown'
    END AS doc_type,
    T1.Project AS project_code,
    T2.OcrName AS department,
    T1.Account AS account,
    T4.AcctName AS account_name,
    T1.Debit AS debit,
    T1.Credit AS credit,
    T1.FCDebit AS fc_debit,
    T1.FCCredit AS fc_credit,
    CASE T1.TransType
        WHEN '60' THEN T5.U_MIS_UnitNo
        WHEN '15' THEN T6.U_MIS_UnitNo
        ELSE NULL
    END AS unit_no,
    T1.LineMemo AS remarks,
    T3.USER_CODE AS user_code,
    T3.U_NAME AS user_name
FROM OJDT T0
INNER JOIN JDT1 T1 ON T0.TransId = T1.TransId
LEFT JOIN OOCR T2 ON T1.ProfitCode = T2.OcrCode
LEFT JOIN OUSR T3 ON T0.UserSign = T3.USERID
LEFT JOIN OACT T4 ON T1.Account = T4.AcctCode
LEFT JOIN OIGE T5 ON T0.BaseRef = T5.DocNum
LEFT JOIN ODLN T6 ON T0.BaseRef = T6.DocNum
WHERE
    T0.CreateDate BETWEEN :start_date AND :end_date
    AND T0.BaseRef <> '257612920'
ORDER BY T0.TransId DESC
SQL;

        $rows = collect(
            DB::connection('sap_sql')->select($sql, [
                'start_date' => $startDate->copy()->startOfDay()->format('Y-m-d H:i:s'),
                'end_date' => $endDate->copy()->endOfDay()->format('Y-m-d H:i:s'),
            ])
        );

        return $rows->map(function ($row) {
            $row = (array) $row;

            return [
                'create_date' => Carbon::parse($row['create_date'])->format('Y-m-d'),
                'posting_date' => Carbon::parse($row['posting_date'])->format('Y-m-d'),
                'tx_num' => (string) $row['tx_num'],
                'doc_num' => (string) $row['doc_num'],
                'doc_type' => $row['doc_type'] ?? 'Journal Entry',
                'project_code' => $row['project_code'] ?: null,
                'department' => $row['department'] ?: null,
                'account' => $row['account'],
                'account_name' => $row['account_name'] ?: null,
                'debit' => (float) $row['debit'],
                'credit' => (float) $row['credit'],
                'fc_debit' => (float) $row['fc_debit'],
                'fc_credit' => (float) $row['fc_credit'],
                'unit_no' => $row['unit_no'] ?: null,
                'remarks' => $row['remarks'] ?: null,
                'user_code' => $row['user_code'] ?: null,
                'user_name' => $row['user_name'] ?: null,
            ];
        });
    }

    public function summarize(Collection $rows): array
    {
        $txNums = $rows->pluck('tx_num')->unique();
        $existingTx = JournalEntry::whereIn('tx_num', $txNums)->pluck('tx_num')->toBase();

        $totals = $rows->reduce(function ($carry, $row) {
            $carry['debit'] += $row['debit'];
            $carry['credit'] += $row['credit'];
            return $carry;
        }, ['debit' => 0, 'credit' => 0]);

        $dates = $rows->map(fn ($row) => $row['create_date'])->filter()->sort();

        return [
            'line_count' => $rows->count(),
            'transaction_count' => $txNums->count(),
            'existing_transaction_count' => $existingTx->count(),
            'new_transaction_count' => max($txNums->count() - $existingTx->count(), 0),
            'total_debit' => $totals['debit'],
            'total_credit' => $totals['credit'],
            'earliest_date' => $dates->first(),
            'latest_date' => $dates->last(),
            'existing_tx_nums' => $existingTx->values()->all(),
        ];
    }

    public function cachePreview(Collection $rows, array $summary): array
    {
        $preparedRows = $rows->map(fn ($row) => $this->mapRowToArray($row));
        $token = (string) Str::uuid();

        $cacheData = [
            'rows' => $preparedRows->all(),
            'summary' => $summary,
            'cached_at' => now()->toIso8601String(),
        ];

        $cacheKey = $this->cacheKey($token);
        $estimatedSize = strlen(serialize($cacheData));
        
        // Use file cache for large datasets (> 1MB) to avoid MySQL max_allowed_packet issues
        // File cache can handle much larger values than database cache
        $cacheStore = ($estimatedSize > 1024 * 1024 || $rows->count() > 1000) ? 'file' : null;

        if ($cacheStore) {
            Cache::store('file')->put(
                $cacheKey,
                $cacheData,
                now()->addMinutes(self::PREVIEW_TTL_MINUTES)
            );
        } else {
            Cache::put(
                $cacheKey,
                $cacheData,
                now()->addMinutes(self::PREVIEW_TTL_MINUTES)
            );
        }

        return [
            'token' => $token,
            'summary' => $summary,
            'rows' => $preparedRows,
        ];
    }

    public function retrievePreview(string $token): ?array
    {
        $cacheKey = $this->cacheKey($token);
        
        // Try default cache first (database)
        $cached = Cache::get($cacheKey);
        
        // If not found, try file cache (for large datasets)
        if ($cached === null) {
            $cached = Cache::store('file')->get($cacheKey);
        }
        
        return $cached;
    }

    public function flushPreview(string $token): void
    {
        $cacheKey = $this->cacheKey($token);
        
        // Clear from both default cache and file cache
        Cache::forget($cacheKey);
        Cache::store('file')->forget($cacheKey);
    }

    public function buildImportPayload(array $rows): Collection
    {
        $header = self::HEADER;
        $dataRows = collect($rows);

        return collect([$header])->merge($dataRows);
    }

    protected function mapRowToArray(array $row): array
    {
        return [
            $this->formatDate($row['create_date']),
            $this->formatDate($row['posting_date']),
            $row['tx_num'],
            $row['doc_num'],
            $row['doc_type'],
            $row['project_code'],
            $row['department'],
            $row['account'],
            $row['account_name'],
            $row['debit'],
            $row['credit'],
            $row['fc_debit'],
            $row['fc_credit'],
            $row['unit_no'],
            $row['remarks'],
            $row['user_code'],
            $row['user_name'],
        ];
    }

    protected function cacheKey(string $token): string
    {
        return self::PREVIEW_CACHE_PREFIX . $token;
    }

    protected function formatDate(?string $date): ?string
    {
        return $date ? Carbon::parse($date)->format('Y-m-d') : null;
    }
}

