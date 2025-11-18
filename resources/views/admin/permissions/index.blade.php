@extends('layouts.main')

@section('title_page')
    Permissions
@endsection

@section('breadcrumb_title')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Permissions</li>
@endsection

@section('content')
    <div class="card card-outline card-warning">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">
                <i class="fas fa-key mr-2"></i>
                Permission matrix
            </h3>
            <button class="btn btn-sm btn-outline-warning" id="sync-permissions">
                <i class="fas fa-sync mr-1"></i> Sync from code
            </button>
        </div>
        <div class="card-body">
            <table id="permissions-table" class="table table-striped table-bordered">
                <thead>
                <tr>
                    <th>Name</th>
                    <th>Guard</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($permissions as $permission)
                    <tr>
                        <td>{{ $permission->name }}</td>
                        <td>{{ $permission->guard_name }}</td>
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
            $('#permissions-table').DataTable({
                responsive: true,
                autoWidth: false,
                pageLength: 15,
                order: [[0, 'asc']],
            });

            $('#sync-permissions').on('click', function () {
                Swal.fire({
                    title: 'Synchronise permissions?',
                    text: 'This will regenerate permission definitions from code.',
                    icon: 'question',
                    showCancelButton: true,
                }).then((result) => {
                    if (result.isConfirmed) {
                        toastr.success('Permission sync queued.');
                    }
                });
            });
        });
    </script>
@endpush
