<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRoleRequest;
use App\Http\Requests\Admin\UpdateRoleRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index(): View
    {
        $this->authorize('manage roles');
        $roles = Role::with('permissions')->orderBy('name')->get();

        return view('admin.roles.index', compact('roles'));
    }

    public function create(): View
    {
        $this->authorize('manage roles');
        $permissions = $this->getPermissionsGroupedByModule();

        return view('admin.roles.create', compact('permissions'));
    }

    public function store(StoreRoleRequest $request): RedirectResponse
    {
        $role = Role::create([
            'name' => $request->string('name')->lower()->trim(),
            'guard_name' => config('permission.defaults.guard', 'web'),
        ]);

        if ($request->has('permissions')) {
            $role->syncPermissions($request->input('permissions'));
        }

        return redirect()->route('roles.index')
            ->with('success', 'Role created successfully.');
    }

    public function show(Role $role): View
    {
        $this->authorize('manage roles');
        $role->load('permissions', 'users');

        return view('admin.roles.show', compact('role'));
    }

    public function edit(Role $role): View
    {
        $this->authorize('manage roles');
        $permissions = $this->getPermissionsGroupedByModule();
        $role->load('permissions');

        return view('admin.roles.edit', compact('role', 'permissions'));
    }

    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        if ($role->name === 'super-admin' && $request->input('name') !== 'super-admin') {
            return redirect()->route('roles.index')
                ->with('error', 'Cannot rename super-admin role.');
        }

        $role->update([
            'name' => $request->string('name')->lower()->trim(),
        ]);

        if ($request->has('permissions')) {
            $role->syncPermissions($request->input('permissions'));
        } else {
            $role->syncPermissions([]);
        }

        return redirect()->route('roles.index')
            ->with('success', 'Role updated successfully.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        $this->authorize('manage roles');

        if ($role->name === 'super-admin') {
            return redirect()->route('roles.index')
                ->with('error', 'Cannot delete super-admin role.');
        }

        if ($role->users()->count() > 0) {
            return redirect()->route('roles.index')
                ->with('error', 'Cannot delete role that is assigned to users.');
        }

        $role->delete();

        return redirect()->route('roles.index')
            ->with('success', 'Role deleted successfully.');
    }

    protected function getPermissionsGroupedByModule(): array
    {
        $permissions = Permission::orderBy('name')->get();

        $grouped = [
            'Dashboard' => [],
            'User Management' => [],
            'Role & Permission' => [],
            'Other' => [],
        ];

        foreach ($permissions as $permission) {
            $module = $this->getPermissionModule($permission->name);
            if (!isset($grouped[$module])) {
                $grouped[$module] = [];
            }
            $grouped[$module][] = $permission;
        }

        return array_filter($grouped);
    }

    protected function getPermissionModule(string $permissionName): string
    {
        if (str_contains($permissionName, 'dashboard')) {
            return 'Dashboard';
        }

        if (str_contains($permissionName, 'user')) {
            return 'User Management';
        }

        if (str_contains($permissionName, 'role') || str_contains($permissionName, 'permission')) {
            return 'Role & Permission';
        }

        return 'Other';
    }
}
