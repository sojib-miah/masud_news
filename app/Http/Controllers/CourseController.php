<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseVideo;
use App\Models\CoursePurchase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CourseController extends Controller
{
    /* ============================================================
     * 1) Course index — list all courses with lock/access status
     * ============================================================ */
    public function index()
    {
        $user = Auth::user();

        $courses = Course::where('status', 1)
            ->withCount('videos')
            ->with(['videos' => fn($q) => $q->where('status', 1)])
            ->latest()
            ->get()
            ->map(function ($course) use ($user) {
                $hasAccess = $user && $user->hasCourseAccess($course->id);
                $pendingPurchase = $user
                    ? CoursePurchase::where('user_id', $user->id)
                        ->where('course_id', $course->id)
                        ->where('status', 'pending')
                        ->exists()
                    : false;

                return [
                    'id' => $course->id,
                    'title' => $course->title,
                    'slug' => $course->slug,
                    'description' => $course->description,
                    'thumbnail' => $course->thumbnail
                        ? asset('storage/' . $course->thumbnail)
                        : null,
                    'price' => $course->price,
                    'preview_count' => $course->preview_count,
                    'videos_count' => $course->videos_count,
                    'has_access' => $hasAccess,
                    'pending' => $pendingPurchase,
                ];
            });

        return Inertia::render('FrontEnd/Courses/Index', [
            'courses' => $courses,
        ]);
    }

    /* ============================================================
     * 2) Course details — list videos with lock status
     * ============================================================ */
    public function show($slug)
    {
        $user = Auth::user();
        $course = Course::where('slug', $slug)
            ->where('status', 1)
            ->with(['videos' => fn($q) => $q->where('status', 1)->orderBy('sort_order')->orderBy('id')])
            ->firstOrFail();

        $hasAccess = $user && $user->hasCourseAccess($course->id);

        $videos = $course->videos->values()->map(function ($v, $idx) use ($hasAccess, $course) {
            // Preview logic: manual override OR first N videos free
            // $isFree = (bool) $v->is_preview;
            $isFree = (bool) $v->is_preview || $idx < $course->preview_count;
            $canWatch = $isFree || $hasAccess;

            return [
                'id' => $v->id,
                'title' => $v->title,
                'description' => $v->description,
                'thumbnail' => $v->thumbnail
                    ? asset('storage/' . $v->thumbnail)
                    : null,
                'duration' => $v->duration,
                'position' => $idx + 1,
                'is_free' => $isFree,
                'can_watch' => $canWatch,
            ];
        });

        $pendingPurchase = $user
            ? CoursePurchase::where('user_id', $user->id)
                ->where('course_id', $course->id)
                ->where('status', 'pending')
                ->first()
            : null;

        return Inertia::render('FrontEnd/Courses/Show', [
            'course' => [
                'id' => $course->id,
                'title' => $course->title,
                'slug' => $course->slug,
                'description' => $course->description,
                'thumbnail' => $course->thumbnail
                    ? asset('storage/' . $course->thumbnail)
                    : null,
                'price' => $course->price,
                'preview_count' => $course->preview_count,
            ],
            'videos' => $videos,
            'hasAccess' => $hasAccess,
            'pendingPurchase' => $pendingPurchase,
        ]);
    }

    /* ============================================================
     * 3) Video player — protected page
     * ============================================================ */
    public function watch($courseSlug, CourseVideo $video)
    {
        $user = Auth::user();
        abort_unless($user, 403);

        $course = $video->course;
        abort_unless($course->slug === $courseSlug, 404);

        // Access check
        $position = $course->videos()
            ->where('status', 1)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->pluck('id')
            ->search($video->id);

        // $isFree = (bool) $v->is_preview;
        $isFree = (bool) $video->is_preview || $position < $course->preview_count;
        $hasAccess = $user->hasCourseAccess($course->id);
        $canWatch = $isFree || $hasAccess;

        if (!$canWatch) {
            return redirect()
                ->route('courses.show', $course->slug)
                ->with('modal', [
                    'type' => 'warning',
                    'title' => 'কোর্স কেনা প্রয়োজন',
                    'message' => 'এই ভিডিও দেখতে কোর্সটি কিনতে হবে এবং অ্যাডমিনের অনুমোদন পেতে হবে।',
                ]);
        }

        return Inertia::render('FrontEnd/Courses/Watch', [
            'course' => [
                'id' => $course->id,
                'title' => $course->title,
                'slug' => $course->slug,
            ],
            'video' => [
                'id' => $video->id,
                'title' => $video->title,
                'description' => $video->description,
                'duration' => $video->duration,
            ],
            'isFree' => $isFree,
            'hasAccess' => $hasAccess,
        ]);
    }

    /* ============================================================
     * 4) Protected stream — no download
     * ============================================================ */
    public function stream(CourseVideo $video): StreamedResponse
    {
        $user = Auth::user();
        abort_unless($user, 403);

        $course = $video->course;

        $position = $course->videos()
            ->where('status', 1)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->pluck('id')
            ->search($video->id);

        // $isFree = (bool) $v->is_preview;
        $isFree = (bool) $video->is_preview || $position < $course->preview_count;
        $hasAccess = $user->hasCourseAccess($course->id);

        abort_unless($isFree || $hasAccess, 403, 'Access denied.');

        $disk = Storage::disk('local');
        $path = $video->video_path;

        abort_unless($disk->exists($path), 404);

        $size = $disk->size($path);
        $mime = $disk->mimeType($path) ?: 'video/mp4';

        return response()->stream(function () use ($disk, $path) {
            $stream = $disk->readStream($path);
            fpassthru($stream);
            fclose($stream);
        }, 200, [
            'Content-Type' => $mime,
            'Content-Length' => $size,
            'Accept-Ranges' => 'bytes',
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
            'Pragma' => 'no-cache',
            'Expires' => '0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /* ============================================================
     * 5) Purchase request
     * ============================================================ */
    public function purchase(Request $request, Course $course)
    {
        $user = Auth::user();
        abort_unless($user, 403);

        // Already has access?
        if ($user->hasCourseAccess($course->id)) {
            return back()->withErrors(['purchase' => 'আপনি ইতিমধ্যে এই কোর্সে অ্যাক্সেস পেয়েছেন।']);
        }

        $data = $request->validate([
            'payment_method' => 'required|string|max:50',
            'transaction_id' => 'required|string|max:100',
            'payment_proof' => 'nullable|image|max:4096',
        ]);

        // Prevent duplicate pending
        $exists = CoursePurchase::where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->where('status', 'pending')
            ->exists();

        if ($exists) {
            return back()->withErrors([
                'purchase' => 'আপনার একটি পেন্ডিং পেমেন্ট রিকোয়েস্ট আছে।',
            ]);
        }

        if ($request->hasFile('payment_proof')) {
            $data['payment_proof'] = $request->file('payment_proof')->store('payments', 'public');
        }

        $data['user_id'] = $user->id;
        $data['course_id'] = $course->id;
        $data['amount'] = $course->price;
        $data['status'] = 'pending';

        CoursePurchase::create($data);

        return redirect()
            ->route('courses.show', $course->slug)
            ->with('status', 'আপনার পেমেন্ট রিকোয়েস্ট জমা হয়েছে। অ্যাডমিন অনুমোদনের জন্য অপেক্ষা করুন।');
    }
}