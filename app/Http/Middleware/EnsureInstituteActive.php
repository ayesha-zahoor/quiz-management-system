<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureInstituteActive
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        // Super admin has no institute, so skip the check
        if ($user && $user->institute_id) {
            $institute = $user->institute;

            if (!$institute || !$institute->isActive()) {
                $user->tokens()->delete();   // log them out everywhere

                return response()->json([
                    'status'  => false,
                    'code'    => 'institute_inactive',
                    'message' => $institute
                        ? $institute->inactiveMessage()
                        : 'Your institute is no longer available.',
                ], 403);
            }
        }

        return $next($request);
    }
}