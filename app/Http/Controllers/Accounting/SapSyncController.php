<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Accounting\SapSyncConfirmRequest;
use App\Http\Requests\Accounting\SapSyncPreviewRequest;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Services\JournalEntryImportService;
use App\Services\SapJournalSyncService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class SapSyncController extends Controller
{
    public function __construct(protected SapJournalSyncService $sapService)
    {
        //
    }

    public function index(): View
    {
        return $this->renderView();
    }

    public function preview(SapSyncPreviewRequest $request): View|RedirectResponse
    {
        [$startDate, $endDate, $label] = $this->resolveDateRange(
            $request->string('date_range'),
            $request->input('custom_start_date'),
            $request->input('custom_end_date')
        );

        try {
            $rows = $this->sapService->fetch($startDate, $endDate);
        } catch (Throwable $e) {
            Log::error('SAP sync preview failed', ['error' => $e->getMessage()]);

            return $this->renderView([
                'alert' => [
                    'type' => 'danger',
                    'message' => 'Unable to fetch data from SAP SQL Server: ' . $e->getMessage(),
                ],
            ]);
        }

        if ($rows->isEmpty()) {
            return $this->renderView([
                'alert' => [
                    'type' => 'warning',
                    'message' => 'No journal entries were found in SAP for the selected date range.',
                ],
            ]);
        }

        $summary = $this->sapService->summarize($rows);
        $summary = array_merge($summary, [
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'date_label' => $label,
        ]);

        $cached = $this->sapService->cachePreview($rows, $summary);

        return $this->renderView([
            'previewRows' => $rows,
            'summary' => $summary,
            'syncToken' => $cached['token'],
            'alert' => [
                'type' => 'success',
                'message' => sprintf(
                    'Fetched %d rows / %d transactions from SAP (%s – %s). Review below, then confirm to import.',
                    $summary['line_count'],
                    $summary['transaction_count'],
                    $summary['start_date'],
                    $summary['end_date']
                ),
            ],
        ]);
    }

    public function confirm(SapSyncConfirmRequest $request): RedirectResponse
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }

        $payload = $this->sapService->retrievePreview($request->string('sync_token'));

        if (!$payload) {
            return redirect()
                ->route('accounting.sap-sync.index')
                ->with('error', 'Preview session has expired. Please fetch SAP data again.');
        }

        $rows = $this->sapService->buildImportPayload($payload['rows']);
        $rejectUnbalanced = (bool) $request->input('reject_unbalanced', true);
        $skipDuplicates = (bool) $request->input('skip_duplicates', true);

        $importService = new JournalEntryImportService(auth()->id(), $rejectUnbalanced);
        $result = $importService->import($rows, $skipDuplicates);

        if ($result['success'] ?? false) {
            $this->sapService->flushPreview($request->string('sync_token'));

            return redirect()
                ->route('accounting.sap-sync.index')
                ->with('success', sprintf(
                    'SAP sync completed. Imported %d new transactions (Skipped %d, Batch #%d).',
                    $result['imported'] ?? 0,
                    $result['skipped'] ?? 0,
                    $result['batch_number'] ?? 0
                ))
                ->with('warnings', $result['warnings'] ?? []);
        }

        return redirect()
            ->route('accounting.sap-sync.index')
            ->with('error', $result['message'] ?? 'SAP sync import failed.')
            ->with('errors', $result['errors'] ?? [])
            ->with('warnings', $result['warnings'] ?? []);
    }

    public function rollback(Request $request, int $batchNumber): RedirectResponse
    {
        $request->validate([
            'confirm_batch' => ['required', 'integer', 'in:' . $batchNumber],
        ], [
            'confirm_batch.in' => 'Please type the exact batch number to confirm rollback.',
        ]);

        $entryIds = JournalEntry::where('batch_number', $batchNumber)->pluck('id');

        if ($entryIds->isEmpty()) {
            return redirect()
                ->route('accounting.sap-sync.index')
                ->with('error', "Batch #{$batchNumber} not found.");
        }

        DB::transaction(function () use ($entryIds) {
            JournalEntryLine::whereIn('journal_entry_id', $entryIds)->delete();
            JournalEntry::whereIn('id', $entryIds)->delete();
        });

        return redirect()
            ->route('accounting.sap-sync.index')
            ->with('success', "Batch #{$batchNumber} has been rolled back successfully.");
    }

    protected function resolveDateRange(string $range, ?string $customStart, ?string $customEnd): array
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

    protected function renderView(array $data = []): View
    {
        return view('accounting.journal-entries.sap-sync', array_merge([
            'previewRows' => null,
            'summary' => null,
            'syncToken' => null,
            'alert' => null,
            'recentBatches' => $this->recentBatches(),
        ], $data));
    }

    protected function recentBatches(int $limit = 10): Collection
    {
        return JournalEntry::query()
            ->select([
                'batch_number',
                DB::raw('COUNT(*) as entry_count'),
                DB::raw('MIN(entry_date) as start_date'),
                DB::raw('MAX(entry_date) as end_date'),
                DB::raw('SUM(total_debit) as total_debit'),
                DB::raw('MAX(created_at) as imported_at'),
            ])
            ->whereNotNull('batch_number')
            ->groupBy('batch_number')
            ->orderByDesc('batch_number')
            ->limit($limit)
            ->get();
    }
}

