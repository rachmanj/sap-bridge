@extends('layouts.main')

@section('title_page')
    Profit & Loss Statement
@endsection

@section('breadcrumb_title')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Profit & Loss Statement</li>
@endsection

@section('content')
    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-chart-line mr-2"></i>
                Profit & Loss Statement
            </h3>
            <div class="card-tools">
                <form method="GET" action="{{ route('accounting.financial-statements.profit-loss') }}" class="d-inline">
                    <div class="input-group input-group-sm">
                        <input type="date" name="start_date" class="form-control" value="{{ $startDate }}" required>
                        <span class="input-group-text">to</span>
                        <input type="date" name="end_date" class="form-control" value="{{ $endDate }}" required>
                        <div class="input-group-append">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter"></i> Filter
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-12 text-center">
                    <h4>PROFIT & LOSS STATEMENT</h4>
                    <p class="mb-0">
                        For the period from 
                        {{ \Carbon\Carbon::parse($data['start_date'])->format('F d, Y') }} 
                        to 
                        {{ \Carbon\Carbon::parse($data['end_date'])->format('F d, Y') }}
                    </p>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <table class="table table-sm table-bordered">
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 50%;">Account</th>
                                <th class="text-right" style="width: 50%;">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="bg-info text-white font-weight-bold">
                                <td colspan="2">REVENUE</td>
                            </tr>
                            @if(empty($data['revenue']))
                                <tr>
                                    <td colspan="2" class="text-center text-muted">No revenue accounts found</td>
                                </tr>
                            @else
                                @foreach($data['revenue'] as $revenue)
                                    <tr>
                                        <td class="font-weight-bold">{{ $revenue['code'] }} - {{ $revenue['name'] }}</td>
                                        <td class="text-right font-weight-bold">{{ number_format($revenue['subtotal'] ?? $revenue['balance'], 2) }}</td>
                                    </tr>
                                    @if(!empty($revenue['children']))
                                        @foreach($revenue['children'] as $child)
                                            <tr>
                                                <td class="pl-4">{{ $child['code'] }} - {{ $child['name'] }}</td>
                                                <td class="text-right">{{ number_format($child['balance'], 2) }}</td>
                                            </tr>
                                        @endforeach
                                    @endif
                                @endforeach
                            @endif
                            <tr class="bg-light font-weight-bold">
                                <td>TOTAL REVENUE</td>
                                <td class="text-right">{{ number_format($data['totals']['total_revenue'], 2) }}</td>
                            </tr>

                            <tr class="bg-danger text-white font-weight-bold mt-2">
                                <td colspan="2" class="pt-3">EXPENSES</td>
                            </tr>
                            @if(empty($data['expenses']))
                                <tr>
                                    <td colspan="2" class="text-center text-muted">No expense accounts found</td>
                                </tr>
                            @else
                                @foreach($data['expenses'] as $expense)
                                    <tr>
                                        <td class="font-weight-bold">{{ $expense['code'] }} - {{ $expense['name'] }}</td>
                                        <td class="text-right font-weight-bold">{{ number_format($expense['subtotal'] ?? $expense['balance'], 2) }}</td>
                                    </tr>
                                    @if(!empty($expense['children']))
                                        @foreach($expense['children'] as $child)
                                            <tr>
                                                <td class="pl-4">{{ $child['code'] }} - {{ $child['name'] }}</td>
                                                <td class="text-right">{{ number_format($child['balance'], 2) }}</td>
                                            </tr>
                                        @endforeach
                                    @endif
                                @endforeach
                            @endif
                            <tr class="bg-light font-weight-bold">
                                <td>TOTAL EXPENSES</td>
                                <td class="text-right">{{ number_format($data['totals']['total_expenses'], 2) }}</td>
                            </tr>

                            <tr class="table-{{ $data['totals']['net_income'] >= 0 ? 'success' : 'danger' }} font-weight-bold" style="font-size: 1.1em;">
                                <td>NET INCOME / (LOSS)</td>
                                <td class="text-right">{{ number_format($data['totals']['net_income'], 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(function () {
            // Auto-submit form on date change
            $('input[name="start_date"], input[name="end_date"]').on('change', function() {
                $(this).closest('form').submit();
            });
        });
    </script>
@endpush
