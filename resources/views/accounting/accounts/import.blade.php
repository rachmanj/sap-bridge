@extends('layouts.main')

@section('title_page')
    Import Chart of Accounts
@endsection

@section('breadcrumb_title')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Import Chart of Accounts</li>
@endsection

@section('content')
    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-file-upload mr-2"></i>
                Import Chart of Accounts
            </h3>
        </div>
        <form action="{{ route('accounting.accounts.import.store') }}" method="POST" enctype="multipart/form-data" id="importForm">
            @csrf
            <div class="card-body">
                <div class="alert alert-info">
                    <h5><i class="icon fas fa-info-circle"></i> Import Instructions</h5>
                    <p class="mb-2">Please ensure your Excel file has the following columns:</p>
                    <ul class="mb-0">
                        <li><strong>Column A:</strong> Code (Account Code) - Required</li>
                        <li><strong>Column B:</strong> Name (Account Name) - Required</li>
                        <li><strong>Column C:</strong> Account Type (ASSET, LIABILITY, EQUITY, REVENUE, EXPENSE) - Optional, auto-detected if empty</li>
                        <li><strong>Column D:</strong> Parent Code (for hierarchy) - Optional</li>
                        <li><strong>Column E:</strong> SAP B1 Code - Optional</li>
                        <li><strong>Column F:</strong> Is Active (true/false) - Optional, default: true</li>
                        <li><strong>Column G:</strong> Description - Optional</li>
                    </ul>
                    <p class="mt-2 mb-0"><strong>Note:</strong> First row should contain column headers. Data starts from row 2.</p>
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

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle mr-2"></i>
                        {{ session('success') }}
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
                    <div class="alert alert-warning alert-dismissible fade show" role="alert">
                        <h6><i class="fas fa-exclamation-triangle mr-2"></i>Import Warnings</h6>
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
