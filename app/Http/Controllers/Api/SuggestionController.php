<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Listing;
use App\Models\Suggestion;
use App\Services\PhotoRehoster;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SuggestionController extends Controller
{
    /** Signed-in users suggest a price, room count, phone number or photo for a place. */
    public function store(Request $request, Listing $listing)
    {
        abort_unless($listing->status === 'approved', 404);
        abort_if($listing->isClaimed(), 422, 'This place has an owner. Ask them to update it, or report a problem instead.');

        $data = $request->validate([
            'price_min'       => 'nullable|integer|min:0|max:1000000',
            'price_max'       => 'nullable|integer|gte:price_min|max:1000000',
            'rooms_available' => 'nullable|integer|min:0|max:500',
            'contact_phone'   => ['nullable', 'string', 'regex:/^[0-9+\-\s()]{7,30}$/'],
            'photo_url'       => ['nullable', 'url:https', 'max:500'],
            'photo_credit'    => 'nullable|string|max:120',
            'note'            => 'nullable|string|max:500',
        ], ['contact_phone.regex' => 'Enter a valid phone number, for example 0917 123 4567.']);

        if (collect($data)->only(['price_min', 'rooms_available', 'contact_phone', 'photo_url'])->filter(fn ($v) => $v !== null && $v !== '')->isEmpty()) {
            abort(422, 'Add at least a price, room count, phone number or photo link.');
        }

        $pending = Suggestion::where('listing_id', $listing->id)->where('user_id', $request->user()->id)->where('status', 'pending')->count();
        abort_if($pending >= 3, 429, 'You already have suggestions waiting for review on this place. Thanks for your patience.');

        $suggestion = new Suggestion($data);
        $suggestion->listing_id = $listing->id;
        $suggestion->user_id = $request->user()->id;
        $suggestion->save();

        return response()->json(['ok' => true], 201);
    }

    public function index(Request $request)
    {
        $status = $request->validate(['status' => 'nullable|in:pending,approved,rejected'])['status'] ?? 'pending';

        $rows = Suggestion::with(['listing:id,name,price_min,price_max,rooms_available,contact_phone', 'user:id,name,email'])
            ->where('status', $status)->latest()->limit(100)->get();

        return response()->json(['data' => $rows->map(fn ($s) => [
            'id'        => $s->id,
            'listing'   => ['id' => $s->listing->id, 'name' => $s->listing->name],
            'current'   => $s->listing->only(['price_min', 'price_max', 'rooms_available', 'contact_phone']),
            'suggested' => $s->only(['price_min', 'price_max', 'rooms_available', 'contact_phone', 'photo_url', 'photo_credit', 'note']),
            'by'        => "{$s->user->name} ({$s->user->email})",
            'created_at' => $s->created_at->diffForHumans(),
        ])]);
    }

    /** Applies the suggested details to the listing, then closes the suggestion. */
    public function approve(Request $request, Suggestion $suggestion, PhotoRehoster $rehoster)
    {
        abort_unless($suggestion->status === 'pending', 422, 'This suggestion was already handled.');
        $listing = $suggestion->listing;
        abort_if($listing->isClaimed(), 422, 'This place now has an owner; the suggestion is out of date.');

        DB::transaction(function () use ($suggestion, $listing, $rehoster) {
            if ($suggestion->price_min !== null) {
                $listing->forceFill([
                    'price_min' => $suggestion->price_min,
                    'price_max' => $suggestion->price_max,
                    'price_confirmed_at' => now(),
                    'price_source' => 'community',
                ]);
            }
            if ($suggestion->rooms_available !== null) $listing->rooms_available = $suggestion->rooms_available;
            if ($suggestion->contact_phone && ! $listing->contact_phone) $listing->contact_phone = $suggestion->contact_phone;
            $listing->save();

            if ($suggestion->photo_url && $listing->photos()->count() < 6) {
                $photo = $listing->photos()->create([
                    'url' => $suggestion->photo_url,
                    'credit' => $suggestion->photo_credit,
                    'sort' => (int) $listing->photos()->max('sort') + 1,
                ]);
                $rehoster->rehost($photo); // keeps the link if the copy fails
            }

            $suggestion->forceFill(['status' => 'approved'])->save();
        });

        ActivityLog::record($request->user(), 'suggestion.approve', $listing, "Approved a community suggestion for \"{$listing->name}\"");

        return response()->json(['ok' => true]);
    }

    public function reject(Request $request, Suggestion $suggestion)
    {
        abort_unless($suggestion->status === 'pending', 422, 'This suggestion was already handled.');
        $suggestion->forceFill(['status' => 'rejected'])->save();
        ActivityLog::record($request->user(), 'suggestion.reject', $suggestion->listing, "Rejected a community suggestion for \"{$suggestion->listing->name}\"");

        return response()->json(['ok' => true]);
    }
}
