<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Program;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function dashboard(): JsonResponse
    {
        $serialsCount = Program::whereHas('category', fn ($q) => $q->where('top_group', 'serials'))->count();
        $realityCount = Program::whereHas('category', fn ($q) => $q->where('top_group', 'reality'))->count();

        return response()->json([
            'stats' => [
                'total_programs' => Program::count(),
                'serials_count' => $serialsCount,
                'reality_count' => $realityCount,
                'featured_count' => Program::where('is_featured', true)->count(),
                'trending_count' => Program::where('is_trending', true)->count(),
                'new_releases_count' => Program::where('is_new_release', true)->count(),
                'categories_count' => Category::count(),
                'users_count' => User::count(),
            ],
        ]);
    }

    public function programsIndex(Request $request): JsonResponse
    {
        $query = Program::with('category');

        if ($q = trim((string) $request->query('q', ''))) {
            $query->where('title', 'like', "%{$q}%");
        }
        if ($categoryId = $request->query('category_id')) {
            $query->where('category_id', $categoryId);
        }

        return response()->json([
            'programs' => $query->orderByDesc('views_count')->get(),
            'categories' => Category::orderBy('sort_order')->get(),
        ]);
    }

    public function programStore(Request $request): JsonResponse
    {
        $data = $this->validateProgram($request);
        $data['slug'] = $this->uniqueSlug(($data['slug'] ?? null) ?: $data['title']);
        $data['is_premium'] = false;

        if ($request->hasFile('poster_file')) {
            $url = $this->storePublicFile($request->file('poster_file'), 'uploads/posters');
            $data['poster_url'] = $url;
            $data['backdrop_url'] = $url;
        } else {
            $data['backdrop_url'] = ($data['backdrop_url'] ?? null) ?: ($data['poster_url'] ?? '');
        }

        $program = Program::create($data)->load('category');

        return response()->json(['program' => $program], 201);
    }

    public function programUpdate(Request $request, Program $program): JsonResponse
    {
        $data = $this->validateProgram($request, $program->id);

        if (! empty($data['slug'])) {
            $data['slug'] = $this->uniqueSlug($data['slug'], $program->id);
        } else {
            unset($data['slug']);
        }

        if ($request->hasFile('poster_file')) {
            $url = $this->storePublicFile($request->file('poster_file'), 'uploads/posters');
            $data['poster_url'] = $url;
            $data['backdrop_url'] = $url;
        } elseif (! empty($data['poster_url'])) {
            $data['backdrop_url'] = ($data['backdrop_url'] ?? null) ?: $data['poster_url'];
        }

        $program->update($data);

        return response()->json(['program' => $program->fresh('category')]);
    }

    public function programToggleFlag(Request $request, Program $program): JsonResponse
    {
        $validated = $request->validate([
            'field' => ['required', 'in:is_featured,is_trending,is_new_release'],
        ]);

        $field = $validated['field'];
        $program->update([$field => ! $program->{$field}]);

        return response()->json(['program' => $program->fresh('category')]);
    }

    public function programMakeTop(Program $program): JsonResponse
    {
        $maxViews = (int) Program::max('views_count');
        $program->update([
            'views_count' => $maxViews + 100,
            'is_featured' => true,
            'is_trending' => true,
            'is_new_release' => true,
        ]);

        return response()->json(['program' => $program->fresh('category')]);
    }

    public function programDestroy(Program $program): JsonResponse
    {
        $program->delete();

        return response()->json(['message' => 'Program deleted']);
    }

    public function categoriesIndex(): JsonResponse
    {
        return response()->json([
            'categories' => Category::withCount('programs')->orderBy('sort_order')->get(),
        ]);
    }

    public function categoryStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'icon' => ['nullable', 'string', 'max:60'],
            'top_group' => ['required', 'in:serials,reality'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $base = Str::slug($data['name']);
        $slug = $base;
        $i = 1;
        while (Category::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        $category = Category::create([
            'name' => $data['name'],
            'slug' => $slug,
            'icon' => $data['icon'] ?? 'bi-collection-play',
            'top_group' => $data['top_group'],
            'sort_order' => $data['sort_order'] ?? ((int) Category::max('sort_order') + 1),
        ]);

        return response()->json(['category' => $category->loadCount('programs')], 201);
    }

    public function categoryUpdate(Request $request, Category $category): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'icon' => ['nullable', 'string', 'max:60'],
            'top_group' => ['required', 'in:serials,reality'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $category->update($data);

        return response()->json(['category' => $category->fresh()->loadCount('programs')]);
    }

    public function categoryDestroy(Category $category): JsonResponse
    {
        if ($category->programs()->exists()) {
            return response()->json([
                'message' => 'Move or delete programs in this category first.',
            ], 422);
        }
        $category->delete();

        return response()->json(['message' => 'Category deleted']);
    }

    public function settingsIndex(): JsonResponse
    {
        return response()->json([
            'settings' => SiteSetting::getAllMap(),
        ]);
    }

    public function settingsUpdate(Request $request): JsonResponse
    {
        $request->validate([
            'rma_pdf_url' => ['nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/)/i'],
        ]);

        $keys = [
            'rma_enabled', 'rma_badge', 'rma_status', 'rma_title',
            'rma_description', 'rma_pdf_url',
            'speed_trending', 'speed_new_releases', 'speed_serials', 'speed_comedy', 'speed_reality',
        ];

        foreach ($keys as $key) {
            if ($request->has($key)) {
                SiteSetting::updateOrCreate(
                    ['key' => $key],
                    ['value' => (string) $request->input($key)]
                );
            }
        }

        if ($request->hasFile('rma_pdf_file')) {
            $request->validate([
                'rma_pdf_file' => ['file', 'mimes:pdf', 'max:15360'],
            ]);
            $pdfUrl = $this->storePublicFile($request->file('rma_pdf_file'), 'uploads/docs');
            SiteSetting::updateOrCreate(['key' => 'rma_pdf_url'], ['value' => $pdfUrl]);
        }

        return response()->json([
            'settings' => SiteSetting::getAllMap(),
        ]);
    }

    public function usersIndex(): JsonResponse
    {
        return response()->json([
            'users' => User::withCount('watchlists')->latest()->get(),
        ]);
    }

    public function userToggleAdmin(Request $request, User $user): JsonResponse
    {
        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'Cannot remove your own admin access.'], 422);
        }

        $user->update(['is_admin' => ! $user->is_admin]);

        return response()->json(['user' => $user->fresh()->loadCount('watchlists')]);
    }

    public function userDestroy(Request $request, User $user): JsonResponse
    {
        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'Cannot delete your own account.'], 422);
        }

        $user->delete();

        return response()->json(['message' => 'User deleted']);
    }

    private function validateProgram(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:180'],
            'type' => ['required', 'in:show,movie,short_film,music_video'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'tagline' => ['nullable', 'string', 'max:200'],
            'synopsis' => ['required', 'string'],
            'language' => ['nullable', 'string', 'max:40'],
            'release_year' => ['required', 'integer', 'min:1980', 'max:2100'],
            'age_rating' => ['nullable', 'string', 'max:20'],
            'air_schedule' => ['nullable', 'string', 'max:100'],
            'poster_url' => [$ignoreId ? 'nullable' : 'required_without:poster_file', 'nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/)/i'],
            'backdrop_url' => ['nullable', 'string', 'max:500', 'regex:/^(https?:\/\/|\/)/i'],
            'youtube_playlist_url' => ['nullable', 'string', 'max:500', 'regex:/^https?:\/\//i'],
            'poster_file' => ['nullable', 'image', 'max:5120'],
            'is_featured' => ['nullable', 'boolean'],
            'is_trending' => ['nullable', 'boolean'],
            'is_new_release' => ['nullable', 'boolean'],
            'views_count' => ['nullable', 'integer', 'min:0'],
        ]);
    }

    private function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'program';
        $slug = $base;
        $i = 1;
        while (Program::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }

    private function storePublicFile($file, string $subDir): string
    {
        $dir = public_path($subDir);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $name = time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
        $file->move($dir, $name);

        return '/' . trim($subDir, '/') . '/' . $name;
    }
}
