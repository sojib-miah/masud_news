<?php

namespace App\Http\Controllers\FrontEnd;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function add(Request $request)
    {
        // Validate the request data
        $request->validate([
            'package_id' => 'required|exists:packages,id',
            'quantity' => 'required|integer|min:1',
        ]);

        // Add the package to the cart (this is a placeholder, implement your cart logic here)
        // For example, you might use a session or a database table to store cart items

        return response()->json(['message' => 'Package added to cart successfully.']);
    }
}
