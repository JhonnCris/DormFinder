<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\Listing;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /** One review per user per listing; posting again updates it. */
    public function store(Request $request, Listing $listing)
    {
        abort_unless($listing->status === 'approved', 404);
        abort_if($listing->user_id === $request->user()->id, 403, 'You cannot review your own listing.');

        $data = $request->validate([
            'rating'  => 'required|integer|between:1,5',
            'comment' => 'nullable|string|max:1000',
            'stayed'  => 'accepted',
        ], ['stayed.accepted' => 'Please confirm that you stayed at or visited this place.']);

        // "Verified contact": the reviewer messaged this place through Dorm Finder first.
        $verified = Inquiry::where('listing_id', $listing->id)->where('user_id', $request->user()->id)->exists();

        $review = $listing->reviews()->updateOrCreate(
            ['user_id' => $request->user()->id],
            ['rating' => $data['rating'], 'comment' => $data['comment'] ?? null, 'verified' => $verified]
        );

        return response()->json(['id' => $review->id, 'rating' => $review->rating], 201);
    }
}
