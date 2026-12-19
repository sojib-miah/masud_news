<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ad;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;

class AdController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/Ads/Index');
    }

    /**
     * List ads with search + pagination (JSON).
     * GET /admin/ads/list?search=...
     */
    public function list(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        $ads = Ad::query()
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($q2) use ($search) {
                    $q2->where('title', 'like', "%{$search}%")
                        ->orWhere('link', 'like', "%{$search}%")
                        ->orWhere('status', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('id')
            ->paginate(20);

        return response()->json($ads);
    }

    /**
     * Store a new ad.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'nullable|string|max:255',
            'image' => 'required|image|mimes:jpg,jpeg,png,webp,gif|max:2048',
            'link' => 'nullable|url|max:500',
            'status' => 'required|in:active,inactive',
            'position' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $imagePath = $request->file('image')->store('images/ads', 'public');

        $ad = Ad::create([
            'title' => $request->title,
            'image' => $imagePath,
            'link' => $request->link,
            'status' => $request->status,
            'position' => $request->position,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Ad created successfully.',
            'ad' => $ad,
        ]);
    }

    /**
     * Update an existing ad.
     */
    public function update(Request $request, Ad $ad)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'nullable|string|max:255',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:2048',
            'link' => 'nullable|url|max:500',
            'status' => 'required|in:active,inactive',
            'position' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Replace image if a new one is uploaded
        if ($request->hasFile('image')) {
            if ($ad->image && Storage::disk('public')->exists($ad->image)) {
                Storage::disk('public')->delete($ad->image);
            }
            $ad->image = $request->file('image')->store('images/ads', 'public');
        }

        $ad->title = $request->title;
        $ad->link = $request->link;
        $ad->status = $request->status;
        $ad->position = $request->position;
        $ad->save();

        return response()->json([
            'success' => true,
            'message' => 'Ad updated successfully.',
            'ad' => $ad->fresh(),
        ]);
    }

    /**
     * Delete an ad (removes image file too).
     */
    public function destroy(Ad $ad)
    {
        if ($ad->image && Storage::disk('public')->exists($ad->image)) {
            Storage::disk('public')->delete($ad->image);
        }
        $ad->delete();

        return response()->json([
            'success' => true,
            'message' => 'Ad deleted successfully.',
        ]);
    }

    /**
     * Toggle status quickly (optional, used by the toggle switch).
     * PATCH /admin/ads/{ad}/toggle
     */
    public function toggle(Ad $ad)
    {
        $ad->status = $ad->status === 'active' ? 'inactive' : 'active';
        $ad->save();

        return response()->json([
            'success' => true,
            'status' => $ad->status,
        ]);
    }
}
