<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function index(Request $request)
    {
        return response()->json([
            'ids' => $request->user()->favorites()->approved()->pluck('listings.id'),
        ]);
    }

    public function toggle(Request $request, Listing $listing)
    {
        abort_unless($listing->status === 'approved', 404);

        $result = $request->user()->favorites()->toggle($listing->id);

        return response()->json(['favorited' => count($result['attached']) > 0]);
    }
}
