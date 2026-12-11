<?php

namespace App\Http\Controllers;

use App\Models\News;
use App\Models\Category;
use App\Models\Comment;
use App\Models\NewsUserView;
use App\Models\NewsView;
use App\Models\SubCategory;
use App\Models\User;
use App\Support\EditorImageStorage;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class AdminNewsController extends Controller
{
    public function index(Request $request)
    {
        // Validate allowed filter and sorting values
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:published,draft,breaking,schedule'],
            'sort' => ['nullable', 'in:newest,oldest,views,title'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $search = trim($validated['search'] ?? '');
        $status = $validated['status'] ?? '';
        $sort = $validated['sort'] ?? 'newest';

        $user = Auth::user();
        $query = News::query();

        // Admin hole sob news dekhte parbe, onno role hole nijer ta
        if (!$user->hasRole('admin')) {
            $query->where('created_by', $user->id);
        }

        // Search by title
        if ($search !== '') {
            $query->where('title', 'like', '%' . $search . '%');
        }

        // Filter by status
        switch ($status) {
            case 'published':
                $query->where('status', 1);
                break;

            case 'draft':
                $query->where('status', 0);
                break;

            case 'breaking':
                $query->where('breaking', 1);
                break;

            case 'schedule':
                $query->whereNotNull('schedule');
                break;
        }

        // Server-side sorting
        switch ($sort) {
            case 'oldest':
                $query->orderBy('created_at', 'asc')
                    ->orderBy('id', 'asc');
                break;

            case 'views':
                $query->orderBy('total_view', 'desc')
                    ->orderBy('id', 'desc');
                break;

            case 'title':
                $query->orderBy('title', 'asc')
                    ->orderBy('id', 'desc');
                break;

            case 'newest':
            default:
                $query->latest('created_at')
                    ->orderBy('id', 'desc');
                break;
        }

        $news = $query->paginate(20)->withQueryString();

        // Counter গুলোও রোল অনুযায়ী ফিল্টার করা হলো
        $countQuery = News::query();
        if (!$user->hasRole('admin')) {
            $countQuery->where('created_by', $user->id);
        }

        return Inertia::render('FrontEnd/AdminNews/News', [
            'news' => $news,

            'filters' => [
                'search' => $search,
                'status' => $status,
                'sort' => $sort,
            ],

            // Overall counts, not filtered counts (Role-aware)
            'publishedCount' => (clone $countQuery)->where('status', 1)->count(),
            'draftCount' => (clone $countQuery)->where('status', 0)->count(),
            'breakingCount' => (clone $countQuery)->where('breaking', 1)->count(),
        ]);
    }

    public function create()
    {
        return Inertia::render('FrontEnd/AdminNews/CreateNews', [
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'subcategories' => SubCategory::orderBy('name')->get(['id', 'category_id', 'name']),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'language' => 'required',
            'title' => 'required|string|max:255',
            'description' => 'required',
            'image' => 'required|image|mimes:jpg,jpeg,png,webp,gif|max:2048',
            'categories' => 'required|array|min:1',
            'categories.*' => 'integer|exists:categories,id',
            'subcategories' => 'nullable|array',
            'subcategories.*' => 'integer|exists:sub_categories,id',
            'tag' => 'nullable|string|max:255',
            'featured' => 'nullable|in:yes,no',
            'breaking' => 'nullable|in:yes,no',
            'status' => 'required|in:0,1',
            'division_name' => 'nullable|string|max:255',
            'imagenote' => 'nullable|string|max:255',
            'schedule' => 'nullable|date',
            'expire' => 'nullable|date|after_or_equal:schedule',
        ]);

        $allowedTags = '<p><br><b><strong><i><em><u><s><strike><ul><ol><li>'
            . '<blockquote><pre><code><h1><h2><h3><h4><h5><h6>'
            . '<a><img><table><thead><tbody><tr><td><th><hr><span><div>';

        $description = strip_tags($request->description, $allowedTags);

        $description = preg_replace(
            '/<a\s+([^>]*?)href=/i',
            '<a $1rel="noopener noreferrer" target="_blank" href=',
            $description
        );

        $tags = explode(',', $request->tag ?? '');

        $firstCategory = $request->categories[0] ?? null;
        $firstSubcategory = $request->subcategories[0] ?? null;

        $disk = Storage::disk('public');
        $imagePath = null;

        try {
            // Promote temporary editor images
            $description = EditorImageStorage::promote($description);

            // Upload featured image
            $imagePath = $request->file('image')->store(
                'images/news',
                'public'
            );

            DB::transaction(function () use ($request, $description, $tags, $firstCategory, $firstSubcategory, $imagePath) {
                $news = News::create([
                    'language' => $request->language,
                    'title' => $request->title,
                    'slug' => Str::slug($request->title) . '-' . time(),
                    'metatag' => $request->title,
                    'tag' => json_encode($tags),
                    'description' => $description,
                    'image' => $imagePath,
                    'division_name' => $request->division_name,
                    'imagenote' => $request->imagenote,
                    'category_id' => $firstCategory,
                    'subcategory_id' => $firstSubcategory,
                    'featured' => $request->featured === 'yes' ? 1 : 0,
                    'breaking' => $request->breaking === 'yes' ? 1 : 0,
                    'schedule' => $request->schedule ?: null,
                    'expire' => $request->expire ?: null,
                    'status' => (int) $request->status,
                    'created_by' => Auth::id(),
                ]);

                $news->categories()->sync($request->categories ?? []);
                $news->subcategories()->sync($request->subcategories ?? []);

                return $news;
            });
        } catch (\Throwable $e) {
            if ($imagePath && $disk->exists($imagePath)) {
                $disk->delete($imagePath);
            }

            throw $e;
        }

        return redirect()->route('admin.news')->with('status', 'News Created Successfully');
    }

    public function edit(News $news)
    {
        $news->load(['categories', 'subcategories', 'user']);

        $news->schedule = $news->schedule
            ? Carbon::parse($news->schedule)->format('Y-m-d H:i:s')
            : null;

        $news->expire = $news->expire
            ? Carbon::parse($news->expire)->format('Y-m-d H:i:s')
            : null;

        return Inertia::render('FrontEnd/AdminNews/EditNews', [
            'news' => $news,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'subcategories' => SubCategory::orderBy('name')
                ->get(['id', 'category_id', 'name']),
            'selectedCategories' => $news->categories->pluck('id'),
            'selectedSubcategories' => $news->subcategories->pluck('id'),
        ]);
    }

    public function update(Request $request, News $news)
    {
        $request->validate([
            'language' => 'required',
            'title' => 'required|string|max:255',
            'description' => 'required',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:2048',
            'categories' => 'required|array|min:1',
            'categories.*' => 'integer|exists:categories,id',
            'subcategories' => 'nullable|array',
            'subcategories.*' => 'integer|exists:sub_categories,id',
            'tag' => 'nullable|string|max:255',
            'featured' => 'nullable|in:yes,no',
            'breaking' => 'nullable|in:yes,no',
            'status' => 'required|in:0,1',
            'division_name' => 'nullable|string|max:255',
            'imagenote' => 'nullable|string|max:255',
            'schedule' => 'nullable|date',
            'expire' => 'nullable|date|after_or_equal:schedule',
        ]);

        $allowedTags = '<p><br><b><strong><i><em><u><s><strike><ul><ol><li>'
            . '<blockquote><pre><code><h1><h2><h3><h4><h5><h6>'
            . '<a><img><table><thead><tbody><tr><td><th><hr><span><div>';

        $description = strip_tags($request->description, $allowedTags);

        $description = preg_replace(
            '/<a\s+([^>]*?)href=/i',
            '<a $1rel="noopener noreferrer" target="_blank" href=',
            $description
        );

        $disk = Storage::disk('public');

        $oldDescription = $news->description ?? '';
        $oldFeaturedImage = $news->image;
        $newImagePath = $oldFeaturedImage;

        $tags = explode(',', $request->tag ?? '');

        $firstCategory = $request->categories[0] ?? null;
        $firstSubcategory = $request->subcategories[0] ?? null;

        // Promote temporary editor images
        $description = EditorImageStorage::promote($description);

        // Upload new featured image if provided
        if ($request->hasFile('image')) {
            $newImagePath = $request->file('image')->store(
                'images/news',
                'public'
            );
        }

        try {
            DB::transaction(function () use ($request, $news, $description, $tags, $firstCategory, $firstSubcategory, $newImagePath) {
                $news->update([
                    'language' => $request->language,
                    'title' => $request->title,
                    'slug' => Str::slug($request->title) . '-' . $news->id,
                    'metatag' => $request->title,
                    'tag' => json_encode($tags),
                    'description' => $description,
                    'image' => $newImagePath,
                    'division_name' => $request->division_name,
                    'imagenote' => $request->imagenote,
                    'category_id' => $firstCategory,
                    'subcategory_id' => $firstSubcategory,
                    'featured' => $request->featured === 'yes' ? 1 : 0,
                    'breaking' => $request->breaking === 'yes' ? 1 : 0,
                    'schedule' => $request->schedule ?: null,
                    'expire' => $request->expire ?: null,
                    'status' => (int) $request->status,
                ]);

                $news->categories()->sync($request->categories ?? []);
                $news->subcategories()->sync($request->subcategories ?? []);
            });
        } catch (\Throwable $e) {
            if (
                $request->hasFile('image') &&
                $newImagePath !== $oldFeaturedImage &&
                $disk->exists($newImagePath)
            ) {
                $disk->delete($newImagePath);
            }

            throw $e;
        }

        // Delete previous featured image after successful update
        if (
            $request->hasFile('image') &&
            $oldFeaturedImage &&
            $oldFeaturedImage !== $newImagePath
        ) {
            $disk->delete($oldFeaturedImage);
        }

        // Delete editor images removed from this news
        $oldEditorImages = EditorImageStorage::getEditorImages($oldDescription);
        $newEditorImages = EditorImageStorage::getEditorImages($description);

        $unusedImages = array_diff($oldEditorImages, $newEditorImages);

        foreach ($unusedImages as $file) {
            $filename = basename($file);

            $usedElsewhere = News::where('id', '!=', $news->id)
                ->where('description', 'like', '%' . $filename . '%')
                ->exists();

            if (!$usedElsewhere && $disk->exists($file)) {
                $disk->delete($file);
            }
        }

        return redirect()->route('admin.news')->with('status', 'News Updated Successfully');
    }

    public function delete($id)
    {
        $news = News::findOrFail($id);
        $disk = Storage::disk('public');
        $featuredImage = $news->image;
        $editorImages = EditorImageStorage::getEditorImages(
            $news->description ?? ''
        );

        DB::transaction(function () use ($news) {
            Comment::where('news_id', $news->id)->delete();
            NewsUserView::where('news_id', $news->id)->delete();
            NewsView::where('news_id', $news->id)->delete();
            $news->categories()->detach();
            $news->subcategories()->detach();
            $news->delete();
        });

        // Delete featured image
        if ($featuredImage && $disk->exists($featuredImage)) {
            $disk->delete($featuredImage);
        }

        // Delete editor images if not used by other news
        foreach ($editorImages as $file) {
            $filename = basename($file);

            $usedElsewhere = News::where(
                'description',
                'like',
                '%' . $filename . '%'
            )->exists();

            if (!$usedElsewhere && $disk->exists($file)) {
                $disk->delete($file);
            }
        }

        return redirect()->back()->with('status', 'News deleted successfully');
    }

    // GET /admin/news/{news}/show — returns full details as JSON
    public function show(News $news)
    {
        $news->load(['category', 'subcategory', 'categories', 'subcategories', 'user']);

        return response()->json([
            'news' => [
                'id' => $news->id,
                'title' => $news->title,
                'slug' => $news->slug,
                'metatag' => $news->metatag,
                'tag' => $news->tag,
                'description' => $news->description,
                'image' => $news->image,
                'imagenote' => $news->imagenote,
                'category' => $news->category?->name,
                'subcategory' => $news->subcategory?->name,
                'categories' => $news->categories->map(fn($cat) => ['id' => $cat->id, 'name' => $cat->name]),
                'subcategories' => $news->subcategories->map(fn($sub) => ['id' => $sub->id, 'name' => $sub->name]),
                'featured' => (bool) $news->featured,
                'breaking' => (bool) $news->breaking,
                'schedule' => $news->schedule,
                'expire' => $news->expire,
                'status' => (int) $news->status,
                'total_view' => (int) $news->total_view,
                'current_view' => (int) $news->current_view,
                'division_name' => $news->division_name,
                'created_at' => $news->created_at?->toIso8601String(),
                'updated_at' => $news->updated_at?->toIso8601String(),
                'published_by' => $news->published_by,
                'created_by' => $news->created_by,
                'user' => $news->user?->name,
                'phone' => $news->user?->phone,
            ],
            'publishers' => User::whereIn('id', function ($q) {
                // You can restrict this — for now, list all users
                $q->select('id')->from('users');
            })->select('id', 'name')->orderBy('name')->get(),
        ]);
    }

    // PATCH /admin/news/{news}/status — update status + published_by
    public function updateStatus(Request $request, News $news)
    {
        $data = $request->validate([
            'status' => ['required', 'in:0,1'],
        ]);

        $news->status = (int) $data['status'];

        if ($news->status === 1) {
            // Marking as Published — record who published it
            $news->published_by = auth()->id();
            $news->published_at = now();
        } else {
            // Reverting to Draft — clear publisher
            $news->published_by = null;
            $news->published_at = null;
        }

        $news->save();

        return response()->json([
            'message' => 'Status updated successfully',
            'news' => [
                'id' => $news->id,
                'status' => (int) $news->status,
                'published_by' => $news->published_by,
            ],
        ]);
    }

    public function showRoleNews(Request $request)
    {
        $query = News::with(['user.roles'])
            ->whereHas('user', function ($q) {
                $q->whereHas('roles');
            });

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('created_at', [
                $request->start_date . ' 00:00:00',
                $request->end_date . ' 23:59:59'
            ]);
        }

        if ($request->filled('role')) {
            $query->whereHas('user', function ($q) use ($request) {
                $q->role($request->role);
            });
        }

        if ($request->filled('user_id')) {
            $query->where('created_by', $request->user_id);
        }

        $news = $query->latest()->paginate(20)->withQueryString();

        $roles = Role::all(['id', 'name']);
        $users = User::whereHas('roles')->select('id', 'name')->get();

        return Inertia::render('Admin/News/RoleNews', [
            'news' => $news,
            'roles' => $roles,
            'users' => $users,
            'filters' => $request->only(['start_date', 'end_date', 'role', 'user_id']),
        ]);
    }
}
