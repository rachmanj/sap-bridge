@extends('layouts.main')

@section('title_page')
    Trial Balance
@endsection

@section('breadcrumb_title')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('accounting.dashboard') }}">Accounting</a></li>
    <li class="breadcrumb-item active">Trial Balance</li>
@endsection

@section('content')
    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-balance-scale mr-2"></i>
                Trial Balance
            </h3>
            <div class="card-tools">
                <form method="GET" action="{{ route('accounting.financial-statements.trial-balance') }}" class="d-inline">
                    <div class="input-group input-group-sm">
                        <input type="date" name="as_of_date" class="form-control form-control-sm" value="{{ $asOfDate }}" required>
                        <div class="input-group-append">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter"></i> Filter
                            </button>
                        </div>
                        <div class="input-group-append">
                            <button type="button" class="btn btn-success" onclick="window.print()">
                                <i class="fas fa-print"></i> Print
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-12">
                    <div class="alert alert-info mb-0">
                        <strong>As of Date:</strong> {{ \Carbon\Carbon::parse($data['as_of_date'])->format('F d, Y') }}
                        @if($data['totals']['is_balanced'])
                            <span class="badge badge-success float-right">
                                <i class="fas fa-check-circle"></i> Balanced
                            </span>
                        @else
                            <span class="badge badge-danger float-right">
                                <i class="fas fa-exclamation-triangle"></i> Out of Balance
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-striped table-sm">
                    <thead class="thead-dark">
                        <tr>
                            <th style="width: 15%">Account Code</th>
                            <th style="width: 35%">Account Name</th>
                            <th style="width: 15%">Account Type</th>
                            <th class="text-right" style="width: 17.5%">Debit Balance</th>
                            <th class="text-right" style="width: 17.5%">Credit Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($data['accounts'] as $account)
                            <tr>
                                <td><strong>{{ $account['code'] }}</strong></td>
                                <td>{{ str_repeat('&nbsp;&nbsp;', $account['level'] - 1) }}{{ $account['name'] }}</td>
                                <td>
                                    <span class="badge badge-{{ 
                                        $account['account_type'] === 'ASSET' ? 'info' : 
                                        ($account['account_type'] === 'LIABILITY' ? 'warning' : 
                                        ($account['account_type'] === 'EQUITY' ? 'success' : 
                                        ($account['account_type'] === 'REVENUE' ? 'primary' : 'danger'))) 
                                    }}">
                                        {{ $account['account_type'] }}
                                    </span>
                                </td>
                                <td class="text-right">
                                    @if($account['debit_balance'] > 0)
                                        {{ number_format($account['debit_balance'], 2) }}
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    @if($account['credit_balance'] > 0)
                                        {{ number_format($account['credit_balance'], 2) }}
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted">
                                    <i class="fas fa-info-circle mr-2"></i>
                                    No accounts with activity found for the selected date.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="thead-dark">
                        <tr>
                            <th colspan="3" class="text-right">TOTAL</th>
                            <th class="text-right">
                                {{ number_format($data['totals']['total_debit'], 2) }}
                            </th>
                            <th class="text-right">
                                {{ number_format($data['totals']['total_credit'], 2) }}
                            </th>
                        </tr>
                        @if(!$data['totals']['is_balanced'])
                            <tr class="table-danger">
                                <th colspan="3" class="text-right">DIFFERENCE</th>
                                <th colspan="2" class="text-right text-danger">
                                    <strong>{{ number_format($data['totals']['difference'], 2) }}</strong>
                                </th>
                            </tr>
                        @endif
                    </tfoot>
                </table>
            </div>

            @if(!$data['totals']['is_balanced'])
                <div class="alert alert-warning mt-3">
                    <i class="fas fa-exclamation-triangle mr-2"></i>
                    <strong>Warning:</strong> The trial balance is not balanced. 
                    The difference is <strong>{{ number_format($data['totals']['difference'], 2) }}</strong>.
                    Please review the journal entries for errors.
                </div>
            @endif
        </div>
    </div>
@endsection

@push('styles')
    <style>
        @media print {
            .card-header, .breadcrumb, .alert, .btn, .card-tools {
                display: none !important;
            }
            .card {
                border: none;
                box-shadow: none;
            }
            .table {
                font-size: 12px;
            }
        }
    </style>
@endpush

