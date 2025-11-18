@extends('layouts.main')

@section('title_page')
    Balance Sheet
@endsection

@section('breadcrumb_title')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Balance Sheet</li>
@endsection

@section('content')
    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-balance-scale mr-2"></i>
                Balance Sheet
            </h3>
            <div class="card-tools">
                <form method="GET" action="{{ route('accounting.financial-statements.balance-sheet') }}" class="d-inline">
                    <div class="input-group input-group-sm" style="width: 200px;">
                        <input type="date" name="as_of_date" class="form-control" value="{{ $asOfDate }}" required>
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
                    <h4>BALANCE SHEET</h4>
                    <p class="mb-0">As of {{ \Carbon\Carbon::parse($data['as_of_date'])->format('F d, Y') }}</p>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <h5 class="font-weight-bold">ASSETS</h5>
                    <table class="table table-sm table-bordered">
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 40%;">Account</th>
                                <th class="text-right" style="width: 60%;">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($data['assets'] as $asset)
                                <tr>
                                    <td class="font-weight-bold">{{ $asset['code'] }} - {{ $asset['name'] }}</td>
                                    <td class="text-right font-weight-bold">{{ number_format($asset['subtotal'] ?? $asset['balance'], 2) }}</td>
                                </tr>
                                @if(!empty($asset['children']))
                                    @foreach($asset['children'] as $child)
                                        <tr>
                                            <td class="pl-4">{{ $child['code'] }} - {{ $child['name'] }}</td>
                                            <td class="text-right">{{ number_format($child['balance'], 2) }}</td>
                                        </tr>
                                    @endforeach
                                @endif
                            @endforeach
                            <tr class="bg-light font-weight-bold">
                                <td>TOTAL ASSETS</td>
                                <td class="text-right">{{ number_format($data['totals']['total_assets'], 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="col-md-6">
                    <h5 class="font-weight-bold">LIABILITIES & EQUITY</h5>
                    <table class="table table-sm table-bordered">
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 40%;">Account</th>
                                <th class="text-right" style="width: 60%;">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="font-weight-bold">LIABILITIES</td>
                                <td></td>
                            </tr>
                            @foreach($data['liabilities'] as $liability)
                                <tr>
                                    <td class="font-weight-bold">{{ $liability['code'] }} - {{ $liability['name'] }}</td>
                                    <td class="text-right font-weight-bold">{{ number_format($liability['subtotal'] ?? $liability['balance'], 2) }}</td>
                                </tr>
                                @if(!empty($liability['children']))
                                    @foreach($liability['children'] as $child)
                                        <tr>
                                            <td class="pl-4">{{ $child['code'] }} - {{ $child['name'] }}</td>
                                            <td class="text-right">{{ number_format($child['balance'], 2) }}</td>
                                        </tr>
                                    @endforeach
                                @endif
                            @endforeach
                            <tr class="bg-light font-weight-bold">
                                <td>TOTAL LIABILITIES</td>
                                <td class="text-right">{{ number_format($data['totals']['total_liabilities'], 2) }}</td>
                            </tr>
                            <tr>
                                <td class="font-weight-bold pt-3">EQUITY</td>
                                <td></td>
                            </tr>
                            @foreach($data['equity'] as $equity)
                                <tr>
                                    <td class="font-weight-bold">{{ $equity['code'] }} - {{ $equity['name'] }}</td>
                                    <td class="text-right font-weight-bold">{{ number_format($equity['subtotal'] ?? $equity['balance'], 2) }}</td>
                                </tr>
                                @if(!empty($equity['children']))
                                    @foreach($equity['children'] as $child)
                                        <tr>
                                            <td class="pl-4">{{ $child['code'] }} - {{ $child['name'] }}</td>
                                            <td class="text-right">{{ number_format($child['balance'], 2) }}</td>
                                        </tr>
                                    @endforeach
                                @endif
                            @endforeach
                            <tr class="bg-light font-weight-bold">
                                <td>TOTAL EQUITY</td>
                                <td class="text-right">{{ number_format($data['totals']['total_equity'], 2) }}</td>
                            </tr>
                            <tr class="table-primary font-weight-bold">
                                <td>TOTAL LIABILITIES & EQUITY</td>
                                <td class="text-right">{{ number_format($data['totals']['total_liabilities_and_equity'], 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            @if(abs($data['totals']['balance']) > 0.01)
                <div class="alert alert-warning mt-3">
                    <i class="fas fa-exclamation-triangle mr-2"></i>
                    <strong>Balance Difference:</strong> {{ number_format($data['totals']['balance'], 2) }}
                    <small class="d-block mt-1">This indicates a balancing discrepancy that should be investigated.</small>
                </div>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(function () {
            // Auto-submit form on date change for better UX
            $('input[name="as_of_date"]').on('change', function() {
                $(this).closest('form').submit();
            });
        });
    </script>
@endpush
