<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Imports\AccountsImport;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class AccountImportController extends Controller
{
    public function show()
    {
        return view('accounting.accounts.import');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:10240',
        ]);

        try {
            $import = new AccountsImport();
            Excel::import($import, $request->file('file'));

            $result = $import->getResult();

            if ($result['success']) {
                return redirect()
                    ->route('accounting.accounts.import')
                    ->with('success', "Import completed successfully! Imported: {$result['imported']}, Updated: {$result['updated']}");
            } else {
                return redirect()
                    ->route('accounting.accounts.import')
                    ->with('error', $result['message'] ?? 'Import failed')
                    ->with('errors', $result['errors'] ?? []);
            }
        } catch (\Exception $e) {
            return redirect()
                ->route('accounting.accounts.import')
                ->with('error', 'Import failed: ' . $e->getMessage());
        }
    }
}
