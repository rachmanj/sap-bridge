@extends('layouts.main')

@section('title_page')
    Roles
@endsection

@section('breadcrumb_title')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Roles</li>
@endsection

@section('content')
    <div class="card card-outline card-success">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">
                <i class="fas fa-user-lock mr-2"></i>
                Role catalogue
            </h3>
            <a href="{{ route('roles.create') }}" class="btn btn-sm btn-success">
                <i class="fas fa-plus mr-1"></i> New Role
            </a>
        </div>
        <div class="card-body">
            <table id="roles-table" class="table table-striped table-bordered">
                <thead>
                <tr>
                    <th>Name</th>
                    <th>Permissions</th>
                    <th>Users</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($roles as $role)
                    <tr>
                        <td><strong>{{ ucfirst($role->name) }}</strong></td>
                        <td>
                            @forelse ($role->permissions as $permission)
                                <span class="badge badge-primary">{{ $permission->name }}</span>
                            @empty
                                <span class="badge badge-light text-muted">No permissions</span>
                            @endforelse
                        </td>
                        <td>{{ $role->users()->count() }}</td>
                        <td>
                            <div class="btn-group" role="group">
                                <a href="{{ route('roles.show', $role) }}" class="btn btn-sm btn-info" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="{{ route('roles.edit', $role) }}" class="btn btn-sm btn-warning" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                @if ($role->name !== 'super-admin' && $role->users()->count() === 0)
                                    <form action="{{ route('roles.destroy', $role) }}" method="POST" class="d-inline delete-role-form">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('js')
    <script>
        $(function () {
            $('#roles-table').DataTable({
                responsive: true,
                autoWidth: false,
                pageLength: 10,
                order: [[0, 'asc']],
            });

            $('.delete-role-form').on('submit', function (e) {
                e.preventDefault();
                const form = $(this);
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
                        form.off('submit').submit();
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
