@extends('layouts.main')

@section('title_page')
    Accounting Dashboard
@endsection

@section('breadcrumb_title')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Accounting Dashboard</li>
@endsection

@section('content')
    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-chart-pie mr-2"></i>
                Accounting Dashboard
            </h3>
            <div class="card-tools">
                <form method="GET" action="{{ route('accounting.dashboard') }}" class="d-inline">
                    <div class="input-group input-group-sm">
                        <select name="project_code" class="form-control form-control-sm">
                            <option value="">All Projects</option>
                            @foreach($projects as $project)
                                <option value="{{ $project }}" {{ $filters['project_code'] == $project ? 'selected' : '' }}>
                                    {{ $project }}
                                </option>
                            @endforeach
                        </select>
                        <select name="department" class="form-control form-control-sm">
                            <option value="">All Departments</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept }}" {{ $filters['department'] == $dept ? 'selected' : '' }}>
                                    {{ $dept }}
                                </option>
                            @endforeach
                        </select>
                        <select name="unit_no" class="form-control form-control-sm">
                            <option value="">All Units</option>
                            @foreach($units as $unit)
                                <option value="{{ $unit }}" {{ $filters['unit_no'] == $unit ? 'selected' : '' }}>
                                    {{ $unit }}
                                </option>
                            @endforeach
                        </select>
                        <input type="date" name="start_date" class="form-control form-control-sm" value="{{ $filters['start_date'] }}" required>
                        <input type="date" name="end_date" class="form-control form-control-sm" value="{{ $filters['end_date'] }}" required>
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
                <div class="col-12">
                    <div class="alert alert-info mb-0">
                        <strong>Period:</strong> {{ \Carbon\Carbon::parse($data['period']['start_date'])->format('M d, Y') }} 
                        to {{ \Carbon\Carbon::parse($data['period']['end_date'])->format('M d, Y') }}
                        @if($data['filters']['project_code'])
                            | <strong>Project:</strong> {{ $data['filters']['project_code'] }}
                        @endif
                        @if($data['filters']['department'])
                            | <strong>Department:</strong> {{ $data['filters']['department'] }}
                        @endif
                        @if($data['filters']['unit_no'])
                            | <strong>Unit:</strong> {{ $data['filters']['unit_no'] }}
                        @endif
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-info">
                        <div class="inner">
                            <h3>{{ number_format($data['summary']['total_debit'], 2) }}</h3>
                            <p>Total Debit</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-arrow-up"></i>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-warning">
                        <div class="inner">
                            <h3>{{ number_format($data['summary']['total_credit'], 2) }}</h3>
                            <p>Total Credit</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-arrow-down"></i>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-{{ $data['summary']['net_amount'] >= 0 ? 'success' : 'danger' }}">
                        <div class="inner">
                            <h3>{{ number_format($data['summary']['net_amount'], 2) }}</h3>
                            <p>Net Amount</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-balance-scale"></i>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-secondary">
                        <div class="inner">
                            <h3>{{ number_format($data['summary']['entry_count']) }}</h3>
                            <p>Journal Entries</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-file-invoice"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-chart-line mr-2"></i>
                                Monthly Trends
                            </h3>
                        </div>
                        <div class="card-body">
                            <canvas id="monthlyTrendsChart" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row mt-3">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-chart-pie mr-2"></i>
                                Account Type Breakdown
                            </h3>
                        </div>
                        <div class="card-body">
                            <canvas id="accountTypeChart" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-chart-bar mr-2"></i>
                                Top Accounts
                            </h3>
                        </div>
                        <div class="card-body">
                            <canvas id="topAccountsChart" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            @if(!empty($data['project_summary']))
                <div class="row mt-3">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-chart-bar mr-2"></i>
                                    Project Summary
                                </h3>
                            </div>
                            <div class="card-body">
                                <canvas id="projectSummaryChart" style="min-height: 300px; height: 300px; max-height: 300px; max-width: 100%;"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            @if(!empty($data['department_summary']))
                <div class="row mt-3">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-chart-bar mr-2"></i>
                                    Department Summary
                                </h3>
                            </div>
                            <div class="card-body">
                                <canvas id="departmentSummaryChart" style="min-height: 300px; height: 300px; max-height: 300px; max-width: 100%;"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <div class="row mt-3">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Top Accounts Table</h3>
                        </div>
                        <div class="card-body table-responsive p-0">
                            <table class="table table-sm table-striped">
                                <thead>
                                    <tr>
                                        <th>Account</th>
                                        <th class="text-right">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($data['top_accounts'] as $account)
                                        <tr>
                                            <td>{{ $account['code'] }} - {{ $account['name'] }}</td>
                                            <td class="text-right">{{ number_format($account['total_amount'], 2) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="2" class="text-center text-muted">No data available</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Account Type Breakdown Table</h3>
                        </div>
                        <div class="card-body">
                            <table class="table table-sm table-striped">
                                <thead>
                                    <tr>
                                        <th>Account Type</th>
                                        <th class="text-right">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($data['account_type_breakdown'] as $breakdown)
                                        <tr>
                                            <td>{{ $breakdown['account_type'] }}</td>
                                            <td class="text-right">{{ number_format($breakdown['total_amount'], 2) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="2" class="text-center text-muted">No data available</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            @if(!empty($data['project_summary']))
                <div class="row mt-3">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Project Summary</h3>
                            </div>
                            <div class="card-body table-responsive p-0">
                                <table class="table table-sm table-striped">
                                    <thead>
                                        <tr>
                                            <th>Project Code</th>
                                            <th class="text-right">Total Debit</th>
                                            <th class="text-right">Total Credit</th>
                                            <th class="text-right">Net Amount</th>
                                            <th class="text-right">Entries</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($data['project_summary'] as $project)
                                            <tr>
                                                <td>{{ $project['project_code'] }}</td>
                                                <td class="text-right">{{ number_format($project['total_debit'], 2) }}</td>
                                                <td class="text-right">{{ number_format($project['total_credit'], 2) }}</td>
                                                <td class="text-right font-weight-bold">{{ number_format($project['net_amount'], 2) }}</td>
                                                <td class="text-right">{{ $project['entry_count'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            @if(!empty($data['department_summary']))
                <div class="row mt-3">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Department Summary</h3>
                            </div>
                            <div class="card-body table-responsive p-0">
                                <table class="table table-sm table-striped">
                                    <thead>
                                        <tr>
                                            <th>Department</th>
                                            <th class="text-right">Total Debit</th>
                                            <th class="text-right">Total Credit</th>
                                            <th class="text-right">Net Amount</th>
                                            <th class="text-right">Entries</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($data['department_summary'] as $dept)
                                            <tr>
                                                <td>{{ $dept['department_name'] }}</td>
                                                <td class="text-right">{{ number_format($dept['total_debit'], 2) }}</td>
                                                <td class="text-right">{{ number_format($dept['total_credit'], 2) }}</td>
                                                <td class="text-right font-weight-bold">{{ number_format($dept['net_amount'], 2) }}</td>
                                                <td class="text-right">{{ $dept['entry_count'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            @if(!empty($data['unit_summary']))
                <div class="row mt-3">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Unit Summary</h3>
                            </div>
                            <div class="card-body table-responsive p-0">
                                <table class="table table-sm table-striped">
                                    <thead>
                                        <tr>
                                            <th>Unit No</th>
                                            <th class="text-right">Total Debit</th>
                                            <th class="text-right">Total Credit</th>
                                            <th class="text-right">Net Amount</th>
                                            <th class="text-right">Entries</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($data['unit_summary'] as $unit)
                                            <tr>
                                                <td>{{ $unit['unit_no'] }}</td>
                                                <td class="text-right">{{ number_format($unit['total_debit'], 2) }}</td>
                                                <td class="text-right">{{ number_format($unit['total_credit'], 2) }}</td>
                                                <td class="text-right font-weight-bold">{{ number_format($unit['net_amount'], 2) }}</td>
                                                <td class="text-right">{{ $unit['entry_count'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- Back to Top Button -->
    <button id="backToTopBtn" class="btn btn-primary btn-floating" title="Back to Top">
        <i class="fas fa-arrow-up"></i>
    </button>
@endsection

@push('css')
    <link rel="stylesheet" href="{{ asset('adminlte/plugins/chart.js/Chart.min.css') }}">
    <style>
        /* Back to Top Button */
        #backToTopBtn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.3);
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }

        #backToTopBtn:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 8px rgba(0, 0, 0, 0.4);
        }

        #backToTopBtn i {
            font-size: 20px;
        }

        #backToTopBtn.show {
            display: flex;
        }

        @media (max-width: 768px) {
            #backToTopBtn {
                bottom: 20px;
                right: 20px;
                width: 45px;
                height: 45px;
            }

            #backToTopBtn i {
                font-size: 18px;
            }
        }
    </style>
@endpush

@push('js')
    <script src="{{ asset('adminlte/plugins/chart.js/Chart.min.js') }}"></script>
    <script>
        $(document).ready(function() {
            // Wait for Chart.js to be loaded
            if (typeof Chart === 'undefined') {
                console.error('Chart.js is not loaded');
                return;
            }

            // Auto-submit form on filter change
            $('select[name="project_code"], select[name="department"], select[name="unit_no"], input[name="start_date"], input[name="end_date"]').on('change', function() {
                $(this).closest('form').submit();
            });

            // Chart data from backend
            const monthlyTrends = @json($data['monthly_trends'] ?? []);
            const accountTypeBreakdown = @json($data['account_type_breakdown'] ?? []);
            const topAccounts = @json($data['top_accounts'] ?? []);
            const projectSummary = @json($data['project_summary'] ?? []);
            const departmentSummary = @json($data['department_summary'] ?? []);

            console.log('Chart data loaded:', {
                monthlyTrends: monthlyTrends.length,
                accountTypeBreakdown: accountTypeBreakdown.length,
                topAccounts: topAccounts.length
            });

            // Monthly Trends Line Chart
            if (monthlyTrends && monthlyTrends.length > 0) {
                const monthlyChartElement = document.getElementById('monthlyTrendsChart');
                if (!monthlyChartElement) {
                    console.error('Monthly trends chart element not found');
                } else {
                    const monthlyCtx = monthlyChartElement.getContext('2d');
                    const monthlyLabels = monthlyTrends.map(item => {
                        const date = new Date(item.month + '-01');
                        return date.toLocaleDateString('en-US', { month: 'short', year: 'numeric' });
                    });
                    const monthlyDebits = monthlyTrends.map(item => parseFloat(item.total_debit || 0));
                    const monthlyCredits = monthlyTrends.map(item => parseFloat(item.total_credit || 0));
                    const monthlyNet = monthlyTrends.map(item => parseFloat(item.net_amount || 0));

                    new Chart(monthlyCtx, {
                        type: 'line',
                        data: {
                            labels: monthlyLabels,
                            datasets: [
                            {
                                label: 'Debit',
                                data: monthlyDebits,
                                borderColor: 'rgb(60, 141, 188)',
                                backgroundColor: 'rgba(60, 141, 188, 0.1)',
                                fill: true,
                                lineTension: 0.1
                            },
                            {
                                label: 'Credit',
                                data: monthlyCredits,
                                borderColor: 'rgb(255, 193, 7)',
                                backgroundColor: 'rgba(255, 193, 7, 0.1)',
                                fill: true,
                                lineTension: 0.1
                            },
                            {
                                label: 'Net Amount',
                                data: monthlyNet,
                                borderColor: 'rgb(40, 167, 69)',
                                backgroundColor: 'rgba(40, 167, 69, 0.1)',
                                fill: false,
                                lineTension: 0.1,
                                borderDash: [5, 5]
                            }
                        ]
                    },
                    options: {
                        maintainAspectRatio: false,
                        responsive: true,
                        legend: {
                            display: true,
                            position: 'top'
                        },
                        tooltips: {
                            mode: 'index',
                            intersect: false,
                            callbacks: {
                                label: function(tooltipItem, data) {
                                    var label = data.datasets[tooltipItem.datasetIndex].label || '';
                                    var value = tooltipItem.yLabel;
                                    return label + ': ' + value.toLocaleString('en-US', {
                                        minimumFractionDigits: 2,
                                        maximumFractionDigits: 2
                                    });
                                }
                            }
                        },
                        scales: {
                            yAxes: [{
                                beginAtZero: true,
                                ticks: {
                                    callback: function(value) {
                                        return value.toLocaleString('en-US', {
                                            minimumFractionDigits: 2,
                                            maximumFractionDigits: 2
                                        });
                                    }
                                }
                            }]
                        }
                    }
                    });
                }
            } else {
                console.log('No monthly trends data available');
                document.getElementById('monthlyTrendsChart').parentElement.innerHTML = '<p class="text-center text-muted p-3">No monthly trends data available</p>';
            }

            // Account Type Breakdown Pie Chart
            if (accountTypeBreakdown && accountTypeBreakdown.length > 0) {
                const accountTypeChartElement = document.getElementById('accountTypeChart');
                if (accountTypeChartElement) {
                    const accountTypeCtx = accountTypeChartElement.getContext('2d');
                    const accountTypeLabels = accountTypeBreakdown.map(item => item.account_type);
                    const accountTypeData = accountTypeBreakdown.map(item => parseFloat(item.total_amount || 0));
                const accountTypeColors = [
                    'rgb(60, 141, 188)',   // ASSET - Blue
                    'rgb(255, 193, 7)',   // LIABILITY - Yellow
                    'rgb(40, 167, 69)',   // EQUITY - Green
                    'rgb(0, 123, 255)',   // REVENUE - Info Blue
                    'rgb(220, 53, 69)'    // EXPENSE - Red
                ];

                    new Chart(accountTypeCtx, {
                        type: 'doughnut',
                        data: {
                            labels: accountTypeLabels,
                            datasets: [{
                            data: accountTypeData,
                            backgroundColor: accountTypeColors.slice(0, accountTypeLabels.length),
                            borderWidth: 2
                        }]
                    },
                    options: {
                        maintainAspectRatio: false,
                        responsive: true,
                        legend: {
                            display: true,
                            position: 'bottom'
                        },
                        tooltips: {
                            callbacks: {
                                label: function(tooltipItem, data) {
                                    var label = data.labels[tooltipItem.index] || '';
                                    var value = data.datasets[0].data[tooltipItem.index];
                                    var total = data.datasets[0].data.reduce(function(a, b) { return a + b; }, 0);
                                    var percentage = ((value / total) * 100).toFixed(2);
                                    return label + ': ' + value.toLocaleString('en-US', {
                                        minimumFractionDigits: 2,
                                        maximumFractionDigits: 2
                                    }) + ' (' + percentage + '%)';
                                }
                            }
                        }
                    }
                    });
                }
            } else {
                document.getElementById('accountTypeChart').parentElement.innerHTML = '<p class="text-center text-muted p-3">No account type data available</p>';
            }

            // Top Accounts Bar Chart
            if (topAccounts && topAccounts.length > 0) {
                const topAccountsChartElement = document.getElementById('topAccountsChart');
                if (topAccountsChartElement) {
                    const topAccountsCtx = topAccountsChartElement.getContext('2d');
                    const topAccountsLabels = topAccounts.slice(0, 10).map(item => (item.code || '') + ' - ' + (item.name || '').substring(0, 20) + ((item.name || '').length > 20 ? '...' : ''));
                    const topAccountsData = topAccounts.slice(0, 10).map(item => parseFloat(item.total_amount || 0));

                    new Chart(topAccountsCtx, {
                        type: 'horizontalBar',
                        data: {
                            labels: topAccountsLabels,
                            datasets: [{
                            label: 'Total Amount',
                            data: topAccountsData,
                            backgroundColor: 'rgba(60, 141, 188, 0.8)',
                            borderColor: 'rgb(60, 141, 188)',
                            borderWidth: 1
                        }]
                    },
                    options: {
                        maintainAspectRatio: false,
                        responsive: true,
                        legend: {
                            display: false
                        },
                        tooltips: {
                            callbacks: {
                                label: function(tooltipItem, data) {
                                    var value = tooltipItem.xLabel;
                                    return value.toLocaleString('en-US', {
                                        minimumFractionDigits: 2,
                                        maximumFractionDigits: 2
                                    });
                                }
                            }
                        },
                        scales: {
                            xAxes: [{
                                beginAtZero: true,
                                ticks: {
                                    callback: function(value) {
                                        return value.toLocaleString('en-US', {
                                            minimumFractionDigits: 2,
                                            maximumFractionDigits: 2
                                        });
                                    }
                                }
                            }]
                        }
                    }
                    });
                }
            } else {
                document.getElementById('topAccountsChart').parentElement.innerHTML = '<p class="text-center text-muted p-3">No top accounts data available</p>';
            }

            // Project Summary Bar Chart
            if (projectSummary && projectSummary.length > 0) {
                const projectChartElement = document.getElementById('projectSummaryChart');
                if (projectChartElement) {
                    const projectCtx = projectChartElement.getContext('2d');
                    const projectLabels = projectSummary.map(item => item.project_code || 'N/A');
                    const projectDebits = projectSummary.map(item => parseFloat(item.total_debit || 0));
                    const projectCredits = projectSummary.map(item => parseFloat(item.total_credit || 0));

                    new Chart(projectCtx, {
                        type: 'bar',
                        data: {
                            labels: projectLabels,
                            datasets: [
                            {
                                label: 'Total Debit',
                                data: projectDebits,
                                backgroundColor: 'rgba(60, 141, 188, 0.8)',
                                borderColor: 'rgb(60, 141, 188)',
                                borderWidth: 1
                            },
                            {
                                label: 'Total Credit',
                                data: projectCredits,
                                backgroundColor: 'rgba(255, 193, 7, 0.8)',
                                borderColor: 'rgb(255, 193, 7)',
                                borderWidth: 1
                            }
                        ]
                    },
                    options: {
                        maintainAspectRatio: false,
                        responsive: true,
                        legend: {
                            display: true,
                            position: 'top'
                        },
                        tooltips: {
                            callbacks: {
                                label: function(tooltipItem, data) {
                                    var label = data.datasets[tooltipItem.datasetIndex].label || '';
                                    var value = tooltipItem.yLabel;
                                    return label + ': ' + value.toLocaleString('en-US', {
                                        minimumFractionDigits: 2,
                                        maximumFractionDigits: 2
                                    });
                                }
                            }
                        },
                        scales: {
                            yAxes: [{
                                beginAtZero: true,
                                ticks: {
                                    callback: function(value) {
                                        return value.toLocaleString('en-US', {
                                            minimumFractionDigits: 2,
                                            maximumFractionDigits: 2
                                        });
                                    }
                                }
                            }]
                        }
                    }
                    });
                }
            }

            // Department Summary Bar Chart
            if (departmentSummary && departmentSummary.length > 0) {
                const deptChartElement = document.getElementById('departmentSummaryChart');
                if (deptChartElement) {
                    const deptCtx = deptChartElement.getContext('2d');
                    const deptLabels = departmentSummary.map(item => item.department_name || 'N/A');
                    const deptDebits = departmentSummary.map(item => parseFloat(item.total_debit || 0));
                    const deptCredits = departmentSummary.map(item => parseFloat(item.total_credit || 0));

                    new Chart(deptCtx, {
                        type: 'bar',
                        data: {
                            labels: deptLabels,
                            datasets: [
                            {
                                label: 'Total Debit',
                                data: deptDebits,
                                backgroundColor: 'rgba(60, 141, 188, 0.8)',
                                borderColor: 'rgb(60, 141, 188)',
                                borderWidth: 1
                            },
                            {
                                label: 'Total Credit',
                                data: deptCredits,
                                backgroundColor: 'rgba(255, 193, 7, 0.8)',
                                borderColor: 'rgb(255, 193, 7)',
                                borderWidth: 1
                            }
                        ]
                    },
                    options: {
                        maintainAspectRatio: false,
                        responsive: true,
                        legend: {
                            display: true,
                            position: 'top'
                        },
                        tooltips: {
                            callbacks: {
                                label: function(tooltipItem, data) {
                                    var label = data.datasets[tooltipItem.datasetIndex].label || '';
                                    var value = tooltipItem.yLabel;
                                    return label + ': ' + value.toLocaleString('en-US', {
                                        minimumFractionDigits: 2,
                                        maximumFractionDigits: 2
                                    });
                                }
                            }
                        },
                        scales: {
                            yAxes: [{
                                beginAtZero: true,
                                ticks: {
                                    callback: function(value) {
                                        return value.toLocaleString('en-US', {
                                            minimumFractionDigits: 2,
                                            maximumFractionDigits: 2
                                        });
                                    }
                                }
                            }]
                        }
                    }
                    });
                }
            }

            // Back to Top Button
            const backToTopBtn = document.getElementById('backToTopBtn');
            
            // Show/hide button based on scroll position
            window.addEventListener('scroll', function() {
                if (window.pageYOffset > 300) {
                    backToTopBtn.classList.add('show');
                } else {
                    backToTopBtn.classList.remove('show');
                }
            });

            // Scroll to top when button is clicked
            backToTopBtn.addEventListener('click', function() {
                window.scrollTo({
                    top: 0,
                    behavior: 'smooth'
                });
            });
        });
    </script>
@endpush
