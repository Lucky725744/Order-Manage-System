<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PermissionController extends Controller
{
    
    public function index()
    {
        return ApiResponse::success(Permission::with('roles')->orderBy('name')->paginate(100), 'Permissions retrieved successfully');
    }

    public function store(Request $request)
    {
        $data = $this->validateRequest($request, [
            'name' => ['required', 'string', 'max:255', 'unique:permissions,name'],
            'description' => ['nullable', 'string'],
        ]);
        $data['created_by'] = $data['updated_by'] = auth()->id();
        $permission = DB::transaction(function () use ($data) {
            $permission = Permission::create($data);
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
        $data = $this->validateRequest($request, [
            'name' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('permissions', 'name')->ignore($permission->id)],
            'description' => ['sometimes', 'nullable', 'string'],
        ]);
        $data['updated_by'] = auth()->id();
        $permission = DB::transaction(function () use ($permission, $data) {
            $before = $permission->only(['name', 'slug', 'description']);
            $permission->update($data);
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
        });

        return ApiResponse::success(null, 'Permission deleted successfully');
    }
}
