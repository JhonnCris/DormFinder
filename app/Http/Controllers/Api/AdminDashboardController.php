<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Inquiry;
use App\Models\Listing;
use App\Models\Report;
use App\Models\Suggestion;
use App\Models\User;

class AdminDashboardController extends Controller
{
    /** Counts that tell an admin what needs attention today. */
    public function overview()
    {
        $stale = now()->subDays(config('davao.price_stale_days', 60));

        return response()->json([
            'needs_attention' => [
                'pending_listings'    => Listing::where('status', 'pending')->count(),
                'open_reports'        => Report::where('status', 'open')->count(),
                'open_claims'         => Report::where('status', 'open')->where('reason', 'claim')->count(),
                'pending_suggestions' => Suggestion::where('status', 'pending')->count(),
            ],
            'directory' => [
                'live_places'      => Listing::approved()->count(),
                'owner_run'        => Listing::approved()->where('source', 'owner')->count(),
                'unclaimed'        => Listing::approved()->where('source', 'osm')->count(),
                'verified_owners'  => Listing::approved()->whereNotNull('verified_at')->count(),
                'with_price'       => Listing::approved()->whereNotNull('price_min')->count(),
                'stale_prices'     => Listing::approved()->whereNotNull('price_min')
                    ->where(fn ($q) => $q->whereNull('price_confirmed_at')->orWhere('price_confirmed_at', '<', $stale))->count(),
            ],
            'activity' => [
                'inquiries_7d' => Inquiry::where('created_at', '>=', now()->subDays(7))->count(),
                'new_users_7d' => User::where('created_at', '>=', now()->subDays(7))->count(),
            ],
        ]);
    }

    public function activity()
    {
        $rows = ActivityLog::with('user:id,name')->latest('id')->limit(50)->get();

        return response()->json(['data' => $rows->map(fn ($r) => [
            'id'      => $r->id,
            'who'     => $r->user?->name ?? 'System',
            'action'  => $r->action,
            'summary' => $r->summary,
            'when'    => $r->created_at->diffForHumans(),
        ])]);
    }
}
