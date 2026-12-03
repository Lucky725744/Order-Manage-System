<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Services\AuditLogService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLogService) {}

    public function index()
    {
        return ApiResponse::success(Role::with('permissions')->orderBy('name')->paginate(50), 'Roles retrieved successfully');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'], 'slug' => ['required', 'string', 'max:255', 'alpha_dash', 'unique:roles,slug'],
            'description' => ['nullable', 'string'], 'permission_ids' => ['sometimes', 'array'],
            'permission_ids.*' => ['integer', 'distinct', 'exists:permissions,id'],
        ]);
        $ids = $data['permission_ids'] ?? [];
        unset($data['permission_ids']);
        $data['created_by'] = $data['updated_by'] = auth()->id();
        $role = DB::transaction(function () use ($data, $ids) {
            $role = Role::create($data);
            $role->permissions()->sync($this->permissionPivotData($ids));
            $this->auditLogService->record($role, 'role.created', null, $role->only(['name', 'slug', 'description']));

            return $role->load('permissions');
        });

        return ApiResponse::success($role, 'Role created successfully', 201);
    }

    public function show(Role $role)
    {
        return ApiResponse::success($role->load(['permissions', 'users']), 'Role retrieved successfully');
    }

    public function update(Request $request, Role $role)
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'slug' => ['sometimes', 'required', 'string', 'max:255', 'alpha_dash', Rule::unique('roles', 'slug')->ignore($role->id)],
            'description' => ['sometimes', 'nullable', 'string'], 'permission_ids' => ['sometimes', 'array'],
            'permission_ids.*' => ['integer', 'distinct', 'exists:permissions,id'],
        ]);
        if (array_key_exists('permission_ids', $data)) {
            $permissionIds = $data['permission_ids'];
            unset($data['permission_ids']);
        } else {
            $permissionIds = null;
        }
        $data['updated_by'] = auth()->id();
        $role = DB::transaction(function () use ($role, $data, $permissionIds) {
            $before = $role->only(['name', 'slug', 'description']);
            $before['permission_ids'] = $role->permissions()->pluck('permissions.id')->all();
            if ($permissionIds !== null) {
                $role->permissions()->sync($this->permissionPivotData($permissionIds));
            }
            $role->update($data);
            $after = $role->only(['name', 'slug', 'description']);
            $after['permission_ids'] = $role->permissions()->pluck('permissions.id')->all();
            $this->auditLogService->record($role, 'role.updated', $before, $after);

            return $role->load('permissions');
        });

        return ApiResponse::success($role, 'Role updated successfully');
    }

    public function destroy(Role $role)
    {
        DB::transaction(function () use ($role) {
            $before = $role->only(['name', 'slug']);
            $role->deleted_by = $role->updated_by = auth()->id();
            $role->save();
            $role->delete();
            $this->auditLogService->record($role, 'role.deleted', $before, null);
        });

        return ApiResponse::success(null, 'Role deleted successfully');
    }

    private function permissionPivotData(array $ids): array
    {
        return collect($ids)->mapWithKeys(fn ($id) => [$id => [
            'created_by' => auth()->id(), 'updated_by' => auth()->id(),
        ]])->all();
    }
}
