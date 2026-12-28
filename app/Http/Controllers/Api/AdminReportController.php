<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminReportController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->validate(['status' => 'nullable|in:open,resolved,dismissed'])['status'] ?? 'open';

        $reports = Report::with(['listing.owner:id,name', 'user:id,name,email'])
            ->where('status', $status)->latest()->limit(100)->get();

        return response()->json(['data' => $reports->map(fn ($r) => [
            'id'         => $r->id,
            'reason'     => $r->reason,
            'reason_label' => Report::REASONS[$r->reason] ?? $r->reason,
            'message'    => $r->message,
            'status'     => $r->status,
            'created_at' => $r->created_at->diffForHumans(),
            'listing'    => ['id' => $r->listing->id, 'name' => $r->listing->name, 'claimed' => $r->listing->isClaimed()],
            'listing_open_scams' => $r->listing->reports()->where('reason', 'scam')->where('status', 'open')->distinct('user_id')->count('user_id'),
            'owner'      => $r->listing->owner?->name,
            'reporter'   => $r->user ? "{$r->user->name} ({$r->user->email})" : null,
        ])]);
    }

    /** Hands an unclaimed (OpenStreetMap) listing to the user who asked to claim it. */
    public function approveClaim(Request $request, Report $report)
    {
        abort_unless($report->reason === 'claim' && $report->user, 422, 'This is not an ownership claim.');

        $listing = $report->listing;
        abort_if($listing->status === 'closed', 422, 'This location is closed. Confirm it has reopened before approving a claim.');
        abort_if($listing->isClaimed(), 422, 'This place already has an owner.');

        DB::transaction(function () use ($report, $listing) {
            $claimant = $report->user;
            if ($claimant->role === 'student') {
                $claimant->update(['role' => 'owner']);
            }

            // The admin has checked ownership (by phone) before approving, so the place starts out verified.
            $listing->forceFill(['user_id' => $claimant->id, 'source' => 'owner', 'price_confirmed_at' => null, 'price_source' => null, 'verified_at' => now()])->save();
            $report->update(['status' => 'resolved']);
            Report::where('listing_id', $listing->id)->where('reason', 'claim')->where('status', 'open')->update(['status' => 'dismissed']);
        });

        ActivityLog::record($request->user(), 'claim.approve', $listing, 'Gave "'.$listing->name.'" to '.$report->user->name.' after a claim');

        return response()->json(['ok' => true]);
    }

    public function update(Request $request, Report $report)
    {
        $data = $request->validate(['status' => 'required|in:open,resolved,dismissed']);
        $report->update($data);
        ActivityLog::record($request->user(), 'report.'.$data['status'], $report->listing, ucfirst($data['status']).' a report ('.$report->reason.') on "'.$report->listing->name.'"');

        return response()->json(['ok' => true]);
    }
}
