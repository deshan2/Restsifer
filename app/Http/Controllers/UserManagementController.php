<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    /**
     * Display the administrator user-management page.
     */
    public function page()
    {
        Gate::authorize('manage-users');

        return view('admin.users.index');
    }

    /**
     * Search, filter and paginate users.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('manage-users');

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => [
                'nullable',
                Rule::in([
                    'tenant',
                    'landlord',
                    'agent',
                    'administrator',
                    'support_moderator',
                ]),
            ],
            'status' => [
                'nullable',
                Rule::in(['active', 'pending', 'suspended', 'inactive']),
            ],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:50'],
        ]);

        $query = User::query()
            ->leftJoin('user_profiles', 'user_profiles.user_id', '=', 'users.id')
            ->select([
                'users.id',
                'users.name',
                'users.email',
                'users.phone',
                'users.role',
                'users.status',
                'users.email_verified_at',
                'users.created_at',
                'user_profiles.preferred_city',
                'user_profiles.photo_path',
            ]);

        if (! empty($validated['search'])) {
            $search = trim($validated['search']);

            $query->where(function ($builder) use ($search) {
                $builder->where('users.name', 'like', "%{$search}%")
                    ->orWhere('users.email', 'like', "%{$search}%")
                    ->orWhere('users.phone', 'like', "%{$search}%");
            });
        }

        if (! empty($validated['role'])) {
            $query->where('users.role', $validated['role']);
        }

        if (! empty($validated['status'])) {
            $query->where('users.status', $validated['status']);
        }

        $users = $query
            ->orderByDesc('users.created_at')
            ->orderByDesc('users.id')
            ->paginate($validated['per_page'] ?? 10);

        return response()->json([
            'data' => $users->items(),
            'meta' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
                'from' => $users->firstItem(),
                'to' => $users->lastItem(),
            ],
            'filters' => [
                'search' => $validated['search'] ?? '',
                'role' => $validated['role'] ?? '',
                'status' => $validated['status'] ?? '',
            ],
        ]);
    }

    /**
     * Retrieve one user's safe account details.
     */
    public function show(User $user): JsonResponse
    {
        Gate::authorize('manage-users');

        $details = User::query()
            ->leftJoin('user_profiles', 'user_profiles.user_id', '=', 'users.id')
            ->where('users.id', $user->id)
            ->first([
                'users.id',
                'users.name',
                'users.email',
                'users.phone',
                'users.role',
                'users.status',
                'users.email_verified_at',
                'users.created_at',
                'users.updated_at',
                'user_profiles.preferred_city',
                'user_profiles.photo_path',
            ]);

        return response()->json(['data' => $details]);
    }

    /**
     * Change a user's role with safeguards and audit logging.
     */
    public function updateRole(Request $request, User $user): JsonResponse
    {
        Gate::authorize('manage-users');

        $validated = $request->validate([
            'role' => [
                'required',
                Rule::in([
                    'tenant',
                    'landlord',
                    'agent',
                    'administrator',
                    'support_moderator',
                ]),
            ],
        ]);

        $actor = $request->user();
        $newRole = $validated['role'];

        if ($actor->id === $user->id && $newRole !== $actor->role) {
            abort(403, 'You cannot change your own administrator role.');
        }

        $changed = DB::transaction(function () use (
            $actor,
            $user,
            $newRole
        ): bool {
            $lockedUser = User::query()
                ->whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            $oldRole = $lockedUser->role;

            if ($oldRole === $newRole) {
                return false;
            }

            if (
                $lockedUser->status === 'active'
                && $oldRole === 'administrator'
                && $newRole !== 'administrator'
            ) {
                $activeAdministrators = User::query()
                    ->where('role', 'administrator')
                    ->where('status', 'active')
                    ->lockForUpdate()
                    ->get(['id']);

                if ($activeAdministrators->count() <= 1) {
                    abort(409, 'The last active administrator cannot be demoted.');
                }
            }

            $lockedUser->forceFill([
                'role' => $newRole,
            ])->save();

            AuditLog::create([
                'actor_id' => $actor->id,
                'action' => 'user.role_changed',
                'entity_type' => 'user',
                'entity_id' => $lockedUser->id,
                'description' => "User role changed from {$oldRole} to {$newRole}.",
                'created_at' => now(),
            ]);

            Notification::create([
                'user_id' => $lockedUser->id,
                'type' => 'account.role_changed',
                'title' => 'Account role updated',
                'body' => "Your account role has been changed to {$newRole}.",
                'created_at' => now(),
            ]);

            return true;
        });

        $user->refresh();

        return response()->json([
            'message' => $changed
                ? 'User role updated successfully.'
                : 'User already has the requested role.',
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role,
                'status' => $user->status,
            ],
        ]);
    }

    /**
     * Suspend or reactivate a user account.
     */
    public function updateStatus(Request $request, User $user): JsonResponse
    {
        Gate::authorize('manage-users');

        $validated = $request->validate([
            'status' => ['required', 'in:active,suspended'],
        ]);

        $actor = $request->user();
        $newStatus = $validated['status'];

        if ($actor->id === $user->id && $newStatus === 'suspended') {
            abort(403, 'You cannot suspend your own administrator account.');
        }

        $changed = DB::transaction(function () use (
            $actor,
            $user,
            $newStatus
        ): bool {
            $lockedUser = User::query()
                ->whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            $approvingLandlord = (
                $lockedUser->role === 'landlord'
                && $lockedUser->status === 'pending'
                && $newStatus === 'active'
            );

            if (
                ! $approvingLandlord
                && ! in_array($lockedUser->status, ['active', 'suspended'], true)
            ) {
                abort(409, 'Only pending landlord accounts can be approved. Other accounts must be active or suspended.');
            }

            if ($lockedUser->status === $newStatus) {
                return false;
            }

            if (
                $newStatus === 'suspended'
                && $lockedUser->role === 'administrator'
            ) {
                $activeAdministrators = User::query()
                    ->where('role', 'administrator')
                    ->where('status', 'active')
                    ->lockForUpdate()
                    ->get(['id']);

                if ($activeAdministrators->count() <= 1) {
                    abort(409, 'The last active administrator cannot be suspended.');
                }
            }

            $lockedUser->forceFill([
                'status' => $newStatus,
            ])->save();

            $suspended = $newStatus === 'suspended';

            AuditLog::create([
                'actor_id' => $actor->id,
                'action' => $approvingLandlord
                    ? 'user.landlord_approved'
                    : ($suspended ? 'user.suspended' : 'user.reactivated'),
                'entity_type' => 'user',
                'entity_id' => $lockedUser->id,
                'description' => $approvingLandlord
                    ? 'Landlord account approved by an administrator.'
                    : ($suspended
                        ? 'User account suspended by an administrator.'
                        : 'User account reactivated by an administrator.'),
                'created_at' => now(),
            ]);

            Notification::create([
                'user_id' => $lockedUser->id,
                'type' => $approvingLandlord
                    ? 'account.approved'
                    : ($suspended ? 'account.suspended' : 'account.reactivated'),
                'title' => $approvingLandlord
                    ? 'Landlord account approved'
                    : ($suspended ? 'Account suspended' : 'Account reactivated'),
                'body' => $approvingLandlord
                    ? 'Your landlord account has been approved. You can now sign in to Rentsifer.'
                    : ($suspended
                        ? 'Your Rentsifer account has been suspended. Please contact support if you need assistance.'
                        : 'Your Rentsifer account has been reactivated. You can now access your account again.'),
                'created_at' => now(),
            ]);

            return true;
        });

        $user->refresh();

        return response()->json([
            'message' => $changed
                ? 'User account status updated successfully.'
                : 'User account already has the requested status.',
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role,
                'status' => $user->status,
            ],
        ]);
    }
}