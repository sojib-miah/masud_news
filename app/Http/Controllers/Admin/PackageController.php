<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\PackageImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Inertia\Inertia;

class PackageController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/Packages/Index');
    }

    /* ==================== LIST ==================== */
    public function list(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        $packages = Package::with(['images', 'items'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            })
            ->orderByDesc('id')
            ->paginate(20);

        return response()->json($packages);
    }

    /* ==================== STORE ==================== */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'discount_price' => 'nullable|numeric|min:0|lte:price',
            'status' => 'required|boolean',

            'images' => 'required|array|min:1',
            'images.*' => 'image|mimes:jpg,jpeg,png,webp|max:2048',

            'items' => 'required|array|min:1',
            'items.*.name' => 'required|string|max:255',
            'items.*.unit' => 'nullable|string|max:50',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $package = DB::transaction(function () use ($request) {
                $package = Package::create([
                    'name' => $request->name,
                    'slug' => Str::slug($request->name) . '-' . time(),
                    'description' => $request->description,
                    'price' => $request->price,
                    'discount_price' => $request->discount_price,
                    'status' => (bool) $request->status,
                ]);

                foreach ($request->file('images') as $file) {
                    $path = $file->store('images/packages', 'public');
                    PackageImage::create([
                        'package_id' => $package->id,
                        'image' => $path,
                    ]);
                }

                foreach ($request->items as $item) {
                    $package->items()->create([
                        'name' => $item['name'],
                        'unit' => $item['unit'] ?? null,
                        'quantity' => $item['quantity'],
                    ]);
                }

                return $package;
            });

            return response()->json([
                'success' => true,
                'message' => 'Package created successfully.',
                'package' => $package->fresh(['images', 'items']),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Something went wrong: ' . $e->getMessage(),
            ], 500);
        }
    }

    /* ==================== UPDATE ==================== */
    public function update(Request $request, Package $package)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'discount_price' => 'nullable|numeric|min:0|lte:price',
            'status' => 'required|boolean',

            'images' => 'nullable|array',
            'images.*' => 'image|mimes:jpg,jpeg,png,webp|max:2048',

            'items' => 'required|array|min:1',
            'items.*.name' => 'required|string|max:255',
            'items.*.unit' => 'nullable|string|max:50',
            'items.*.quantity' => 'required|integer|min:1',

            'removed_image_ids' => 'nullable|array',
            'removed_image_ids.*' => 'integer|exists:package_images,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            DB::transaction(function () use ($request, $package) {
                $package->update([
                    'name' => $request->name,
                    'description' => $request->description,
                    'price' => $request->price,
                    'discount_price' => $request->discount_price,
                    'status' => (bool) $request->status,
                ]);

                // Remove specified images
                if ($request->filled('removed_image_ids')) {
                    $toDelete = PackageImage::whereIn('id', $request->removed_image_ids)
                        ->where('package_id', $package->id)
                        ->get();

                    foreach ($toDelete as $img) {
                        if (Storage::disk('public')->exists($img->image)) {
                            Storage::disk('public')->delete($img->image);
                        }
                        $img->delete();
                    }
                }

                // Add new images
                if ($request->hasFile('images')) {
                    foreach ($request->file('images') as $file) {
                        $path = $file->store('images/packages', 'public');
                        PackageImage::create([
                            'package_id' => $package->id,
                            'image' => $path,
                        ]);
                    }
                }

                // Replace items
                $package->items()->delete();
                foreach ($request->items as $item) {
                    $package->items()->create([
                        'name' => $item['name'],
                        'unit' => $item['unit'] ?? null,
                        'quantity' => $item['quantity'],
                    ]);
                }
            });

            return response()->json([
                'success' => true,
                'message' => 'Package updated successfully.',
                'package' => $package->fresh(['images', 'items']),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Something went wrong: ' . $e->getMessage(),
            ], 500);
        }
    }

    /* ==================== DELETE ==================== */
    public function destroy(Package $package)
    {
        foreach ($package->images as $img) {
            if (Storage::disk('public')->exists($img->image)) {
                Storage::disk('public')->delete($img->image);
            }
        }
        $package->delete();

        return response()->json([
            'success' => true,
            'message' => 'Package deleted successfully.',
        ]);
    }

    /* ==================== TOGGLE STATUS ==================== */
    public function toggle(Package $package)
    {
        $package->status = !$package->status;
        $package->save();

        return response()->json([
            'success' => true,
            'status' => $package->status,
        ]);
    }
}