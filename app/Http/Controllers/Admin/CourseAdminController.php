<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseVideo;
use App\Models\CoursePurchase;
use App\Models\CourseAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

class CourseAdminController extends Controller
{
    public function index()
    {
        $courses = Course::withCount('videos')->latest()->paginate(20);
        return Inertia::render('Admin/Courses/Index', ['courses' => $courses]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'thumbnail' => 'nullable|image|max:2048',
            'price' => 'required|numeric|min:0',
            'preview_count' => 'required|integer|min:0',
        ]);

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail'] = $request->file('thumbnail')->store('courses/thumbnails', 'public');
        }

        $data['slug'] = Str::slug($data['title']) . '-' . time();
        $data['status'] = 1;

        Course::create($data);

        return back()->with('status', 'Course created successfully.');
    }

    public function update(Request $request, Course $course)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'thumbnail' => 'nullable|image|max:2048',
            'price' => 'required|numeric|min:0',
            'preview_count' => 'required|integer|min:0',
            'status' => 'nullable|boolean',
        ]);

        if ($request->hasFile('thumbnail')) {
            if ($course->thumbnail && Storage::disk('public')->exists($course->thumbnail)) {
                Storage::disk('public')->delete($course->thumbnail);
            }
            $data['thumbnail'] = $request->file('thumbnail')->store('courses/thumbnails', 'public');
        }

        $course->update($data);

        return back()->with('status', 'Course updated.');
    }

    public function destroy(Course $course)
    {
        $course->delete();
        return back()->with('status', 'Course deleted.');
    }

    /* ========== COURSE VIDEOS ========== */
    public function videos(Course $course)
    {
        $videos = $course->videos()->orderBy('sort_order')->orderBy('id')->get();
        return Inertia::render('Admin/Courses/Videos', [
            'course' => $course,
            'videos' => $videos,
        ]);
    }

    public function storeVideo(Request $request, Course $course)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'video_file' => 'required|file|mimes:mp4,webm,ogg,mov|max:512000', // 500MB
            'thumbnail' => 'nullable|image|max:2048',
            'duration' => 'nullable|string|max:20',
            'sort_order' => 'nullable|integer|min:0',
            'is_preview' => 'nullable|boolean',
        ]);

        // Store video on PRIVATE disk (local)
        $videoPath = $request->file('video_file')->store('courses/videos', 'local');

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail'] = $request->file('thumbnail')->store('courses/thumbnails', 'public');
        }

        CourseVideo::create([
            'course_id' => $course->id,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'video_path' => $videoPath,
            'thumbnail' => $data['thumbnail'] ?? null,
            'duration' => $data['duration'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0,
            'is_preview' => $data['is_preview'] ?? false,
            'status' => 1,
        ]);

        return back()->with('status', 'Video added.');
    }

    public function updateVideo(Request $request, CourseVideo $video)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'video_file' => 'nullable|file|mimes:mp4,webm,ogg,mov|max:512000',
            'thumbnail' => 'nullable|image|max:2048',
            'duration' => 'nullable|string|max:20',
            'sort_order' => 'nullable|integer|min:0',
            'is_preview' => 'nullable|boolean',
        ]);

        // If new video file uploaded → replace old
        if ($request->hasFile('video_file')) {
            if ($video->video_path && Storage::disk('local')->exists($video->video_path)) {
                Storage::disk('local')->delete($video->video_path);
            }
            $data['video_path'] = $request->file('video_file')->store('courses/videos', 'local');
        }
        unset($data['video_file']);

        // If new thumbnail → replace old
        if ($request->hasFile('thumbnail')) {
            if ($video->thumbnail && Storage::disk('public')->exists($video->thumbnail)) {
                Storage::disk('public')->delete($video->thumbnail);
            }
            $data['thumbnail'] = $request->file('thumbnail')->store('courses/thumbnails', 'public');
        }

        // Handle checkbox (unchecked = not sent → set to false)
        $data['is_preview'] = $request->boolean('is_preview');

        $video->update($data);

        return back()->with('status', 'Video updated successfully.');
    }

    public function destroyVideo(CourseVideo $video)
    {
        if ($video->video_path && Storage::disk('local')->exists($video->video_path)) {
            Storage::disk('local')->delete($video->video_path);
        }
        if ($video->thumbnail && Storage::disk('public')->exists($video->thumbnail)) {
            Storage::disk('public')->delete($video->thumbnail);
        }
        $video->delete();
        return back()->with('status', 'Video deleted.');
    }

    /* ========== PURCHASES ========== */
    public function purchases()
    {
        $purchases = CoursePurchase::with(['user:id,name,phone,email', 'course:id,title'])
            ->latest()
            ->paginate(20);

        return Inertia::render('Admin/Courses/Purchases', [
            'purchases' => $purchases,
        ]);
    }

    public function approve(CoursePurchase $purchase)
    {
        abort_if($purchase->status !== 'pending', 400, 'Already processed.');

        $purchase->update([
            'status' => 'approved',
            'approved_at' => now(),
            'approved_by' => Auth::id(),
        ]);

        CourseAccess::updateOrCreate(
            ['user_id' => $purchase->user_id, 'course_id' => $purchase->course_id],
            ['granted_at' => now(), 'expires_at' => null]
        );

        return back()->with('status', 'Payment approved. User now has access.');
    }

    public function reject(Request $request, CoursePurchase $purchase)
    {
        $request->validate(['admin_note' => 'nullable|string|max:500']);

        $purchase->update([
            'status' => 'rejected',
            'admin_note' => $request->admin_note,
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        return back()->with('status', 'Payment rejected.');
    }
}
