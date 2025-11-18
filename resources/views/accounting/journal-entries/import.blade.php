@extends('layouts.main')

@section('title_page')
    Import Journal Entries
@endsection

@section('breadcrumb_title')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Import Journal Entries</li>
@endsection

@section('content')
    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-file-upload mr-2"></i>
                Import Journal Entries
            </h3>
        </div>
        <form action="{{ route('accounting.journal-entries.import.store') }}" method="POST" enctype="multipart/form-data" id="importForm">
            @csrf
            <div class="card-body">
                <div class="alert alert-info">
                    <h5><i class="icon fas fa-info-circle"></i> Import Instructions</h5>
                    <p class="mb-2">Please ensure your Excel file has the following columns (in order):</p>
                    <ul class="mb-2">
                        <li><strong>Column A:</strong> create_date (DD.MM.YYYY format)</li>
                        <li><strong>Column B:</strong> posting_date (DD.MM.YYYY format)</li>
                        <li><strong>Column C:</strong> tx_num (Transaction Number)</li>
                        <li><strong>Column D:</strong> doc_num (Document Number)</li>
                        <li><strong>Column E:</strong> doc_type (Document Type)</li>
                        <li><strong>Column F:</strong> project_code</li>
                        <li><strong>Column G:</strong> department</li>
                        <li><strong>Column H:</strong> account (Account Code)</li>
                        <li><strong>Column I:</strong> account_name</li>
                        <li><strong>Column J:</strong> debit</li>
                        <li><strong>Column K:</strong> credit</li>
                        <li><strong>Column L:</strong> fc_debit</li>
                        <li><strong>Column M:</strong> fc_credit</li>
                        <li><strong>Column N:</strong> unit_no</li>
                        <li><strong>Column O:</strong> remarks</li>
                        <li><strong>Column P:</strong> user_code</li>
                        <li><strong>Column Q:</strong> user_name</li>
                    </ul>
                    <p class="mb-2"><strong>Note:</strong> First row should contain column headers. Data starts from row 2.</p>
                    <p class="mb-2"><strong>Transaction Grouping:</strong> Rows with the same tx_num will be grouped into a single journal entry.</p>
                    <p class="mb-0"><strong>Balance Validation:</strong> Each transaction (tx_num) must have balanced debits and credits. The system will validate this before importing.</p>
                </div>

                <div class="form-group">
                    <label for="file">Excel File <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <div class="custom-file">
                            <input type="file" class="custom-file-input @error('file') is-invalid @enderror" 
                                   id="file" name="file" accept=".xlsx,.xls,.csv" required>
                            <label class="custom-file-label" for="file">Choose file</label>
                        </div>
                    </div>
                    @error('file')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                    <small class="form-text text-muted">Supported formats: .xlsx, .xls, .csv (Max size: 10MB)</small>
                </div>

                <div class="form-group">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="skip_duplicates" 
                               name="skip_duplicates" value="1" checked>
                        <label class="form-check-label" for="skip_duplicates">
                            Skip duplicate transactions (Skip if tx_num already exists)
                        </label>
                    </div>
                    <small class="form-text text-muted">If unchecked, duplicate transactions will cause an error.</small>
                </div>

                <div class="form-group">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="reject_unbalanced" 
                               name="reject_unbalanced" value="1" checked>
                        <label class="form-check-label" for="reject_unbalanced">
                            <strong>Reject unbalanced entries</strong> (Recommended)
                        </label>
                    </div>
                    <small class="form-text text-muted">
                        If checked, transactions where total debit ≠ total credit will be rejected and the entire import will fail. 
                        If unchecked, unbalanced entries will be imported with warnings. 
                        <strong>It is strongly recommended to keep this checked to maintain accounting integrity.</strong>
                    </small>
                </div>

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle mr-2"></i>
                        {{ session('success') }}
                        @if(session('batch_number'))
                            <br><strong>Batch Number:</strong> {{ session('batch_number') }}
                        @endif
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle mr-2"></i>
                        {{ session('error') }}
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif

                @if(session('errors') && count(session('errors')) > 0)
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <h6><i class="fas fa-exclamation-triangle mr-2"></i>Import Errors</h6>
                        <ul class="mb-0">
                            @foreach(session('errors') as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif

                @if(session('warnings') && count(session('warnings')) > 0)
                    <div class="alert alert-warning alert-dismissible fade show" role="alert">
                        <h6><i class="fas fa-exclamation-triangle mr-2"></i>Import Warnings</h6>
                        <ul class="mb-0">
                            @foreach(session('warnings') as $warning)
                                <li>{{ $warning }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary" id="submitBtn">
                    <i class="fas fa-upload"></i> Upload & Import
                </button>
                <a href="{{ route('dashboard') }}" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancel
                </a>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        $(function () {
            // File input label update
            $('#file').on('change', function() {
                const fileName = $(this).val().split('\\').pop();
                $(this).next('.custom-file-label').html(fileName || 'Choose file');
            });

            // Form submission with loading state
            $('#importForm').on('submit', function() {
                const submitBtn = $('#submitBtn');
                const fileInput = $('#file')[0];
                
                if (!fileInput.files || !fileInput.files[0]) {
                    toastr.error('Please select a file to upload.');
                    return false;
                }

                submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Importing...');
                return true;
            });

            @if (session('success'))
                toastr.success('{{ session('success') }}');
            @endif

            @if (session('error'))
                toastr.error('{{ session('error') }}');
            @endif
        });
    </script>
@endpush
