@extends('layouts.main')

@section('title_page')
    SAP Sync
@endsection

@section('breadcrumb_title')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">SAP Sync</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-lg-8">
            <div class="card card-outline card-primary">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-sync-alt mr-2"></i> Fetch SAP Journal Entries
                    </h3>
                </div>
                <form action="{{ route('accounting.sap-sync.preview') }}" method="POST" id="sap-sync-preview-form">
                    @csrf
                    <div class="card-body">
                        <p class="text-muted mb-3">
                            Pull journal entry lines directly from SAP B1 SQL Server using the audited `je_daily.sql`
                            statement. Choose a date range, fetch data, review the summary, then confirm to persist.
                        </p>

                        @if ($alert)
                            <div class="alert alert-{{ $alert['type'] }} alert-dismissible fade show" role="alert">
                                {!! $alert['message'] !!}
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                        @endif

                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <strong>Validation Errors</strong>
                                <ul class="mb-0 mt-2">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if (session('errors') && is_array(session('errors')))
                            <div class="alert alert-danger">
                                <strong>Import Errors</strong>
                                <ul class="mb-0 mt-2">
                                    @foreach (session('errors') as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="form-group">
                            <label class="d-block font-weight-bold">Date Range</label>
                            <div class="btn-group btn-group-toggle" data-toggle="buttons">
                                <label class="btn btn-outline-primary {{ old('date_range', 'today') === 'today' ? 'active' : '' }}">
                                    <input type="radio" name="date_range" value="today"
                                           autocomplete="off" {{ old('date_range', 'today') === 'today' ? 'checked' : '' }}>
                                    Today
                                </label>
                                <label class="btn btn-outline-primary {{ old('date_range') === 'yesterday' ? 'active' : '' }}">
                                    <input type="radio" name="date_range" value="yesterday"
                                           autocomplete="off" {{ old('date_range') === 'yesterday' ? 'checked' : '' }}>
                                    Yesterday
                                </label>
                                <label class="btn btn-outline-primary {{ old('date_range') === 'custom' ? 'active' : '' }}">
                                    <input type="radio" name="date_range" value="custom"
                                           autocomplete="off" {{ old('date_range') === 'custom' ? 'checked' : '' }}>
                                    Custom
                                </label>
                            </div>
                        </div>

                        <div class="form-row {{ old('date_range') === 'custom' ? '' : 'd-none' }}" id="custom-range-fields">
                            <div class="form-group col-md-6">
                                <label for="custom_start_date">Start Date</label>
                                <input type="date" class="form-control" id="custom_start_date" name="custom_start_date"
                                       value="{{ old('custom_start_date', now()->subDay()->toDateString()) }}">
                            </div>
                            <div class="form-group col-md-6">
                                <label for="custom_end_date">End Date</label>
                                <input type="date" class="form-control" id="custom_end_date" name="custom_end_date"
                                       value="{{ old('custom_end_date', now()->toDateString()) }}">
                            </div>
                        </div>

                        <div class="alert alert-info mb-0">
                            <i class="fas fa-shield-alt mr-2"></i>
                            SAP login is read-only. All fetched rows remain in memory until you confirm the import.
                        </div>
                    </div>
                    <div class="card-footer d-flex justify-content-between align-items-center">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-database mr-1"></i> Fetch from SAP
                        </button>
                        <span class="text-muted small">
                            Connection: `sap_sql` • Query: `database/je_daily.sql`
                        </span>
                    </div>
                </form>
            </div>

            @if ($summary && $previewRows)
                <div class="card card-outline card-success">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title">
                            <i class="fas fa-list mr-2"></i> Preview Summary
                        </h3>
                        <span class="badge badge-success">
                            {{ $summary['date_label'] }} · {{ $summary['start_date'] }} – {{ $summary['end_date'] }}
                        </span>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-md-3 mb-3">
                                <h4 class="mb-0">{{ number_format($summary['transaction_count']) }}</h4>
                                <small class="text-muted">Transactions</small>
                            </div>
                            <div class="col-md-3 mb-3">
                                <h4 class="mb-0">{{ number_format($summary['line_count']) }}</h4>
                                <small class="text-muted">Lines</small>
                            </div>
                            <div class="col-md-3 mb-3">
                                <h4 class="mb-0 text-success">{{ number_format($summary['total_debit'], 2) }}</h4>
                                <small class="text-muted">Total Debit</small>
                            </div>
                            <div class="col-md-3 mb-3">
                                <h4 class="mb-0 text-info">{{ number_format($summary['total_credit'], 2) }}</h4>
                                <small class="text-muted">Total Credit</small>
                            </div>
                        </div>
                        <div class="row text-center">
                            <div class="col-md-4 mb-3">
                                <h5 class="mb-0 text-warning">{{ number_format($summary['existing_transaction_count']) }}</h5>
                                <small class="text-muted">Already in DB</small>
                            </div>
                            <div class="col-md-4 mb-3">
                                <h5 class="mb-0 text-primary">{{ number_format($summary['new_transaction_count']) }}</h5>
                                <small class="text-muted">Eligible</small>
                            </div>
                            <div class="col-md-4 mb-3">
                                <h5 class="mb-0">{{ $summary['earliest_date'] }} → {{ $summary['latest_date'] }}</h5>
                                <small class="text-muted">Source Dates</small>
                            </div>
                        </div>
                        @if (!empty($summary['existing_tx_nums']))
                            <div class="alert alert-warning small">
                                <strong>Duplicate detection:</strong> following tx_num already exist and will be skipped
                                when <em>Skip duplicates</em> option is enabled.<br>
                                <code>{{ implode(', ', array_slice($summary['existing_tx_nums'], 0, 12)) }}</code>
                                @if (count($summary['existing_tx_nums']) > 12)
                                    &nbsp;(+{{ count($summary['existing_tx_nums']) - 12 }} more)
                                @endif
                            </div>
                        @endif

                        <div class="table-responsive">
                            <table class="table table-striped table-sm mb-0">
                                <thead>
                                <tr>
                                    <th>Tx #</th>
                                    <th>Doc #</th>
                                    <th>Account</th>
                                    <th>Debit</th>
                                    <th>Credit</th>
                                    <th>Department</th>
                                    <th>Project</th>
                                    <th>Remarks</th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach ($previewRows->take(25) as $row)
                                    <tr>
                                        <td>{{ $row['tx_num'] }}</td>
                                        <td>{{ $row['doc_num'] }}</td>
                                        <td>{{ $row['account'] }}</td>
                                        <td>{{ number_format($row['debit'], 2) }}</td>
                                        <td>{{ number_format($row['credit'], 2) }}</td>
                                        <td>{{ $row['department'] ?? '—' }}</td>
                                        <td>{{ $row['project_code'] ?? '—' }}</td>
                                        <td>{{ \Illuminate\Support\Str::limit($row['remarks'] ?? '', 40) }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                            <p class="text-muted small mt-2 mb-0">
                                Showing first {{ min(25, $previewRows->count()) }} of {{ $previewRows->count() }} lines.
                            </p>
                        </div>
                    </div>
                    <div class="card-footer">
                        <form action="{{ route('accounting.sap-sync.confirm') }}" method="POST" class="mb-0" id="sap-sync-confirm-form">
                            @csrf
                            <input type="hidden" name="sync_token" value="{{ $syncToken }}">
                            <div class="form-row">
                                <div class="form-group col-md-4 mb-2">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="skip_duplicates"
                                               name="skip_duplicates" value="1" checked>
                                        <label class="form-check-label" for="skip_duplicates">
                                            Skip duplicates
                                        </label>
                                    </div>
                                </div>
                                <div class="form-group col-md-4 mb-2">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="reject_unbalanced"
                                               name="reject_unbalanced" value="1" checked>
                                        <label class="form-check-label" for="reject_unbalanced">
                                            Reject unbalanced entries
                                        </label>
                                    </div>
                                </div>
                                <div class="form-group col-md-4 mb-2 text-right">
                                    <button type="submit" class="btn btn-success">
                                        <i class="fas fa-cloud-download-alt mr-1"></i> Confirm Import
                                    </button>
                                </div>
                            </div>
                            <p class="text-muted small mb-0">
                                Confirmation writes to `journal_entries` and `journal_entry_lines` with a unique batch #
                                so you can roll back later if needed.
                            </p>
                        </form>
                    </div>
                </div>
            @endif
        </div>
        <div class="col-lg-4">
            <div class="card card-outline card-secondary">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-undo mr-2"></i> Recent Batches
                    </h3>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-striped table-sm mb-0">
                            <thead>
                            <tr>
                                <th>Batch #</th>
                                <th class="text-right">Entries</th>
                                <th class="text-right">Total Debit</th>
                                <th></th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse ($recentBatches as $batch)
                                <tr>
                                    <td>
                                        <div class="font-weight-bold">#{{ $batch->batch_number }}</div>
                                        <small class="text-muted">
                                            {{ $batch->start_date }} → {{ $batch->end_date }}
                                        </small>
                                    </td>
                                    <td class="text-right">{{ number_format($batch->entry_count) }}</td>
                                    <td class="text-right">{{ number_format($batch->total_debit, 2) }}</td>
                                    <td class="text-right">
                                        <button class="btn btn-xs btn-danger" data-toggle="modal"
                                                data-target="#rollbackModal"
                                                data-batch="{{ $batch->batch_number }}">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-3">
                                        No batches imported yet.
                                    </td>
                                </tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer text-muted small">
                    Batches retain SAP sync history. Use rollback if an import was incorrect.
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="rollbackModal" tabindex="-1" role="dialog" aria-labelledby="rollbackModalLabel"
         aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form method="POST" id="rollback-form">
                @csrf
                @method('DELETE')
                <div class="modal-content">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title" id="rollbackModalLabel">Rollback Batch</h5>
                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <p>
                            This will permanently delete all journal entries and lines belonging to batch
                            <strong id="rollback-batch-label"></strong>.
                            Type the batch number to confirm.
                        </p>
                        <div class="form-group">
                            <label for="confirm_batch_input">Confirm Batch Number</label>
                            <input type="number" class="form-control" id="confirm_batch_input" name="confirm_batch"
                                   required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-trash mr-1"></i> Rollback
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="importProgressModal" tabindex="-1" role="dialog" aria-labelledby="importProgressLabel"
         aria-hidden="true" data-backdrop="static" data-keyboard="false">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="importProgressLabel">
                        <i class="fas fa-spinner mr-2"></i>Importing Journal Entries
                    </h5>
                </div>
                <div class="modal-body">
                    <p class="mb-3">
                        Please keep this tab open while we persist the selected SAP transactions. Large batches can take a few minutes.
                    </p>
                    <div class="progress">
                        <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar"
                             style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"
                             id="import-progress-bar">
                            0%
                        </div>
                    </div>
                    <small class="text-muted d-block mt-2" id="import-progress-hint">
                        Initialising import...
                    </small>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script>
        $(function () {
            let progressInterval = null;

            function toggleCustomRange() {
                const range = $('input[name="date_range"]:checked').val();
                $('#custom-range-fields').toggleClass('d-none', range !== 'custom');
            }

            $('input[name="date_range"]').on('change', toggleCustomRange);
            toggleCustomRange();

            $('#rollbackModal').on('show.bs.modal', function (event) {
                const button = $(event.relatedTarget);
                const batchNumber = button.data('batch');
                $('#rollback-batch-label').text('#' + batchNumber);
                $('#confirm_batch_input').val('');
                const action = "{{ route('accounting.sap-sync.rollback', ['batchNumber' => 'BATCH_PLACEHOLDER']) }}".replace('BATCH_PLACEHOLDER', batchNumber);
                $('#rollback-form').attr('action', action);
            });

            $('#importProgressModal').on('hidden.bs.modal', function () {
                if (progressInterval) {
                    clearInterval(progressInterval);
                    progressInterval = null;
                }
            });

            $('#sap-sync-confirm-form').on('submit', function () {
                const $modal = $('#importProgressModal');
                const $bar = $('#import-progress-bar');
                const $hint = $('#import-progress-hint');
                let percentage = 5;

                $bar.css('width', percentage + '%').attr('aria-valuenow', percentage).text(percentage + '%');
                $hint.text('Validating transactions...');
                $modal.modal('show');

                progressInterval = setInterval(function () {
                    percentage = Math.min(percentage + Math.floor(Math.random() * 8) + 2, 95);
                    $bar.css('width', percentage + '%').attr('aria-valuenow', percentage).text(percentage + '%');

                    if (percentage > 60) {
                        $hint.text('Persisting journal entries...');
                    } else if (percentage > 30) {
                        $hint.text('Grouping & validating entries...');
                    }
                }, 1200);
            });

            @if (session('success'))
                toastr.success('{{ session('success') }}');
            @endif

            @if (session('error'))
                toastr.error('{{ session('error') }}');
            @endif

            @if (session('warnings') && count(session('warnings')) > 0)
                toastr.warning('Import completed with warnings. Scroll to view details.');
            @endif
        });
    </script>
@endpush

