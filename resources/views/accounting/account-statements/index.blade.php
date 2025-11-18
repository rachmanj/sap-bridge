@extends('layouts.main')

@section('title_page')
    Account Statement
@endsection

@section('breadcrumb_title')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Account Statement</li>
@endsection

@section('content')
    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-file-invoice mr-2"></i>
                Account Statement
            </h3>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('accounting.account-statements.index') }}" class="mb-4">
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="account_id">Account <span class="text-danger">*</span></label>
                            <select name="account_id" id="account_id" class="form-control select2" required>
                                <option value="">-- Select Account --</option>
                                @foreach($accounts as $account)
                                    <option value="{{ $account->id }}" {{ $accountId == $account->id ? 'selected' : '' }}>
                                        {{ $account->code }} - {{ $account->name }} ({{ $account->account_type }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="start_date">Start Date</label>
                            <input type="date" name="start_date" id="start_date" class="form-control" value="{{ $startDate }}" required>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="end_date">End Date</label>
                            <input type="date" name="end_date" id="end_date" class="form-control" value="{{ $endDate }}" required>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <button type="submit" class="btn btn-primary btn-block">
                                <i class="fas fa-search"></i> Generate
                            </button>
                        </div>
                    </div>
                </div>
            </form>

            @if($data)
                <div class="row mb-3">
                    <div class="col-12">
                        <div class="alert alert-info">
                            <h5 class="mb-1">
                                <i class="fas fa-info-circle mr-2"></i>
                                Account Statement: {{ $data['account']['code'] }} - {{ $data['account']['name'] }}
                            </h5>
                            <p class="mb-0">
                                Period: {{ \Carbon\Carbon::parse($data['start_date'])->format('F d, Y') }} 
                                to {{ \Carbon\Carbon::parse($data['end_date'])->format('F d, Y') }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-3">
                        <div class="info-box">
                            <span class="info-box-icon bg-info"><i class="fas fa-dollar-sign"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Opening Balance</span>
                                <span class="info-box-number">{{ number_format($data['opening_balance'], 2) }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="info-box">
                            <span class="info-box-icon bg-success"><i class="fas fa-arrow-up"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Total Debit</span>
                                <span class="info-box-number">{{ number_format($data['summary']['total_debit'], 2) }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="info-box">
                            <span class="info-box-icon bg-warning"><i class="fas fa-arrow-down"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Total Credit</span>
                                <span class="info-box-number">{{ number_format($data['summary']['total_credit'], 2) }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="info-box">
                            <span class="info-box-icon bg-primary"><i class="fas fa-dollar-sign"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Closing Balance</span>
                                <span class="info-box-number">{{ number_format($data['closing_balance'], 2) }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm table-bordered table-striped" id="accountStatementTable">
                        <thead class="thead-light">
                            <tr>
                                <th>Date</th>
                                <th>Doc No</th>
                                <th>Doc Type</th>
                                <th>Description</th>
                                <th>Project</th>
                                <th>Department</th>
                                <th>Unit</th>
                                <th class="text-right">Debit</th>
                                <th class="text-right">Credit</th>
                                <th class="text-right">Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="table-info font-weight-bold">
                                <td colspan="9" class="text-right">Opening Balance</td>
                                <td class="text-right">{{ number_format($data['opening_balance'], 2) }}</td>
                            </tr>
                            @forelse($data['transactions'] as $transaction)
                                <tr>
                                    <td>{{ \Carbon\Carbon::parse($transaction['posting_date'])->format('d/m/Y') }}</td>
                                    <td>{{ $transaction['doc_num'] }}</td>
                                    <td>{{ $transaction['doc_type'] }}</td>
                                    <td>{{ $transaction['description'] }}</td>
                                    <td>{{ $transaction['project_code'] ?? '-' }}</td>
                                    <td>{{ $transaction['department_name'] ?? '-' }}</td>
                                    <td>{{ $transaction['unit_no'] ?? '-' }}</td>
                                    <td class="text-right">{{ $transaction['debit_amount'] > 0 ? number_format($transaction['debit_amount'], 2) : '-' }}</td>
                                    <td class="text-right">{{ $transaction['credit_amount'] > 0 ? number_format($transaction['credit_amount'], 2) : '-' }}</td>
                                    <td class="text-right font-weight-bold">{{ number_format($transaction['running_balance'], 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="text-center text-muted">No transactions found for this period</td>
                                </tr>
                            @endforelse
                            <tr class="table-primary font-weight-bold">
                                <td colspan="9" class="text-right">Closing Balance</td>
                                <td class="text-right">{{ number_format($data['closing_balance'], 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    <p class="text-muted">
                        <small>
                            <i class="fas fa-info-circle"></i>
                            Total Transactions: {{ $data['summary']['transaction_count'] }}
                        </small>
                    </p>
                </div>
            @else
                <div class="alert alert-info">
                    <i class="fas fa-info-circle mr-2"></i>
                    Please select an account and date range to generate the statement.
                </div>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(function () {
            $('.select2').select2({
                theme: 'bootstrap4',
                width: '100%'
            });

            @if($data)
                $('#accountStatementTable').DataTable({
                    "order": [[ 0, "asc" ]],
                    "pageLength": 25,
                    "responsive": true,
                    "lengthChange": true,
                    "autoWidth": false,
                    "dom": '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>rtip',
                });
            @endif
        });
    </script>
@endpush
