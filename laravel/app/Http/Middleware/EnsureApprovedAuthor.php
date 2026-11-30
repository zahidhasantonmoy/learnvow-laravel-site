<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restricts Author Studio routes strictly to active users with the approved `author` add-on role.
 * Pending, rejected, or suspended authors and plain readers are blocked.
 */
class EnsureApprovedAuthor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->isApprovedAuthor()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => __('author.errors.approved_author_required'),
                    'error' => 'approved_author_required',
                ], 403);
            }

            abort(403, __('author.errors.approved_author_required'));
        }

        return $next($request);
    }
}
