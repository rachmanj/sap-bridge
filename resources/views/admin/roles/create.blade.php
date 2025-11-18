@extends('layouts.main')

@section('title_page')
    Create Role
@endsection

@section('breadcrumb_title')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('roles.index') }}">Roles</a></li>
    <li class="breadcrumb-item active">Create</li>
@endsection

@section('content')
    <div class="card card-outline card-success">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-user-lock mr-2"></i>
                Create New Role
            </h3>
            <div class="card-tools">
                <a href="{{ route('roles.index') }}" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left"></i> Back
                </a>
            </div>
        </div>
        <form action="{{ route('roles.store') }}" method="POST">
            @csrf
            <div class="card-body">
                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label for="name">Role Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror"
                                   id="name" name="name" value="{{ old('name') }}" required
                                   placeholder="e.g., manager, editor">
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="form-text text-muted">Use lowercase letters, numbers, and hyphens only.</small>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label>Permissions <span class="text-danger">*</span></label>
                            <div class="card card-outline card-secondary">
                                <div class="card-header">
                                    <h3 class="card-title">Select Permissions by Module</h3>
                                    <div class="card-tools">
                                        <button type="button" class="btn btn-sm btn-primary" id="select-all-permissions">
                                            <i class="fas fa-check-square"></i> Select All
                                        </button>
                                        <button type="button" class="btn btn-sm btn-secondary" id="deselect-all-permissions">
                                            <i class="fas fa-square"></i> Deselect All
                                        </button>
                                    </div>
                                </div>
                                <div class="card-body">
                                    @foreach ($permissions as $module => $modulePermissions)
                                        @if (count($modulePermissions) > 0)
                                            <div class="permission-module mb-4">
                                                <h5 class="text-primary mb-3">
                                                    <i class="fas fa-folder-open mr-2"></i>
                                                    {{ $module }}
                                                    <small class="text-muted">({{ count($modulePermissions) }} permissions)</small>
                                                </h5>
                                                <div class="row">
                                                    @foreach ($modulePermissions as $permission)
                                                        <div class="col-md-4 mb-2">
                                                            <div class="custom-control custom-checkbox">
                                                                <input type="checkbox" class="custom-control-input"
                                                                       name="permissions[]"
                                                                       value="{{ $permission->id }}"
                                                                       id="permission_{{ $permission->id }}"
                                                                       {{ in_array($permission->id, old('permissions', [])) ? 'checked' : '' }}>
                                                                <label class="custom-control-label" for="permission_{{ $permission->id }}">
                                                                    {{ $permission->name }}
                                                                </label>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                                <hr>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                            @error('permissions')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Create Role
                </button>
                <a href="{{ route('roles.index') }}" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancel
                </a>
            </div>
        </form>
    </div>
@endsection

@push('js')
    <script>
        $(function () {
            $('#select-all-permissions').on('click', function () {
                $('input[name="permissions[]"]').prop('checked', true);
            });

            $('#deselect-all-permissions').on('click', function () {
                $('input[name="permissions[]"]').prop('checked', false);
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
