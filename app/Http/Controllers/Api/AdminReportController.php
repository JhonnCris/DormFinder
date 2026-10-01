<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Report;
use Illuminate\Http\Request;

class AdminReportController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->validate(['status' => 'nullable|in:open,resolved,dismissed'])['status'] ?? 'open';

        $reports = Report::with(['listing.owner:id,name', 'user:id,name'])
            ->where('status', $status)->latest()->limit(100)->get();

        return response()->json(['data' => $reports->map(fn ($r) => [
            'id'         => $r->id,
            'reason'     => $r->reason,
            'reason_label' => Report::REASONS[$r->reason] ?? $r->reason,
            'message'    => $r->message,
            'status'     => $r->status,
            'created_at' => $r->created_at->diffForHumans(),
            'listing'    => ['id' => $r->listing->id, 'name' => $r->listing->name],
            'owner'      => $r->listing->owner?->name,
            'reporter'   => $r->user?->name,
        ])]);
    }

    public function update(Request $request, Report $report)
    {
        $data = $request->validate(['status' => 'required|in:open,resolved,dismissed']);
        $report->update($data);

        return response()->json(['ok' => true]);
    }
}
