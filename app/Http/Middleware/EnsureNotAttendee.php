<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureNotAttendee
{
    /**
     * Handle an incoming request.
     * Redirect attendees to their QR card or abort if unauthenticated.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        if ($user->isType('attendee')) {
            // Redirect attendees to their personal QR card view
            return redirect()->route('qr.card');
        }

        return $next($request);
    }
}
