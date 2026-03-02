<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    protected array $allowedTypes = ['inviter', 'report', 'attendee', 'verifier', 'scanner', 'registration_desk', 'print_manager'];

    public function show(string $type = 'attendee')
    {
        abort_unless(in_array($type, $this->allowedTypes, true), 404);

        return view('auth.login', [
            'type' => $type,
            'title' => $this->titleFor($type),
        ]);
    }

    public function authenticate(Request $request, string $type)
    {
        abort_unless(in_array($type, $this->allowedTypes, true), 404);

        $validated = $request->validate([
            'identifier' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        // For attendee login, use mobile number only
        $field = $type === 'attendee' ? 'mobile' : (filter_var($validated['identifier'], FILTER_VALIDATE_EMAIL) ? 'email' : 'mobile');

        $user = User::where($field, $validated['identifier'])
            ->where('user_type', $type)
            ->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'identifier' => 'Invalid credentials for this module.',
            ]);
        }

        if ($user->status !== User::STATUS_ACTIVE) {
            throw ValidationException::withMessages([
                'identifier' => 'This account is inactive. Please contact the summit team.',
            ]);
        }

        Auth::login($user, $request->boolean('remember'));
        
        $user->forceFill(['last_logged_in_at' => now()])->save();

        return redirect()->intended(route($this->redirectRouteFor($type)));
    }

    public function logout()
    {
        Auth::logout();

        return redirect()->route('landing')->with('status', 'You have been signed out.');
    }

    protected function redirectRouteFor(string $type): string
    {
        return match ($type) {
            'inviter' => 'invitations.index',
            'report' => 'reports.index',
            'verifier' => 'verification.index',
            'scanner' => 'gates.index',
            'registration_desk' => 'registration.desk.index',
            'print_manager' => 'print-manager.index',
            default => 'qr.card',
        };
    }

    protected function titleFor(string $type): string
    {
        return match ($type) {
            'inviter' => 'Invite Console Login',
            'report' => 'Registration Intelligence Login',
            'verifier' => 'Onsite Check-In Login',
            'scanner' => 'Gate Scanner Login',
            'registration_desk' => 'Registration Desk Login',
            'print_manager' => 'Print Manager Login',
            default => 'Attendee Login',
        };
    }
}
