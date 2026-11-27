<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureEmailVerified
{
    /** Owners must confirm their email before posting, so inquiries and reminders reach a real inbox. */
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        abort_unless(
            $user && ($user->isAdmin() || $user->hasVerifiedEmail()),
            403,
            'Please verify your email first. We sent you a link; use "Resend" in the owner dashboard if you cannot find it.'
        );

        return $next($request);
    }
}
