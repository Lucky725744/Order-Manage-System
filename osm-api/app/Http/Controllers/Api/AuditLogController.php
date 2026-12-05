<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $filters = $this->validateRequest($request, [
            'search' => ['sometimes', 'string', 'max:255'],
            'subject_type' => ['sometimes', 'string', 'max:255'],
            'subject_id' => ['sometimes', 'integer', 'min:1'],
            'actor_id' => ['sometimes', 'integer', 'min:1'],
            'action' => ['sometimes', 'string', 'max:255'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $logs = AuditLog::query()->with('actor:id,name')
            ->when(isset($filters['subject_type']), fn ($q) => $q->where('subject_type', $filters['subject_type']))
            ->when(isset($filters['subject_id']), fn ($q) => $q->where('subject_id', $filters['subject_id']))
            ->when(isset($filters['actor_id']), fn ($q) => $q->where('actor_id', $filters['actor_id']))
            ->when(isset($filters['action']), fn ($q) => $q->where('action', $filters['action']))
            ->when(! empty($filters['search']), function ($q) use ($filters) {
                $term = '%'.$filters['search'].'%';
                $q->where(function ($query) use ($term) {
                    $query->where('action', 'like', $term)
                        ->orWhere('subject_type', 'like', $term)
                        ->orWhere('subject_id', 'like', $term)
                        ->orWhereHas('actor', fn ($actor) => $actor->where('name', 'like', $term));
                });
            })
            ->latest()
            ->paginate($filters['per_page'] ?? 30);

        return ApiResponse::success($logs, 'Audit logs retrieved successfully');
    }

    public function show(AuditLog $auditLog)
    {
        return ApiResponse::success($auditLog->load('actor:id,name', 'subject'), 'Audit log retrieved successfully');
    }
}
