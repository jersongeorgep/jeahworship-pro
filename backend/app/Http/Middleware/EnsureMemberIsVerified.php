<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks members whose contact points have not been verified yet.
 *
 * The short-lived registration token only unlocks the verification endpoints.
 * Everything else in the member area needs a fully verified account.
 */
class EnsureMemberIsVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $member = $request->user();

        if (! $member instanceof User || ! $member->isFullyVerified()) {
            return response()->json([
                'message' => 'Please verify your email address and mobile number to continue.',
                'errors' => ['verification' => ['Account verification is incomplete.']],
            ], 403);
        }

        return $next($request);
    }
}
