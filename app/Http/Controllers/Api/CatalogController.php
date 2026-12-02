<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Program;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function home(Request $request): JsonResponse
    {
        $user = $request->user();

        $featured = Program::with('category')
            ->where('is_featured', true)
            ->orderByDesc('views_count')
            ->take(5)
            ->get();

        $trending = Program::with('category')
            ->where('is_trending', true)
            ->orderByDesc('views_count')
            ->take(10)
            ->get();

        $newReleases = Program::with('category')
            ->where('is_new_release', true)
            ->orderByDesc('views_count')
            ->take(10)
            ->get();

        $shows = Program::with('category')
            ->whereHas('category', fn ($q) => $q->whereIn('slug', ['drama-serials', 'devotional']))
            ->orderByDesc('views_count')
            ->take(12)
            ->get();

        $movies = Program::with('category')
            ->whereHas('category', fn ($q) => $q->whereIn('slug', ['comedy-satire', 'thriller-crime']))
            ->orderByDesc('views_count')
            ->take(12)
            ->get();

        $musicAndShorts = Program::with('category')
            ->whereHas('category', fn ($q) => $q->whereIn('slug', ['bihu-music', 'reality-talent']))
            ->orderByDesc('views_count')
            ->take(12)
            ->get();

        $categories = Category::orderBy('sort_order')->get();

        $continueWatching = [];
        $watchlistIds = [];

        if ($user) {
            $continueWatching = $user->watchHistories()
                ->with(['program.category', 'episode'])
                ->take(10)
                ->get();
            $watchlistIds = $user->watchlists()->pluck('program_id')->toArray();
        }

        return response()->json([
            'featured' => $featured,
            'trending' => $trending,
            'new_releases' => $newReleases,
            'shows' => $shows,
            'movies' => $movies,
            'music_and_shorts' => $musicAndShorts,
            'categories' => $categories,
            'continue_watching' => $continueWatching,
            'watchlist_ids' => $watchlistIds,
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $query = Program::with('category');

        if ($type = $request->query('type')) {
            if ($type === 'music_shorts') {
                $query->whereIn('type', ['music_video', 'short_film']);
            } else {
                $query->where('type', $type);
            }
        }

        if ($top = $request->query('top')) {
            if ($top === 'serials') {
                $query->whereHas('category', fn ($q) => $q->whereIn('slug', ['drama-serials', 'comedy-satire', 'thriller-crime', 'devotional']));
            } elseif ($top === 'reality') {
                $query->whereHas('category', fn ($q) => $q->whereIn('slug', ['reality-talent', 'bihu-music']));
            }
        }

        if ($categorySlug = $request->query('category')) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $categorySlug));
        }

        if ($language = $request->query('language')) {
            $query->where('language', $language);
        }

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('synopsis', 'like', "%{$search}%")
                    ->orWhere('tagline', 'like', "%{$search}%")
                    ->orWhere('director', 'like', "%{$search}%");
            });
        }

        $sort = $request->query('sort', 'popular');
        match ($sort) {
            'latest' => $query->orderByDesc('release_year')->orderByDesc('views_count'),
            'az' => $query->orderBy('title'),
            default => $query->orderByDesc('views_count'),
        };

        $programs = $query->get();
        $categories = Category::orderBy('sort_order')->get();

        return response()->json([
            'programs' => $programs,
            'categories' => $categories,
        ]);
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        $program = Program::with(['category', 'episodes'])->where('slug', $slug)->firstOrFail();

        $related = Program::with('category')
            ->where('id', '!=', $program->id)
            ->where(function ($q) use ($program) {
                $q->where('category_id', $program->category_id)
                    ->orWhere('type', $program->type);
            })
            ->orderByDesc('views_count')
            ->take(8)
            ->get();

        $user = $request->user();
        $inWatchlist = false;
        $watchHistory = null;

        if ($user) {
            $inWatchlist = $user->watchlists()->where('program_id', $program->id)->exists();
            $watchHistory = $user->watchHistories()->where('program_id', $program->id)->first();
        }

        return response()->json([
            'program' => $program,
            'related' => $related,
            'in_watchlist' => $inWatchlist,
            'watch_history' => $watchHistory,
        ]);
    }
}
