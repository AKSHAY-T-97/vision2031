<?php

namespace App\Http\Controllers;

use App\Models\PublicInterest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicInterestController extends Controller
{
    public function create(): View
    {
        return view('public-interest.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:25', 'regex:/^[0-9+\\-\\s]{4,25}$/'],
            'participation_type' => ['required', 'in:delegate,exhibitor,partner'],
            'organization' => ['nullable', 'string', 'max:255'],
            'designation' => ['nullable', 'string', 'max:255'],
            'gate_session_id' => ['nullable', 'exists:gate_sessions,id'],
            'captcha' => ['required', 'captcha'],
        ], [
            'phone.regex' => 'Use digits, spaces, + or - (4-25 characters).',
        ]);

        PublicInterest::create([
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'participation_type' => $validated['participation_type'],
            'organization' => $validated['organization'] ?? null,
            'designation' => $validated['designation'] ?? null,
            'gate_session_id' => $validated['gate_session_id'] ?? null,
        ]);

        return redirect()
            ->route('public-interest.create')
            ->with('status', 'Thank you. Your interest has been recorded.');
    }
}
