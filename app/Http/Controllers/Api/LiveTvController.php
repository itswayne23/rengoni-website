<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LiveChannel;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

class LiveTvController extends Controller
{
    public function index(): JsonResponse
    {
        $nowIst = Carbon::now('Asia/Kolkata')->format('H:i');

        $channels = LiveChannel::with('schedules')->get()->map(function (LiveChannel $channel) use ($nowIst) {
            $schedules = $channel->schedules;
            $current = $schedules->first(fn ($s) => $nowIst >= $s->start_time && $nowIst < $s->end_time);
            $next = null;

            if ($current) {
                $idx = $schedules->search(fn ($s) => $s->id === $current->id);
                $next = $schedules->get($idx + 1) ?? $schedules->first();
            } else {
                $current = $schedules->first();
                $next = $schedules->get(1);
            }

            return [
                'id' => $channel->id,
                'name' => $channel->name,
                'slug' => $channel->slug,
                'tagline' => $channel->tagline,
                'stream_url' => $channel->stream_url,
                'poster_url' => $channel->poster_url,
                'is_live' => $channel->is_live,
                'viewer_count' => $channel->viewer_count,
                'current_program' => $current,
                'next_program' => $next,
                'schedules' => $schedules,
            ];
        });

        return response()->json([
            'channels' => $channels,
            'server_time_ist' => $nowIst,
        ]);
    }
}
