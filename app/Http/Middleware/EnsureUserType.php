<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserType
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$types): Response
    {
        $user = $request->user();

        if (!$user) {
            $type = $types[0] ?? 'attendee';

            return redirect()->route('login', ['type' => $type]);
        }

        if (!empty($types) && !in_array($user->user_type, $types, true)) {
            abort(403, 'You do not have access to this module.');
        }

        return $next($request);
    }
}
