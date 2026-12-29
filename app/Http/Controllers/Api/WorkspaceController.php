<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\Board;
use App\Models\Card;
use App\Models\DashboardLayout;
use Carbon\Carbon;
use Illuminate\Http\Request;

class WorkspaceController extends Controller
{
    public function overview(Request $request)
    {
        $user = $request->user();
        $boardIds = $user->boards()->pluck('id');

        $cards = Card::with('column.board:id,name,key_prefix')
            ->whereHas('column', fn ($q) => $q->whereIn('board_id', $boardIds))
            ->get();

        $today = now()->startOfDay();

        $total = $cards->count();
        $completed = $cards->filter(fn (Card $c) => $c->completed_at !== null || Card::isDoneStatus($c->status ?? $c->column->name))->count();
        $open = $total - $completed;
        $overdue = $cards->filter(function (Card $c) use ($today) {
            $isDone = $c->completed_at !== null || Card::isDoneStatus($c->status ?? $c->column->name);

            return ! $isDone && $c->due_date && $c->due_date->lt($today);
        })->count();

        $byStatus = $cards->groupBy(fn (Card $c) => $c->status ?: $c->column->name)
            ->map(fn ($group, $name) => [
                'name' => $name,
                'count' => $group->count(),
            ])
            ->sortByDesc('count')
            ->values();

        $canonicalPriorities = ['Critical', 'High', 'Medium', 'Low'];
        $byPriority = collect($canonicalPriorities)->map(fn (string $p) => [
            'name' => $p,
            'count' => $cards->where('priority', $p)->count(),
        ]);

        // Include any legacy priority values only if records actually use them
        foreach (['Highest', 'Lowest'] as $legacy) {
            $cnt = $cards->where('priority', $legacy)->count();
            if ($cnt > 0) {
                $byPriority->push(['name' => $legacy, 'count' => $cnt]);
            }
        }

        $recentlyUpdated = $cards->sortByDesc('updated_at')
            ->take(8)
            ->values()
            ->map(fn (Card $c) => [
                'id' => $c->id,
                'board_id' => $c->column->board_id,
                'board_name' => $c->column->board->name,
                'key' => $c->issue_key ?? ('SP-'.$c->id),
                'title' => $c->title,
                'type' => $c->type ?? 'Bug',
                'priority' => $c->priority ?? 'Medium',
                'status' => $c->status ?? $c->column->name,
                'due_date' => $c->due_date?->format('Y-m-d'),
                'updated_at' => $c->updated_at,
            ]);

        return response()->json([
            'total_issues' => $total,
            'open_issues' => $open,
            'completed_issues' => $completed,
            'overdue_issues' => $overdue,
            'by_status' => $byStatus,
            'by_priority' => $byPriority->values(),
            'recently_updated' => $recentlyUpdated,
        ]);
    }

    public function search(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $user = $request->user();

        if ($q === '') {
            return response()->json(['boards' => [], 'items' => []]);
        }

        $like = '%'.$q.'%';

        $boards = $user->boards()
            ->where('name', 'like', $like)
            ->limit(8)
            ->get(['id', 'name', 'key_prefix', 'is_starred']);

        $boardIds = $user->boards()->pluck('id');

        $items = Card::with('column:id,board_id,name')
            ->whereHas('column', fn ($query) => $query->whereIn('board_id', $boardIds))
            ->where(function ($query) use ($like) {
                $query->where('issue_key', 'like', $like)
                    ->orWhere('title', 'like', $like)
                    ->orWhere('description', 'like', $like);
            })
            ->orderByDesc('updated_at')
            ->limit(15)
            ->get()
            ->map(fn (Card $card) => [
                'id' => $card->id,
                'board_id' => $card->column->board_id,
                'column_id' => $card->column_id,
                'key' => $card->issue_key ?? ('SP-'.$card->id),
                'title' => $card->title,
                'type' => $card->type ?? 'Bug',
                'priority' => $card->priority ?? 'Medium',
                'status' => $card->status ?? $card->column->name,
            ]);

        return response()->json([
            'boards' => $boards,
            'items' => $items,
        ]);
    }

    public function updateNotificationPreferences(Request $request)
    {
        $validated = $request->validate([
            'email_updates_enabled' => ['sometimes', 'boolean'],
            'email_reminders_enabled' => ['sometimes', 'boolean'],
        ]);

        $user = $request->user();
        $user->forceFill($validated)->save();

        return response()->json([
            'email_updates_enabled' => (bool) ($user->email_updates_enabled ?? true),
            'email_reminders_enabled' => (bool) ($user->email_reminders_enabled ?? true),
        ]);
    }

    public function notifications(Request $request)
    {
        $user = $request->user();
        $items = AppNotification::where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $unreadCount = AppNotification::where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();

        return response()->json([
            'unread_count' => $unreadCount,
            'items' => $items,
        ]);
    }

    public function markNotificationsRead(Request $request)
    {
        $user = $request->user();
        $id = $request->input('id');

        $query = AppNotification::where('user_id', $user->id)->whereNull('read_at');
        if ($id) {
            $query->where('id', (int) $id);
        }
        $query->update(['read_at' => now()]);

        return response()->json([
            'unread_count' => AppNotification::where('user_id', $user->id)->whereNull('read_at')->count(),
        ]);
    }

    public function toggleStar(Board $board)
    {
        $board->is_starred = ! $board->is_starred;
        $board->save();

        return response()->json([
            'id' => $board->id,
            'is_starred' => (bool) $board->is_starred,
        ]);
    }

    public function activity(Request $request, Board $board)
    {
        $query = ActivityLog::where('board_id', $board->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($request->filled('card_id')) {
            $query->where('card_id', (int) $request->query('card_id'));
        }

        return response()->json($query->limit(100)->get());
    }

    public function summary(Board $board)
    {
        $board->load('columns.cards');
        $cards = $board->columns->flatMap->cards;
        $now = now();
        $sevenDaysAgo = $now->copy()->subDays(7);
        $sevenDaysAhead = $now->copy()->addDays(7)->endOfDay();

        $completedLast7 = $cards->filter(fn ($c) => $c->completed_at && $c->completed_at->gte($sevenDaysAgo))->count();
        $updatedLast7 = $cards->filter(fn ($c) => $c->updated_at && $c->updated_at->gte($sevenDaysAgo))->count();
        $createdLast7 = $cards->filter(fn ($c) => $c->created_at && $c->created_at->gte($sevenDaysAgo))->count();
        $dueNext7 = $cards->filter(function ($c) use ($now, $sevenDaysAhead) {
            if (! $c->due_date || $c->completed_at) {
                return false;
            }

            return $c->due_date->gte($now->copy()->startOfDay()) && $c->due_date->lte($sevenDaysAhead);
        })->count();

        $statusCounts = $board->columns->map(fn ($col) => [
            'column_id' => $col->id,
            'name' => $col->name,
            'count' => $col->cards->count(),
        ])->values();

        $total = $cards->count();

        $priorityCounts = collect(Card::PRIORITIES)->map(fn ($p) => [
            'priority' => $p,
            'count' => $cards->where('priority', $p)->count(),
        ])->values();

        $typeCounts = collect(Card::TYPES)->map(function ($t) use ($cards, $total) {
            $count = $cards->where('type', $t)->count();

            return [
                'type' => $t,
                'count' => $count,
                'percent' => $total > 0 ? round(($count / $total) * 100) : 0,
            ];
        })->values();

        $workload = $cards->groupBy(fn ($c) => $c->assignee_name ?: 'Unassigned')
            ->map(fn ($group, $name) => [
                'assignee' => $name,
                'count' => $group->count(),
            ])->values();

        $epics = $cards->where('type', 'Epic')->map(function ($epic) use ($cards) {
            $children = $cards->where('parent_id', $epic->id);
            $done = $children->filter(fn ($c) => $c->completed_at !== null || Card::isDoneStatus($c->status))->count();
            $childCount = $children->count();

            return [
                'id' => $epic->id,
                'key' => $epic->issue_key ?? ('SP-'.$epic->id),
                'title' => $epic->title,
                'total_children' => $childCount,
                'completed_children' => $done,
                'percent' => $childCount > 0 ? round(($done / $childCount) * 100) : 0,
            ];
        })->values();

        $recentActivity = ActivityLog::where('board_id', $board->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        return response()->json([
            'total_items' => $total,
            'completed_last_7_days' => $completedLast7,
            'updated_last_7_days' => $updatedLast7,
            'created_last_7_days' => $createdLast7,
            'due_next_7_days' => $dueNext7,
            'status_overview' => $statusCounts,
            'priority_breakdown' => $priorityCounts,
            'type_breakdown' => $typeCounts,
            'team_workload' => $workload,
            'epic_progress' => $epics,
            'recent_activity' => $recentActivity,
        ]);
    }

    public function reports(Request $request, Board $board)
    {
        $board->load('columns.cards');
        $allCards = $board->columns->flatMap->cards;

        $days = $request->query('days', '14');
        $cutoff = is_numeric($days) ? now()->subDays((int) $days)->startOfDay() : null;

        $filtered = $allCards->filter(function ($c) use ($request, $cutoff) {
            if ($cutoff && $c->created_at && $c->created_at->lt($cutoff)) {
                return false;
            }
            if ($request->filled('type') && $c->type !== $request->query('type')) {
                return false;
            }
            if ($request->filled('priority') && $c->priority !== $request->query('priority')) {
                return false;
            }
            if ($request->filled('assignee')) {
                $target = $request->query('assignee') === 'Unassigned' ? null : $request->query('assignee');
                if ($c->assignee_name !== $target) {
                    return false;
                }
            }

            return true;
        });

        $now = now();
        $completedItems = $filtered->filter(fn ($c) => $c->completed_at !== null || $c->resolved_at !== null);

        $leadTimes = $completedItems->map(function ($c) {
            $doneAt = $c->resolved_at ?? $c->completed_at;
            return max(0, $c->created_at->diffInMinutes($doneAt) / 60);
        });
        $avgLeadHours = $leadTimes->count() > 0 ? round($leadTimes->avg(), 1) : null;

        $firstColName = $board->columns->first()?->name;
        $firstMovesOut = collect();
        if ($firstColName !== null && $completedItems->isNotEmpty()) {
            $firstMovesOut = ActivityLog::where('board_id', $board->id)
                ->whereIn('card_id', $completedItems->pluck('id'))
                ->where('action', 'moved')
                ->where('old_value', $firstColName)
                ->orderBy('created_at')
                ->orderBy('id')
                ->get()
                ->groupBy('card_id')
                ->map(fn ($logs) => $logs->first());
        }

        $cycleTimes = $completedItems->map(function ($c) use ($firstMovesOut) {
            $moveLog = $firstMovesOut->get($c->id);
            if (! $moveLog || ! $moveLog->created_at) {
                return null;
            }
            $doneAt = $c->resolved_at ?? $c->completed_at;
            return max(0, $moveLog->created_at->diffInMinutes($doneAt) / 60);
        })->filter(fn ($v) => $v !== null);

        $avgCycleHours = $cycleTimes->count() > 0 ? round($cycleTimes->avg(), 1) : null;

        $overdueCount = $filtered->filter(function ($c) use ($now) {
            return $c->due_date && ! $c->completed_at && $c->due_date->lt($now->copy()->startOfDay());
        })->count();

        $reopenedLogs = ActivityLog::where('board_id', $board->id)
            ->where('action', 'moved')
            ->get()
            ->filter(fn ($log) => Card::isDoneStatus($log->old_value) && ! Card::isDoneStatus($log->new_value));

        $openBugs = $filtered->filter(fn ($c) => ($c->type ?? 'Bug') === 'Bug' && ! $c->completed_at)->count();

        $trendDays = is_numeric($days) ? min(30, max(7, (int) $days)) : 14;
        $trends = [];
        for ($i = $trendDays - 1; $i >= 0; $i--) {
            $day = Carbon::today()->subDays($i)->format('Y-m-d');
            $trends[] = [
                'date' => $day,
                'created' => $filtered->filter(fn ($c) => $c->created_at?->format('Y-m-d') === $day)->count(),
                'completed' => $filtered->filter(fn ($c) => $c->completed_at?->format('Y-m-d') === $day)->count(),
            ];
        }

        $epics = $allCards->where('type', 'Epic')->map(function ($epic) use ($allCards) {
            $children = $allCards->where('parent_id', $epic->id);
            $done = $children->filter(fn ($c) => $c->completed_at !== null || Card::isDoneStatus($c->status))->count();
            $childCount = $children->count();

            return [
                'id' => $epic->id,
                'key' => $epic->issue_key ?? ('SP-'.$epic->id),
                'title' => $epic->title,
                'total_children' => $childCount,
                'completed_children' => $done,
                'percent' => $childCount > 0 ? round(($done / $childCount) * 100) : 0,
            ];
        })->values();

        return response()->json([
            'total_items' => $filtered->count(),
            'completed_count' => $completedItems->count(),
            'updated_count' => $filtered->filter(fn ($c) => $c->updated_at && $c->updated_at->gte($now->copy()->subDays(7)))->count(),
            'created_count' => $filtered->filter(fn ($c) => $c->created_at && $c->created_at->gte($now->copy()->subDays(7)))->count(),
            'due_soon_count' => $filtered->filter(fn ($c) => $c->due_date && ! $c->completed_at && $c->due_date->between($now->copy()->startOfDay(), $now->copy()->addDays(7)->endOfDay()))->count(),
            'overdue_count' => $overdueCount,
            'reopened_count' => $reopenedLogs->count(),
            'open_bugs_count' => $openBugs,
            'cycle_time_hours' => $avgCycleHours,
            'lead_time_hours' => $avgLeadHours,
            'cycle_time_definition' => 'Lead time: creation to completion. Cycle time: first move out of the first column to completion (from activity history).',
            'by_status' => $board->columns->map(fn ($col) => [
                'name' => $col->name,
                'count' => $filtered->where('column_id', $col->id)->count(),
            ])->values(),
            'by_type' => collect(Card::TYPES)->map(fn ($t) => [
                'name' => $t,
                'count' => $filtered->where('type', $t)->count(),
            ])->values(),
            'by_priority' => collect(Card::PRIORITIES)->map(fn ($p) => [
                'name' => $p,
                'count' => $filtered->where('priority', $p)->count(),
            ])->values(),
            'by_assignee' => $filtered->groupBy(fn ($c) => $c->assignee_name ?: 'Unassigned')
                ->map(fn ($g, $name) => ['name' => $name, 'count' => $g->count()])
                ->values(),
            'trends' => $trends,
            'epic_progress' => $epics,
            'items' => $filtered->map(fn ($c) => [
                'id' => $c->id,
                'key' => $c->issue_key ?? ('SP-'.$c->id),
                'title' => $c->title,
                'type' => $c->type ?? 'Bug',
                'priority' => $c->priority ?? 'Medium',
                'status' => $c->status,
                'assignee_name' => $c->assignee_name,
                'due_date' => $c->due_date?->format('Y-m-d'),
            ])->values(),
        ]);
    }

    public function getDashboardLayout(Request $request, Board $board)
    {
        $record = DashboardLayout::where('user_id', $request->user()->id)
            ->where('board_id', $board->id)
            ->first();

        return response()->json([
            'layout' => $record?->layout_json,
        ]);
    }

    public function saveDashboardLayout(Request $request, Board $board)
    {
        $validated = $request->validate([
            'layout' => ['required', 'array'],
        ]);

        $record = DashboardLayout::firstOrNew([
            'user_id' => $request->user()->id,
            'board_id' => $board->id,
        ]);
        $record->user_id = $request->user()->id;
        $record->board_id = $board->id;
        $record->layout_json = $validated['layout'];
        $record->save();

        return response()->json(['layout' => $validated['layout']]);
    }
}
