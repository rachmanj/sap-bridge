@extends('layouts.main')

@section('title_page')
    Role Details
@endsection

@section('breadcrumb_title')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('roles.index') }}">Roles</a></li>
    <li class="breadcrumb-item active">Details</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="card card-outline card-info">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-user-lock mr-2"></i>
                        Role Details: {{ ucfirst($role->name) }}
                    </h3>
                    <div class="card-tools">
                        <a href="{{ route('roles.edit', $role) }}" class="btn btn-warning btn-sm">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                        <a href="{{ route('roles.index') }}" class="btn btn-secondary btn-sm">
                            <i class="fas fa-arrow-left"></i> Back
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-bordered">
                                <tr>
                                    <th width="40%">Role Name</th>
                                    <td><strong>{{ ucfirst($role->name) }}</strong></td>
                                </tr>
                                <tr>
                                    <th>Guard Name</th>
                                    <td>{{ $role->guard_name }}</td>
                                </tr>
                                <tr>
                                    <th>Total Permissions</th>
                                    <td>
                                        <span class="badge badge-primary">{{ $role->permissions->count() }}</span>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Total Users</th>
                                    <td>
                                        <span class="badge badge-info">{{ $role->users->count() }}</span>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Created At</th>
                                    <td>{{ $role->created_at->format('d M Y H:i') }}</td>
                                </tr>
                                <tr>
                                    <th>Updated At</th>
                                    <td>{{ $role->updated_at->format('d M Y H:i') }}</td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h5>Users with this Role</h5>
                            @if ($role->users->count() > 0)
                                <ul class="list-group">
                                    @foreach ($role->users as $user)
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <div>
                                                <strong>{{ $user->name }}</strong><br>
                                                <small class="text-muted">{{ $user->email }}</small>
                                            </div>
                                            <a href="{{ route('users.show', $user) }}" class="btn btn-sm btn-info">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="text-muted">No users assigned to this role.</p>
                            @endif
                        </div>
                    </div>

                    <div class="row mt-4">
                        <div class="col-md-12">
                            <h5>Permissions</h5>
                            @if ($role->permissions->count() > 0)
                                <div class="card card-outline card-secondary">
                                    <div class="card-body">
                                        @php
                                            $groupedPermissions = [];
                                            foreach ($role->permissions as $permission) {
                                                $module = 'Other';
                                                if (str_contains($permission->name, 'dashboard')) {
                                                    $module = 'Dashboard';
                                                } elseif (str_contains($permission->name, 'user')) {
                                                    $module = 'User Management';
                                                } elseif (str_contains($permission->name, 'role') || str_contains($permission->name, 'permission')) {
                                                    $module = 'Role & Permission';
                                                }
                                                if (!isset($groupedPermissions[$module])) {
                                                    $groupedPermissions[$module] = [];
                                                }
                                                $groupedPermissions[$module][] = $permission;
                                            }
                                        @endphp
                                        @foreach ($groupedPermissions as $module => $modulePermissions)
                                            <div class="mb-3">
                                                <h6 class="text-primary">
                                                    <i class="fas fa-folder-open mr-2"></i>{{ $module }}
                                                </h6>
                                                <div>
                                                    @foreach ($modulePermissions as $permission)
                                                        <span class="badge badge-primary mr-1 mb-1">{{ $permission->name }}</span>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @else
                                <p class="text-muted">No permissions assigned to this role.</p>
                            @endif
                        </div>
                    </div>
                </div>
                @if ($role->name !== 'super-admin' && $role->users->count() === 0)
                    <div class="card-footer">
                        <form action="{{ route('roles.destroy', $role) }}" method="POST" class="d-inline" id="delete-role-form">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger" id="delete-role-btn">
                                <i class="fas fa-trash"></i> Delete Role
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script>
        $(function () {
            $('#delete-role-btn').on('click', function (e) {
                e.preventDefault();
                Swal.fire({
                    title: 'Delete Role?',
                    text: "You won't be able to revert this!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Yes, delete it!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $('#delete-role-form').submit();
                    }
                });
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
