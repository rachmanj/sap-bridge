<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Imports\JournalEntriesImport;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class JournalEntryImportController extends Controller
{
    public function show()
    {
        return view('accounting.journal-entries.import');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:10240',
            'skip_duplicates' => 'boolean',
            'reject_unbalanced' => 'boolean',
        ]);

        try {
            $skipDuplicates = $request->boolean('skip_duplicates', true);
            $rejectUnbalanced = $request->boolean('reject_unbalanced', true);
            $import = new JournalEntriesImport($skipDuplicates, $rejectUnbalanced);
            Excel::import($import, $request->file('file'));

            $result = $import->getResult();

            if ($result['success']) {
                $message = "Import completed successfully! Imported: {$result['imported']}";
                if ($result['skipped'] > 0) {
                    $message .= ", Skipped: {$result['skipped']}";
                }
                if (!empty($result['warnings'])) {
                    $message .= ". Warnings: " . count($result['warnings']);
                }

                return redirect()
                    ->route('accounting.journal-entries.import')
                    ->with('success', $message)
                    ->with('warnings', $result['warnings'] ?? [])
                    ->with('batch_number', $result['batch_number'] ?? null);
            } else {
                return redirect()
                    ->route('accounting.journal-entries.import')
                    ->with('error', $result['message'] ?? 'Import failed')
                    ->with('errors', $result['errors'] ?? [])
                    ->with('warnings', $result['warnings'] ?? []);
            }
        } catch (\Exception $e) {
            return redirect()
                ->route('accounting.journal-entries.import')
                ->with('error', 'Import failed: ' . $e->getMessage());
        }
    }
}
