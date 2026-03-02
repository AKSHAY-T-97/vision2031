<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    protected array $manageableTypes = [
        'inviter' => 'Inviter',
        'registration_desk' => 'Registration Desk',
        'report' => 'Report',
        'verifier' => 'Verifier',
        'scanner' => 'Scanner',
        'print_manager' => 'Print Manager',
    ];

    public function index()
    {
        return view('users.index', [
            'typeOptions' => $this->manageableTypes,
            'statusOptions' => User::statusOptions(),
        ]);
    }

    public function data(Request $request)
    {
        $columns = [
            'name',
            'user_type',
            'email',
            'status',
            'last_logged_in_at',
            'actions',
        ];

        $draw = (int) $request->input('draw', 1);
        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 25);

        $query = User::whereIn('user_type', array_keys($this->manageableTypes));

        // Global search
        $search = $request->input('search.value');
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', "%{$search}%");
            });
        }

        // Module filter
        if ($userType = $request->input('user_type')) {
            $query->where('user_type', $userType);
        }

        // Status filter
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $recordsTotal = User::whereIn('user_type', array_keys($this->manageableTypes))->count();
        $recordsFiltered = $query->count();

        // Ordering
        $orderColIndex = $request->input('order.0.column');
        $orderDir = $request->input('order.0.dir', 'asc');
        $orderColumn = $columns[$orderColIndex] ?? 'name';

        $rows = $query->orderBy($orderColumn, $orderDir)
            ->skip($start)
            ->take($length)
            ->get();

        $data = $rows->map(function ($user) {
            $statusOptions = User::statusOptions();
            $statusBadge = '<span class="badge ' . ($user->status === User::STATUS_ACTIVE ? 'bg-success' : 'bg-secondary') . '">'
                . e($statusOptions[$user->status] ?? ucfirst($user->status))
                . '</span>';

            $editButton = '<button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editUser-' . $user->id . '">Edit</button>';

            return [
                'name' => '<strong>' . e($user->name) . '</strong>',
                'user_type' => e($this->manageableTypes[$user->user_type] ?? ucfirst($user->user_type)),
                'email' => '<div>' . e($user->email ?? '—') . '</div><small class="text-muted">' . e($user->mobile) . '</small>',
                'status' => $statusBadge,
                'last_logged_in_at' => $user->last_logged_in_at?->format('d M Y H:i') ?? 'Never',
                'actions' => $editButton,
                'user_id' => $user->id,
                'user_data' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'mobile' => $user->mobile,
                    'user_type' => $user->user_type,
                    'status' => $user->status,
                ],
            ];
        });

        return response()->json([
            'draw' => $draw,
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')],
            'mobile' => ['required', 'string', 'max:20', Rule::unique('users', 'mobile')],
            'user_type' => ['required', Rule::in(array_keys($this->manageableTypes))],
            'status' => ['required', Rule::in(array_keys(User::statusOptions()))],
            'password' => ['required', 'string', 'min:8'],
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'mobile' => $validated['mobile'],
            'user_type' => $validated['user_type'],
            'status' => $validated['status'],
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('users.index')->with('status', 'User account created.');
    }

    public function update(Request $request, User $user)
    {
        abort_unless(in_array($user->user_type, array_keys($this->manageableTypes), true), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'mobile' => ['required', 'string', 'max:20', Rule::unique('users', 'mobile')->ignore($user->id)],
            'user_type' => ['required', Rule::in(array_keys($this->manageableTypes))],
            'status' => ['required', Rule::in(array_keys(User::statusOptions()))],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'mobile' => $validated['mobile'],
            'user_type' => $validated['user_type'],
            'status' => $validated['status'],
        ];

        if (!empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);

        return redirect()->route('users.index')->with('status', 'User updated.');
    }
}
