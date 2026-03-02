<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\Registration;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        // Dashboard access control is handled by middleware (not.attendee).
        $metrics = [
            'invitations' => Invitation::count(),
            'registrations' => Registration::count(),
            'checked_in' => Registration::whereNotNull('checked_in_at')->count(),
        ];

        return view('dashboard.index', compact('user', 'metrics'));
    }
}
