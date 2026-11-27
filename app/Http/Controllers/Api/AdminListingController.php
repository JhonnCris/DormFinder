<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ListingResource;
use App\Models\ActivityLog;
use App\Models\Listing;
use Illuminate\Http\Request;

class AdminListingController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->validate(['status' => 'nullable|in:pending,approved,rejected'])['status'] ?? 'pending';

        return ListingResource::collection(
            Listing::with(['owner', 'photos', 'amenities'])
                ->withCount(['reports as open_reports_count' => fn ($q) => $q->where('status', 'open')])
                ->where('status', $status)->latest()->paginate(50)
        );
    }

    /** Admin confirms (or withdraws confirmation) that the owner really runs this place. */
    public function verify(Request $request, Listing $listing)
    {
        $data = $request->validate(['verified' => 'required|boolean']);
        abort_unless($listing->isClaimed(), 422, 'Only places with an owner can be verified.');

        $listing->forceFill(['verified_at' => $data['verified'] ? now() : null])->save();
        $verb = $data['verified'] ? 'Verified' : 'Removed the verified badge from';
        ActivityLog::record($request->user(), 'listing.verify', $listing, "$verb \"{$listing->name}\"");

        return new ListingResource($listing->load(['owner', 'photos', 'amenities']));
    }

    public function updateStatus(Request $request, Listing $listing)
    {
        $data = $request->validate(['status' => 'required|in:approved,rejected,pending']);
        $listing->forceFill($data)->save(); // status is deliberately not mass-assignable
        ActivityLog::record($request->user(), 'listing.'.$data['status'], $listing, ucfirst($data['status'])." \"{$listing->name}\"");

        return new ListingResource($listing->load(['owner', 'photos', 'amenities']));
    }
}
