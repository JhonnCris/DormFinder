<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\Listing;
use App\Notifications\NewInquiry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class InquiryController extends Controller
{
    /** Public: students (logged in or not) message the owner of an approved listing. */
    public function store(Request $request, Listing $listing)
    {
        abort_unless($listing->status === 'approved', 404);
        abort_unless($listing->isClaimed(), 422, 'This place has no owner on Dorm Finder yet. Please call or message them directly.');

        // Honeypot: real people never see or fill this field.
        if ($request->filled('website')) {
            return response()->json(['ok' => true], 201);
        }

        $data = $request->validate([
            'name'         => 'required|string|max:100',
            'phone'        => ['required', 'string', 'regex:/^[0-9+\-\s()]{7,30}$/'],
            'email'        => 'nullable|email|max:150',
            'message'      => 'required|string|min:5|max:1000',
            'visit_date'   => 'nullable|date|after_or_equal:yesterday',
            'move_in_date' => 'nullable|date|after_or_equal:yesterday',
        ], ['phone.regex' => 'Enter a valid mobile number, for example 0917 123 4567.']);

        $inquiry = new Inquiry($data);
        $inquiry->listing_id = $listing->id;
        $inquiry->user_id = $request->user('sanctum')?->id;
        $inquiry->save();

        // An email problem must never lose the inquiry; the owner still sees it in the dashboard.
        try {
            $listing->owner?->notify(new NewInquiry($inquiry->load('listing')));
        } catch (\Throwable $e) {
            Log::warning('Inquiry email failed: ' . $e->getMessage());
        }

        return response()->json(['ok' => true], 201);
    }

    /** Owner inbox (admins see everything). */
    public function index(Request $request)
    {
        $user = $request->user();
        $status = $request->validate(['status' => 'nullable|in:new,contacted,closed'])['status'] ?? null;

        $base = Inquiry::query()->when(
            !$user->isAdmin(),
            fn ($q) => $q->whereHas('listing', fn ($l) => $l->where('user_id', $user->id))
        );

        $items = (clone $base)->with('listing:id,name')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest()->limit(200)->get();

        return response()->json([
            'new_count' => (clone $base)->where('status', 'new')->count(),
            'data' => $items->map(fn ($i) => [
                'id'           => $i->id,
                'listing'      => $i->listing->name,
                'listing_id'   => $i->listing_id,
                'name'         => $i->name,
                'phone'        => $i->phone,
                'email'        => $i->email,
                'message'      => $i->message,
                'visit_date'   => $i->visit_date?->format('M j, Y'),
                'move_in_date' => $i->move_in_date?->format('M j, Y'),
                'status'       => $i->status,
                'created_at'   => $i->created_at->diffForHumans(),
            ]),
        ]);
    }

    public function updateStatus(Request $request, Inquiry $inquiry)
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $inquiry->listing->user_id === $user->id, 403, 'This inquiry belongs to another owner.');

        $inquiry->update($request->validate(['status' => 'required|in:new,contacted,closed']));

        return response()->json(['ok' => true]);
    }
}
