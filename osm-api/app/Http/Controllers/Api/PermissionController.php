<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Services\AuditLogService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PermissionController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLogService) {}

    public function index()
    {
        return ApiResponse::success(Permission::with('roles')->orderBy('name')->paginate(100), 'Permissions retrieved successfully');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'], 'slug' => ['required', 'string', 'max:255', 'alpha_dash', 'unique:permissions,slug'],
            'description' => ['nullable', 'string'],
        ]);
        $data['created_by'] = $data['updated_by'] = auth()->id();
        $permission = DB::transaction(function () use ($data) {
            $permission = Permission::create($data);
            $this->auditLogService->record($permission, 'permission.created', null, $permission->only(['name', 'slug', 'description']));

            return $permission;
        });

        return ApiResponse::success($permission, 'Permission created successfully', 201);
    }

    public function show(Permission $permission)
    {
        return ApiResponse::success($permission->load('roles'), 'Permission retrieved successfully');
    }

    public function update(Request $request, Permission $permission)
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'slug' => ['sometimes', 'required', 'string', 'max:255', 'alpha_dash', Rule::unique('permissions', 'slug')->ignore($permission->id)],
            'description' => ['sometimes', 'nullable', 'string'],
        ]);
        $data['updated_by'] = auth()->id();
        $permission = DB::transaction(function () use ($permission, $data) {
            $before = $permission->only(['name', 'slug', 'description']);
            $permission->update($data);
            $this->auditLogService->record($permission, 'permission.updated', $before, $permission->only(['name', 'slug', 'description']));

            return $permission;
        });

        return ApiResponse::success($permission, 'Permission updated successfully');
    }

    public function destroy(Permission $permission)
    {
        DB::transaction(function () use ($permission) {
            $before = $permission->only(['name', 'slug']);
            $permission->deleted_by = $permission->updated_by = auth()->id();
            $permission->save();
            $permission->delete();
            $this->auditLogService->record($permission, 'permission.deleted', $before, null);
        });

        return ApiResponse::success(null, 'Permission deleted successfully');
    }
}
