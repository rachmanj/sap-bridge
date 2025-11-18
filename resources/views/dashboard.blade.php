@extends('layouts.main')

@section('title_page')
    Dashboard
@endsection

@section('breadcrumb_title')
    <li class="breadcrumb-item active">Dashboard</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-lg-4 col-12">
            <div class="small-box bg-primary">
                <div class="inner">
                    <h3>{{ number_format($statistics['total_users']) }}</h3>
                    <p>Total Users</p>
                </div>
                <div class="icon">
                    <i class="fas fa-users"></i>
                </div>
                @if (Route::has('users.index'))
                    <a href="{{ route('users.index') }}" class="small-box-footer">
                        Manage users <i class="fas fa-arrow-circle-right"></i>
                    </a>
                @else
                    <span class="small-box-footer text-muted">Manage users</span>
                @endif
            </div>
        </div>

        <div class="col-lg-4 col-12">
            <div class="small-box bg-success">
                <div class="inner">
                    <h3>{{ number_format($statistics['total_roles']) }}</h3>
                    <p>Total Roles</p>
                </div>
                <div class="icon">
                    <i class="fas fa-user-shield"></i>
                </div>
                @if (Route::has('roles.index'))
                    <a href="{{ route('roles.index') }}" class="small-box-footer">
                        Manage roles <i class="fas fa-arrow-circle-right"></i>
                    </a>
                @else
                    <span class="small-box-footer text-muted">Manage roles</span>
                @endif
            </div>
        </div>

        <div class="col-lg-4 col-12">
            <div class="small-box bg-warning">
                <div class="inner">
                    <h3>{{ number_format($statistics['total_permissions']) }}</h3>
                    <p>Total Permissions</p>
                </div>
                <div class="icon">
                    <i class="fas fa-key"></i>
                </div>
                @if (Route::has('permissions.index'))
                    <a href="{{ route('permissions.index') }}" class="small-box-footer">
                        Manage permissions <i class="fas fa-arrow-circle-right"></i>
                    </a>
                @else
                    <span class="small-box-footer text-muted">Manage permissions</span>
                @endif
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-6 col-12">
            <div class="card">
                <div class="card-header border-0">
                    <h3 class="card-title">
                        <i class="fas fa-clipboard-check mr-2 text-primary"></i>
                        Quick Actions
                    </h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-sm-6 mb-3">
                            <button class="btn btn-outline-primary btn-block" data-toggle="modal"
                                    data-target="#inviteUserModal">
                                <i class="fas fa-user-plus mr-1"></i> Invite new user
                            </button>
                        </div>
                        <div class="col-sm-6 mb-3">
                            <button class="btn btn-outline-secondary btn-block" id="triggerRoleGuide">
                                <i class="fas fa-book-open mr-1"></i> Role assignment guide
                            </button>
                        </div>
                        <div class="col-sm-6 mb-3">
                            <button class="btn btn-outline-success btn-block" id="triggerAuditLog">
                                <i class="fas fa-history mr-1"></i> View audit trail
                            </button>
                        </div>
                        <div class="col-sm-6 mb-3">
                            <button class="btn btn-outline-warning btn-block" id="triggerSupport">
                                <i class="fas fa-life-ring mr-1"></i> Contact support
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6 col-12">
            <div class="card">
                <div class="card-header border-0">
                    <h3 class="card-title">
                        <i class="fas fa-bullhorn mr-2 text-success"></i>
                        Platform updates
                    </h3>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        <li class="media mb-3">
                            <span class="mr-3 text-primary">
                                <i class="fas fa-layer-group fa-2x"></i>
                            </span>
                            <div class="media-body">
                                <h6 class="mt-0 mb-1 font-weight-bold">AdminLTE integration ready</h6>
                                <small class="text-muted">
                                    Customize your dashboards with AdminLTE components and layout utilities.
                                </small>
                            </div>
                        </li>
                        <li class="media mb-3">
                            <span class="mr-3 text-warning">
                                <i class="fas fa-shield-alt fa-2x"></i>
                            </span>
                            <div class="media-body">
                                <h6 class="mt-0 mb-1 font-weight-bold">RBAC foundation in place</h6>
                                <small class="text-muted">
                                    Roles and permissions are now seeded. Adjust them to match your organization.
                                </small>
                            </div>
                        </li>
                        <li class="media">
                            <span class="mr-3 text-danger">
                                <i class="fas fa-table fa-2x"></i>
                            </span>
                            <div class="media-body">
                                <h6 class="mt-0 mb-1 font-weight-bold">DataTables ready to use</h6>
                                <small class="text-muted">
                                    Build interactive listings with built-in DataTables assets and helpers.
                                </small>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="inviteUserModal" tabindex="-1" role="dialog" aria-labelledby="inviteUserModalLabel"
         aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="inviteUserModalLabel">Invite new user</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p class="text-muted mb-3">
                        Share the following link with your colleague to invite them into the platform.
                    </p>
                    <div class="input-group">
                        <input type="text" class="form-control" id="inviteLink"
                               value="{{ url('/register') }}" readonly>
                        <div class="input-group-append">
                            <button class="btn btn-outline-primary" type="button" id="copyInviteLink">
                                <i class="fas fa-copy"></i>
                            </button>
                        </div>
                    </div>
                    <small class="form-text text-muted mt-2">Ensure the recipient has the necessary permissions once onboarded.</small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" data-dismiss="modal">Done</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.getElementById('copyInviteLink')?.addEventListener('click', function() {
            const linkInput = document.getElementById('inviteLink');
            linkInput.select();
            linkInput.setSelectionRange(0, 99999);
            document.execCommand('copy');
            toastr.success('Invite link copied to clipboard.');
        });

        document.getElementById('triggerRoleGuide')?.addEventListener('click', function() {
            Swal.fire({
                title: 'Role assignment guide',
                html: `<p class="text-left">1. Navigate to the Roles page.<br>
                       2. Review available permissions.<br>
                       3. Assign roles to users based on the principle of least privilege.</p>`,
                icon: 'info',
            });
        });

        document.getElementById('triggerAuditLog')?.addEventListener('click', function() {
            toastr.info('Audit trail module is coming soon.');
        });

        document.getElementById('triggerSupport')?.addEventListener('click', function() {
            Swal.fire({
                title: 'Need assistance?',
                text: 'Reach our support team at support@sap-bridge.local',
                icon: 'question',
            });
        });
    </script>
@endpush
