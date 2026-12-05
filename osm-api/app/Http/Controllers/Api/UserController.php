<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLogService) {}

    public function index(Request $request)
    {
        $this->validateRequest($request, [
            'search' => ['sometimes', 'string', 'max:255'],
            'role_id' => ['sometimes', 'integer', 'exists:roles,id'],
            'is_active' => ['sometimes', 'boolean'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $users = User::query()->with('roles')
            ->when($request->filled('search'), fn ($query) => $query->where(function ($query) use ($request) {
                $term = '%'.$request->string('search')->trim().'%';
                $query->where('name', 'like', $term)->orWhere('email', 'like', $term);
            }))
            ->when($request->filled('role_id'), fn ($query) => $query->whereHas('roles', fn ($roles) => $roles->whereKey($request->integer('role_id'))))
            ->when($request->has('is_active'), fn ($query) => $query->where('is_active', $request->boolean('is_active')))
            ->latest('id')->paginate(max(1, min($request->integer('per_page', 15), 100)));

        return ApiResponse::success([
            'items' => collect($users->items())->map(fn (User $user) => $this->userData($user))->values(),
            'pagination' => [
                'current_page' => $users->currentPage(), 'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(), 'total' => $users->total(),
            ],
        ], 'Users retrieved successfully');
    }

    public function store(Request $request)
    {
        $data = $this->validateRequest($request, [
            'name' => ['required', 'string', 'max:255'], 'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'], 'is_active' => ['sometimes', 'boolean'],
            'role_ids' => ['sometimes', 'array'], 'role_ids.*' => ['integer', 'distinct', 'exists:roles,id'],
        ]);
        $roleIds = $data['role_ids'] ?? [];
        unset($data['role_ids']);
        $data['created_by'] = auth()->id();
        $data['updated_by'] = auth()->id();
        $user = DB::transaction(function () use ($data, $roleIds) {
            $user = User::create($data);
            $user->roles()->sync($this->rolePivotData($roleIds));
            $this->auditLogService->record($user, 'user.created', null, [
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => $user->is_active,
            ]);

            return $user->load('roles');
        });

        return ApiResponse::success($this->userData($user), 'User created successfully', 201);
    }

    public function show(User $user)
    {
        return ApiResponse::success($this->userData($user->load('roles')), 'User retrieved successfully');
    }

    public function update(Request $request, User $user)
    {
        $before = $user->only(['name', 'email', 'is_active']);
        $before['role_ids'] = $user->roles()->pluck('roles.id')->all();
        $data = $this->validateRequest($request, [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['sometimes', 'required', 'string', 'min:8'], 'is_active' => ['sometimes', 'boolean'],
            'role_ids' => ['sometimes', 'array'], 'role_ids.*' => ['integer', 'distinct', 'exists:roles,id'],
        ]);
        $roleIds = $data['role_ids'] ?? null;
        unset($data['role_ids']);
        $data['updated_by'] = auth()->id();
        $user = DB::transaction(function () use ($user, $data, $roleIds, $before) {
            if ($roleIds !== null) {
                $user->roles()->sync($this->rolePivotData($roleIds));
            }
            $user->update($data);
            $after = $user->only(['name', 'email', 'is_active']);
            $after['role_ids'] = $user->roles()->pluck('roles.id')->all();
            $this->auditLogService->record($user, 'user.updated', $before, $after);

            return $user->load('roles');
        });

        return ApiResponse::success($this->userData($user), 'User updated successfully');
    }

    public function destroy(User $user)
    {
        $before = ['is_active' => $user->is_active];
        DB::transaction(function () use ($user, $before) {
            $user->is_active = false;
            $user->updated_by = auth()->id();
            $user->deleted_by = auth()->id();
            $user->save();
            $user->delete();
            $this->auditLogService->record($user, 'user.deleted', $before, ['is_active' => false]);
        });

        return ApiResponse::success(null, 'User deactivated successfully');
    }

    private function rolePivotData(array $roleIds): array
    {
        return collect($roleIds)->mapWithKeys(fn ($id) => [$id => [
            'created_by' => auth()->id(), 'updated_by' => auth()->id(),
        ]])->all();
    }

    private function userData(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'is_active' => (bool) $user->is_active,
            'roles' => $user->roles->map(fn ($role) => $role->only(['id', 'name', 'slug']))->values(),
            'created_at' => $user->created_at?->toISOString(),
            'updated_at' => $user->updated_at?->toISOString(),
        ];
    }
}
