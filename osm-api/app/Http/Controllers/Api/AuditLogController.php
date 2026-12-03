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
        $logs = AuditLog::query()->with('actor:id,name')
            ->when($request->filled('subject_type'), fn ($q) => $q->where('subject_type', $request->string('subject_type')))
            ->when($request->filled('subject_id'), fn ($q) => $q->where('subject_id', $request->integer('subject_id')))
            ->when($request->filled('actor_id'), fn ($q) => $q->where('actor_id', $request->integer('actor_id')))
            ->when($request->filled('action'), fn ($q) => $q->where('action', $request->string('action')))
            ->latest()->paginate(max(1, min($request->integer('per_page', 30), 100)));

        return ApiResponse::success($logs, 'Audit logs retrieved successfully');
    }

    public function show(AuditLog $auditLog)
    {
        return ApiResponse::success($auditLog->load('actor:id,name', 'subject'), 'Audit log retrieved successfully');
    }
}
