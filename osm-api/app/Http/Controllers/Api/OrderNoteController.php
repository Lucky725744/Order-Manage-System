<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\AuditLogService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderNoteController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLogService) {}

    public function index(Order $order)
    {
        $this->ensureStaffAssignment($order);
        return ApiResponse::success($order->notesHistory()->with('user:id,name')->paginate(30), 'Order notes retrieved successfully');
    }

    public function store(Request $request, Order $order)
    {
        $this->ensureStaffAssignment($order);
        $data = $this->validateRequest($request, ['body' => ['required', 'string', 'max:10000']]);
        $note = DB::transaction(function () use ($order, $data) {
            $note = $order->notesHistory()->create([
                'user_id' => auth()->id(),
                'created_by' => auth()->id(),
                'updated_by' => auth()->id(),
                'body' => $data['body'],
            ]);
            $this->auditLogService->record($note, 'order.note_added', null, ['order_id' => $order->id, 'body' => $note->body]);

            return $note;
        });

        return ApiResponse::success($note->load('user:id,name'), 'Note added successfully', 201);
    }

    public function destroy(Order $order, int $note)
    {
        $this->ensureStaffAssignment($order);
        DB::transaction(function () use ($order, $note) {
            $note = $order->notesHistory()->findOrFail($note);
            $note->deleted_by = $note->updated_by = auth()->id();
            $note->save();
            $note->delete();
            $this->auditLogService->record($note, 'order.note_deleted', ['body' => $note->body], null);
        });

        return ApiResponse::success(null, 'Note deleted successfully');
    }

    private function ensureStaffAssignment(Order $order): void
    {
        $user = auth()->user();
        if ($user->hasRole('staff') && $order->assigned_to !== $user->id) {
            abort(403, 'You may only access notes for orders assigned to you.');
        }
    }
}
