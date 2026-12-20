<?php

namespace App\Http\Controllers;

use App\Models\Ad;
use App\Models\Category;
use App\Models\Comment;
use App\Models\News;
use App\Models\NewsUserView;
use App\Models\NewsView;
use App\Models\ReporterType;
use App\Models\SiteSetting;
use App\Models\SubCategory;
use App\Models\User;
use App\Notifications\NewsStored;
use App\Support\EditorImageStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

class NewsController extends Controller
{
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
            'division_name' => 'required|string',
            'imagenote' => 'nullable|string|max:255',
            'schedule' => 'nullable|date',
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

        $imagePath = null;

        $news = DB::transaction(function () use ($request, $description, $tags, $firstCategory, $firstSubcategory, &$imagePath) {
            // Promote editor images only when saving the news
            $description = EditorImageStorage::promote($description);

            // Featured image
            $imagePath = $request->file('image')->store(
                'images/news',
                'public'
            );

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
                'status' => 0,
                'created_by' => Auth::id(),
            ]);

            $news->categories()->sync($request->categories ?? []);
            $news->subcategories()->sync($request->subcategories ?? []);

            return $news;
        });

        Auth::user()->increment('published_news', 1);

        // Notify admins
        $admins = User::role('admin')->get();

        Notification::send($admins, new NewsStored(
            news: $news,
            message: "{$news->user->name} একটি নতুন নিউজ জমা দিয়েছেন: {$news->title}",
        ));

        return redirect()->route('news.all')
            ->with('status', 'News Created Successfully');
    }

    public function edit(News $news)
    {
        $news->load(['categories', 'subcategories']);

        return Inertia::render('FrontEnd/Dashboard/Reporter/EditNews', [
            'news' => $news,
            'categories' => Category::orderBy('name')->get(),
            'subcategories' => SubCategory::orderBy('name')->get(),
            'selectedCategories' => $news->categories->pluck('id'),
            'selectedSubcategories' => $news->subcategories->pluck('id'),
        ]);
    }

    public function update(Request $request, News $news)
    {
        $request->validate([
            'language' => 'required|in:1,2',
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
            'division_name' => 'required|string',
            'imagenote' => 'nullable|string|max:255',
            'schedule' => 'nullable|date',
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

        $oldDescription = $news->description;
        $oldFeaturedImage = $news->image;

        $tags = explode(',', $request->tag ?? '');

        $firstCategory = $request->categories[0] ?? null;
        $firstSubcategory = $request->subcategories[0] ?? null;

        $newImagePath = $oldFeaturedImage;

        DB::transaction(function () use ($request, $news, $description, $tags, $firstCategory, $firstSubcategory, &$newImagePath) {
            // Promote temporary editor images
            $description = EditorImageStorage::promote($description);

            // Replace featured image if new image uploaded
            if ($request->hasFile('image')) {
                $newImagePath = $request->file('image')->store(
                    'images/news',
                    'public'
                );
            }

            $news->update([
                'language' => $request->language,
                'title' => $request->title,
                'slug' => Str::slug($request->title) . '-' . $news->id,
                'metatag' => $request->title,
                'tag' => json_encode($tags),
                'description' => $description,
                'image' => $newImagePath,
                'category_id' => $firstCategory,
                'subcategory_id' => $firstSubcategory,
                'featured' => $request->featured === 'yes' ? 1 : 0,
                'breaking' => $request->breaking === 'yes' ? 1 : 0,
                'division_name' => $request->division_name,
                'imagenote' => $request->imagenote,
                'schedule' => $request->schedule ?: null,
            ]);

            $news->categories()->sync($request->categories ?? []);
            $news->subcategories()->sync($request->subcategories ?? []);
        });

        // Delete old featured image after successful update
        if (
            $request->hasFile('image') &&
            $oldFeaturedImage &&
            $oldFeaturedImage !== $newImagePath
        ) {
            Storage::disk('public')->delete($oldFeaturedImage);
        }

        // Delete old editor images that are no longer used
        $oldEditorImages = EditorImageStorage::getEditorImages($oldDescription);
        $newEditorImages = EditorImageStorage::getEditorImages($description);

        $unusedImages = array_diff($oldEditorImages, $newEditorImages);

        foreach ($unusedImages as $file) {
            $filename = basename($file);

            $usedElsewhere = News::where('id', '!=', $news->id)
                ->where('description', 'like', '%' . $filename . '%')
                ->exists();

            if (!$usedElsewhere) {
                Storage::disk('public')->delete($file);
            }
        }

        return redirect()->route('news.all')->with('status', 'News Updated Successfully');
    }


    public function destroy($id)
    {
        $news = News::findOrFail($id);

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

        $disk = Storage::disk('public');

        // Delete featured image
        if ($featuredImage && $disk->exists($featuredImage)) {
            $disk->delete($featuredImage);
        }

        // Delete editor images only if no other news uses them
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


    public function uploadEditorImage(Request $request)
    {
        $request->validate([
            'image' => 'required|image|mimes:jpg,jpeg,png,webp,gif|max:2048',
        ]);

        // Save temporarily
        $path = $request->file('image')->store('temp/editor', 'public');

        return response()->json([
            'url' => Storage::disk('public')->url($path),
        ]);
    }

    // all news
    public function allNews(Request $request)
    {
        $query = News::with(['category', 'subcategory', 'categories', 'subcategories'])
            ->where('created_by', Auth::id())
            ->latest();

        if ($request->has('search') && $request->search !== '') {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        $news = $query->paginate(10);

        return Inertia::render('FrontEnd/Dashboard/Reporter/AllNews', [
            'news' => $news,
            'filters' => $request->only('search'),
        ]);
    }

    public function featuredNews(Request $request)
    {
        $query = News::with(['category', 'subcategory', 'categories', 'subcategories'])
            ->where('featured', 1)->where('created_by', Auth::id())
            ->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('title', 'like', '%' . $search . '%');
        }

        $news = $query->paginate(10);

        return Inertia::render('FrontEnd/Dashboard/Reporter/FeaturedNews', [
            'news' => $news,
            'filters' => $request->only('search'),
        ]);
    }

    public function breakingNews(Request $request)
    {
        $query = News::with(['category', 'subcategory', 'categories', 'subcategories'])
            ->where('breaking', 1)->where('created_by', Auth::id())
            ->latest();

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where('title', 'like', '%' . $search . '%');
        }

        $news = $query->paginate(10);

        return Inertia::render('FrontEnd/Dashboard/Reporter/BreakingNews', [
            'news' => $news,
            'filters' => $request->only('search'),
        ]);
    }

    public function pendingNews(Request $request)
    {
        $query = News::with(['category', 'subcategory', 'categories', 'subcategories'])
            ->where('status', 0)->where('created_by', Auth::id())
            ->latest();

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where('title', 'like', '%' . $search . '%');
        }

        $news = $query->paginate(10);

        return Inertia::render('FrontEnd/Dashboard/Reporter/PendingNews', [
            'news' => $news,
            'filters' => $request->only('search'),
        ]);
    }

    public function draftNews(Request $request)
    {
        $query = News::with(['category', 'subcategory', 'categories', 'subcategories'])
            ->where('status', 0)->where('created_by', Auth::id())
            ->latest();

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where('title', 'like', '%' . $search . '%');
        }

        $news = $query->paginate(10);

        return Inertia::render('FrontEnd/Dashboard/Reporter/DraftNews', [
            'news' => $news,
            'filters' => $request->only('search'),
        ]);
    }

    public function scheduleNews(Request $request)
    {
        $query = News::with(['category', 'subcategory', 'categories', 'subcategories'])
            ->whereNotNull('schedule')
            ->where('created_by', Auth::id())
            ->orderBy('schedule', 'asc');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('title', 'like', '%' . $search . '%');
        }

        $news = $query->paginate(10);

        return Inertia::render('FrontEnd/Dashboard/Reporter/ScheduleNews', [
            'news' => $news,
            'filters' => $request->only('search'),
        ]);
    }

    // photocard 
    public function photocard($slug)
    {
        $news = News::with([
            'category',
            'subcategory',
            'user',
            'publishedBy',
        ])
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        $site = SiteSetting::first();
        $ad = Ad::first();

        // Category name (bn_name preferred)
        $categoryName = $news->category?->name ?? 'সংবাদ';

        return Inertia::render('FrontEnd/AllNews/Photocard', [
            'news' => [
                'id' => $news->id,
                'title' => $news->title,
                'image' => $news->image
                    ? asset('storage/' . $news->image)
                    : asset('/images/default.jpg'),
                'created_at' => $news->created_at,
                'category' => $categoryName,
                'slug' => $news->slug,
            ],
            'site' => [
                'name' => 'বাংলাদেশ নিউজ টুডে',
                'english_name' => 'Bangladesh News Today',
                'logo_url' => $site?->logo ? asset('storage/' . $site->logo) : null,
            ],
            'ad' => [
                'url' => $ad?->link,
                'image' => $ad?->image ? asset('storage/' . $ad->image) : null,
            ],
        ]);
    }

    // reporter all news 
    public function reporterNews($id)
    {
        $reporter = User::with([
            'reporterProfile.divisionData',
            'reporterProfile.districtData',
            'reporterProfile.upazilaData',
            'reporterProfile.unionData',
            'reporterProfile.cityCorporationData',
            'reporterProfile.wardData',
            'roles',
        ])->findOrFail($id);

        // Reporter Types
        if ($reporter->reporterProfile) {
            $profile = $reporter->reporterProfile;

            $typeIds = array_filter(
                explode(',', $profile->reporter_types ?? ''),
                fn($tid) => is_numeric($tid)
            );

            $profile->types = !empty($typeIds)
                ? ReporterType::whereIn('id', $typeIds)->get()
                : collect();
        }

        $news = News::published()
            ->where('created_by', $reporter->id)
            ->with(['category', 'subcategory'])
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('FrontEnd/AllNews/ReporterNews', [
            'reporter' => $reporter,
            'news' => $news,
        ]);
    }

}
