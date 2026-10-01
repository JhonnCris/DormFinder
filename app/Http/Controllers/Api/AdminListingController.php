<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ListingResource;
use App\Models\Listing;
use Illuminate\Http\Request;

class AdminListingController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->validate(['status' => 'nullable|in:pending,approved,rejected'])['status'] ?? 'pending';

        return ListingResource::collection(
            Listing::with(['owner', 'photos', 'amenities'])->where('status', $status)->latest()->paginate(50)
        );
    }

    public function updateStatus(Request $request, Listing $listing)
    {
        $data = $request->validate(['status' => 'required|in:approved,rejected,pending']);
        $listing->update($data);

        return new ListingResource($listing->load(['owner', 'photos', 'amenities']));
    }
}
