<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\OrderNote;
use App\Models\OrderStatusHistory;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Throwable;

class OrderActivityController extends Controller
{
    public function index(Request $request, Order $order)
    {
        $user = $request->user();
        if ($user->hasRole('staff') && ! $user->hasRole('admin') && $order->assigned_to !== $user->id) {
            abort(403, 'You may only access activity for orders assigned to you.');
        }

        $filters = $this->validateRequest($request, [
            'cursor' => ['sometimes', 'string'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $perPage = $filters['per_page'] ?? 25;
        $cursor = $this->decodeCursor($filters['cursor'] ?? null);
        $limit = $perPage + 1;

        $audits = $this->afterCursor(AuditLog::query()
            ->where('subject_type', Order::class)
            ->where('subject_id', $order->id)
            ->whereNotIn('action', ['order.status_changed', 'order.note_added']), 'audit', $cursor)
            ->orderByDesc('created_at')->orderByDesc('id')->limit($limit)
            ->get(['id', 'created_at', 'actor_id', 'action', 'old_values', 'new_values'])
            ->map(fn (AuditLog $activity) => $this->event($activity, 'audit'));

        $notes = $this->afterCursor(OrderNote::query()->where('order_id', $order->id), 'note', $cursor)
            ->orderByDesc('created_at')->orderByDesc('id')->limit($limit)
            ->get(['id', 'created_at', 'user_id', 'body'])
            ->map(fn (OrderNote $activity) => $this->event($activity, 'note'));

        $statuses = $this->afterCursor(OrderStatusHistory::query()->where('order_id', $order->id), 'status', $cursor)
            ->orderByDesc('created_at')->orderByDesc('id')->limit($limit)
            ->get(['id', 'created_at', 'changed_by', 'from_status', 'to_status', 'remarks'])
            ->map(fn (OrderStatusHistory $activity) => $this->event($activity, 'status'));

        $activities = $audits->concat($notes)->concat($statuses)
            ->sort(fn (array $first, array $second) => strcmp($second['cursor_created_at'], $first['cursor_created_at'])
                ?: ($second['activity_id'] <=> $first['activity_id'])
                ?: strcmp($second['source'], $first['source']))
            ->values();
        $hasMore = $activities->count() > $perPage;
        $page = $activities->take($perPage)->values();
        $actorIds = $page->pluck('actor_id')->filter()->unique();
        $actors = User::withTrashed()->whereIn('id', $actorIds)->get(['id', 'name'])->keyBy('id');
        $events = $page->map(function (array $activity) use ($actors) {
            return [
                'id' => $activity['source'].'-'.$activity['activity_id'],
                'source' => $activity['source'],
                'action' => $activity['action'],
                'actor' => $actors->get($activity['actor_id'])?->name ?? 'System',
                'created_at' => $activity['created_at'],
                'body' => $activity['body'],
                'from_status' => $activity['from_status'],
                'to_status' => $activity['to_status'],
                'remarks' => $activity['remarks'],
                'old_values' => $activity['old_values'],
                'new_values' => $activity['new_values'],
            ];
        });
        $lastActivity = $page->last();

        return ApiResponse::success([
            'events' => $events,
            'next_cursor' => $hasMore && $lastActivity ? $this->encodeCursor($lastActivity) : null,
            'has_more' => $hasMore,
        ], 'Order activity retrieved successfully');
    }

    private function afterCursor(Builder $query, string $source, ?array $cursor): Builder
    {
        if (! $cursor) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($cursor, $source) {
            $query->where('created_at', '<', $cursor['created_at'])
                ->orWhere(function (Builder $query) use ($cursor) {
                    $query->where('created_at', $cursor['created_at'])
                        ->where('id', '<', $cursor['activity_id']);
                });

            if ($source < $cursor['source']) {
                $query->orWhere(function (Builder $query) use ($cursor) {
                    $query->where('created_at', $cursor['created_at'])
                        ->where('id', $cursor['activity_id']);
                });
            }
        });
    }

    private function event(AuditLog|OrderNote|OrderStatusHistory $activity, string $source): array
    {
        return [
            'activity_id' => (int) $activity->id,
            'source' => $source,
            'action' => match ($source) {
                'note' => 'order.note_added',
                'status' => 'order.status_changed',
                default => $activity->action,
            },
            'actor_id' => match ($source) {
                'note' => $activity->user_id,
                'status' => $activity->changed_by,
                default => $activity->actor_id,
            },
            'created_at' => $activity->created_at?->toISOString(),
            'cursor_created_at' => $activity->created_at?->format('Y-m-d H:i:s'),
            'body' => $source === 'note' ? $activity->body : null,
            'from_status' => $source === 'status' ? $activity->from_status : null,
            'to_status' => $source === 'status' ? $activity->to_status : null,
            'remarks' => $source === 'status' ? $activity->remarks : null,
            'old_values' => $source === 'audit' ? $activity->old_values : null,
            'new_values' => $source === 'audit' ? $activity->new_values : null,
        ];
    }

    private function decodeCursor(?string $encoded): ?array
    {
        if ($encoded === null) {
            return null;
        }

        $padded = str_pad(strtr($encoded, '-_', '+/'), (int) ceil(strlen($encoded) / 4) * 4, '=');
        $decoded = base64_decode($padded, true);
        $cursor = $decoded === false ? null : json_decode($decoded, true);

        if (! is_array($cursor)
            || ! is_string($cursor['created_at'] ?? null)
            || ! is_numeric($cursor['activity_id'] ?? null)
            || ! in_array($cursor['source'] ?? null, ['audit', 'note', 'status'], true)) {
            throw ValidationException::withMessages(['cursor' => 'The activity cursor is invalid.']);
        }

        try {
            \Illuminate\Support\Carbon::createFromFormat('Y-m-d H:i:s', $cursor['created_at']);
        } catch (Throwable) {
            throw ValidationException::withMessages(['cursor' => 'The activity cursor is invalid.']);
        }

        $cursor['activity_id'] = (int) $cursor['activity_id'];

        return $cursor;
    }

    private function encodeCursor(array $activity): string
    {
        $payload = json_encode([
            'created_at' => $activity['cursor_created_at'],
            'activity_id' => $activity['activity_id'],
            'source' => $activity['source'],
        ], JSON_THROW_ON_ERROR);

        return rtrim(strtr(base64_encode($payload), '+/', '-_'), '=');
    }
}
