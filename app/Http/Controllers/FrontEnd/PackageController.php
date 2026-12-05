<?php

namespace App\Http\Controllers\FrontEnd;

use App\Http\Controllers\Controller;
use App\Models\Package;
use Illuminate\Http\Request;

class PackageController extends Controller
{
    public function show($slug)
    {
        // Fetch the package details based on the slug
        $package = Package::where('slug', $slug)->firstOrFail();
        return 'ok';
        // Return the package details view with the package data
        // return view('frontend.package.details', compact('package'));
    }
}
