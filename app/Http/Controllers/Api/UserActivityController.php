<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\WatchHistory;
use App\Models\Watchlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserActivityController extends Controller
{
    public function watchlist(Request $request): JsonResponse
    {
        $items = $request->user()
            ->watchlists()
            ->with('program.category')
            ->latest()
            ->get()
            ->pluck('program')
            ->filter()
            ->values();

        return response()->json([
            'programs' => $items,
        ]);
    }

    public function toggleWatchlist(Request $request): JsonResponse
    {
        $data = $request->validate([
            'program_id' => ['required', 'integer', 'exists:programs,id'],
        ]);

        $user = $request->user();
        $existing = Watchlist::where('user_id', $user->id)
            ->where('program_id', $data['program_id'])
            ->first();

        if ($existing) {
            $existing->delete();
            $inWatchlist = false;
        } else {
            Watchlist::create([
                'user_id' => $user->id,
                'program_id' => $data['program_id'],
            ]);
            $inWatchlist = true;
        }

        return response()->json([
            'in_watchlist' => $inWatchlist,
            'watchlist_ids' => $user->watchlists()->pluck('program_id')->toArray(),
        ]);
    }

    public function updateProgress(Request $request): JsonResponse
    {
        $data = $request->validate([
            'program_id' => ['required', 'integer', 'exists:programs,id'],
            'episode_id' => ['nullable', 'integer', 'exists:episodes,id'],
            'progress_seconds' => ['required', 'integer', 'min:0'],
            'duration_seconds' => ['required', 'integer', 'min:1'],
        ]);

        $history = WatchHistory::updateOrCreate(
            [
                'user_id' => $request->user()->id,
                'program_id' => $data['program_id'],
            ],
            [
                'episode_id' => $data['episode_id'] ?? null,
                'progress_seconds' => $data['progress_seconds'],
                'duration_seconds' => $data['duration_seconds'],
                'last_watched_at' => now(),
            ]
        );

        return response()->json([
            'history' => $history,
        ]);
    }

    public function history(Request $request): JsonResponse
    {
        $items = $request->user()
            ->watchHistories()
            ->with(['program.category', 'episode'])
            ->take(20)
            ->get();

        return response()->json([
            'history' => $items,
        ]);
    }
}
