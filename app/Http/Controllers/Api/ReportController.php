<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Models\Report;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    /** Students flag wrong prices, full places, bad pins, or scams. */
    public function store(Request $request, Listing $listing)
    {
        abort_unless($listing->status === 'approved', 404);

        $data = $request->validate([
            'reason'  => 'required|in:' . implode(',', array_keys(Report::REASONS)),
            'message' => 'nullable|string|max:1000',
        ]);

        // Reporting the same problem twice just updates the open report.
        Report::updateOrCreate(
            ['listing_id' => $listing->id, 'user_id' => $request->user()->id, 'reason' => $data['reason'], 'status' => 'open'],
            ['message' => $data['message'] ?? null]
        );

        // Several different people flagging a scam pulls the place back into the admin review queue.
        $scamFlags = Report::where('listing_id', $listing->id)->where('reason', 'scam')->where('status', 'open')->distinct('user_id')->count('user_id');
        if ($scamFlags >= config('davao.scam_auto_hide', 3) && $listing->status === 'approved') {
            $listing->forceFill(['status' => 'pending', 'verified_at' => null])->save();
        }

        return response()->json(['ok' => true], 201);
    }
}
