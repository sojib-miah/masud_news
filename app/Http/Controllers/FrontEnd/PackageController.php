<?php

namespace App\Http\Controllers\FrontEnd;

use App\Http\Controllers\Controller;
use App\Models\Package;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PackageController extends Controller
{
    public function show($slug)
    {
        $package = Package::with(['images', 'items'])
            ->where('slug', $slug)
            ->where('status', 1)
            ->firstOrFail();

        $related = Package::with(['images'])
            ->where('status', 1)
            ->where('id', '!=', $package->id)
            ->orderByDesc('id')
            ->limit(4)
            ->get();

        return Inertia::render('FrontEnd/Reporter/PackageDetails', [
            'package' => $package,
            'related' => $related,
        ]);
    }
}
