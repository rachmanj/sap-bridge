<!-- Main Sidebar Container -->
<aside class="main-sidebar sidebar-dark-primary elevation-4">
    <!-- Brand Logo -->
    <a href="/dashboard" class="brand-link">
        <img src="{{ asset('adminlte/dist/img/AdminLTELogo.png') }}" alt="AdminLTE Logo"
            class="brand-image img-circle elevation-3" style="opacity: .8">
        <span class="brand-text font-weight-light">SAP-Bridge</span>
    </a>

    <!-- Sidebar -->
    <div class="sidebar">
        <!-- Sidebar Menu -->
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu"
                data-accordion="false">
                <li class="nav-item">
                    <a href="{{ route('dashboard') }}"
                       class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-tachometer-alt"></i>
                        <p>Dashboard</p>
                    </a>
                </li>

                <li class="nav-header">ADMINISTRATION</li>

                @canany(['manage users', 'manage roles', 'manage permissions'])
                    <li class="nav-item {{ request()->routeIs('users.*') || request()->routeIs('roles.*') || request()->routeIs('permissions.*') ? 'menu-open' : '' }}">
                        <a href="#"
                           class="nav-link {{ request()->routeIs('users.*') || request()->routeIs('roles.*') || request()->routeIs('permissions.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-user-shield"></i>
                            <p>
                                Access Control
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            @can('manage users')
                                @if (Route::has('users.index'))
                                    <li class="nav-item">
                                        <a href="{{ route('users.index') }}"
                                           class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                                            <i class="far fa-circle nav-icon"></i>
                                            <p>Users</p>
                                        </a>
                                    </li>
                                @endif
                            @endcan
                            @can('manage roles')
                                @if (Route::has('roles.index'))
                                    <li class="nav-item">
                                        <a href="{{ route('roles.index') }}"
                                           class="nav-link {{ request()->routeIs('roles.*') ? 'active' : '' }}">
                                            <i class="far fa-circle nav-icon"></i>
                                            <p>Roles</p>
                                        </a>
                                    </li>
                                @endif
                            @endcan
                            @can('manage permissions')
                                @if (Route::has('permissions.index'))
                                    <li class="nav-item">
                                        <a href="{{ route('permissions.index') }}"
                                           class="nav-link {{ request()->routeIs('permissions.*') ? 'active' : '' }}">
                                            <i class="far fa-circle nav-icon"></i>
                                            <p>Permissions</p>
                                        </a>
                                    </li>
                                @endif
                            @endcan
                        </ul>
                    </li>
                @endcanany

                <li class="nav-header">ACCOUNTING</li>

                <li class="nav-item {{ request()->routeIs('accounting.*') ? 'menu-open' : '' }}">
                    <a href="#"
                       class="nav-link {{ request()->routeIs('accounting.*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-book"></i>
                        <p>
                            Accounting
                            <i class="right fas fa-angle-left"></i>
                        </p>
                    </a>
                    <ul class="nav nav-treeview">
                        @if (Route::has('accounting.dashboard'))
                            <li class="nav-item">
                                <a href="{{ route('accounting.dashboard') }}"
                                   class="nav-link {{ request()->routeIs('accounting.dashboard') ? 'active' : '' }}">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Dashboard</p>
                                </a>
                            </li>
                        @endif
                        <li class="nav-item {{ request()->routeIs('accounting.financial-statements.*') ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ request()->routeIs('accounting.financial-statements.*') ? 'active' : '' }}">
                                <i class="far fa-circle nav-icon"></i>
                                <p>
                                    Financial Statements
                                    <i class="right fas fa-angle-left"></i>
                                </p>
                            </a>
                            <ul class="nav nav-treeview">
                                @if (Route::has('accounting.financial-statements.balance-sheet'))
                                    <li class="nav-item">
                                        <a href="{{ route('accounting.financial-statements.balance-sheet') }}"
                                           class="nav-link {{ request()->routeIs('accounting.financial-statements.balance-sheet') ? 'active' : '' }}">
                                            <i class="far fa-dot-circle nav-icon"></i>
                                            <p>Balance Sheet</p>
                                        </a>
                                    </li>
                                @endif
                                @if (Route::has('accounting.financial-statements.profit-loss'))
                                    <li class="nav-item">
                                        <a href="{{ route('accounting.financial-statements.profit-loss') }}"
                                           class="nav-link {{ request()->routeIs('accounting.financial-statements.profit-loss') ? 'active' : '' }}">
                                            <i class="far fa-dot-circle nav-icon"></i>
                                            <p>Profit & Loss</p>
                                        </a>
                                    </li>
                                @endif
                                @if (Route::has('accounting.financial-statements.trial-balance'))
                                    <li class="nav-item">
                                        <a href="{{ route('accounting.financial-statements.trial-balance') }}"
                                           class="nav-link {{ request()->routeIs('accounting.financial-statements.trial-balance') ? 'active' : '' }}">
                                            <i class="far fa-dot-circle nav-icon"></i>
                                            <p>Trial Balance</p>
                                        </a>
                                    </li>
                                @endif
                            </ul>
                        </li>
                        @if (Route::has('accounting.account-statements.index'))
                            <li class="nav-item">
                                <a href="{{ route('accounting.account-statements.index') }}"
                                   class="nav-link {{ request()->routeIs('accounting.account-statements.*') ? 'active' : '' }}">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Account Statements</p>
                                </a>
                            </li>
                        @endif
                        <li class="nav-header" style="padding: 0.5rem 1rem 0.5rem 1rem; font-size: 0.75rem; font-weight: 600; color: #c2c7d0;">IMPORT</li>
                        @if (Route::has('accounting.accounts.import'))
                            <li class="nav-item">
                                <a href="{{ route('accounting.accounts.import') }}"
                                   class="nav-link {{ request()->routeIs('accounting.accounts.*') ? 'active' : '' }}">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Chart of Accounts</p>
                                </a>
                            </li>
                        @endif
                        @if (Route::has('accounting.journal-entries.import'))
                            <li class="nav-item">
                                <a href="{{ route('accounting.journal-entries.import') }}"
                                   class="nav-link {{ request()->routeIs('accounting.journal-entries.*') ? 'active' : '' }}">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Journal Entries</p>
                                </a>
                            </li>
                        @endif
                        @can('sap-sync')
                            @if (Route::has('accounting.sap-sync.index'))
                                <li class="nav-item">
                                    <a href="{{ route('accounting.sap-sync.index') }}"
                                       class="nav-link {{ request()->routeIs('accounting.sap-sync.*') ? 'active' : '' }}">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>SAP-Sync</p>
                                    </a>
                                </li>
                            @endif
                        @endcan
                    </ul>
                </li>

                <li class="nav-header">SUPPORT</li>

                <li class="nav-item">
                    <a href="https://github.com/rachmanj/genaf-app.git" target="_blank" class="nav-link">
                        <i class="nav-icon fas fa-external-link-alt"></i>
                        <p>Layout Reference</p>
                    </a>
                </li>
            </ul>
        </nav>
        <!-- /.sidebar-menu -->
    </div>
    <!-- /.sidebar -->
</aside>
