<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\ResetUserPasswordRequest;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\ActivityLog;
use App\Models\PractitionerType;
use App\Models\User;
use App\Services\RolePermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(): JsonResponse
    {
        $query = User::with(['practitionerType', 'doctor']);

        // Clinic admins manage staff only — never expose super-admin accounts.
        if (request()->user()?->role === 'admin') {
            $query->where('role', '!=', 'superadmin');
        }

        return response()->json(UserResource::collection($query->get()));
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $ptId = null;
        if ($request->practitionerTypeId) {
            $pt = PractitionerType::where('uuid', $request->practitionerTypeId)->first();
            $ptId = $pt?->id;
        }

        $perms = RolePermissionService::mergeWithRoleDefaults(
            $request->role,
            $request->permissions ?? []
        );

        $user = User::create(array_merge([
            'name'                 => $request->name,
            'email'                => $request->email,
            'password'             => $request->password,
            'role'                 => $request->role,
            'practitioner_type_id' => $ptId,
        ], RolePermissionService::toDatabaseColumns($perms)));

        $user->load('practitionerType');

        return response()->json(new UserResource($user), 201);
    }

    public function show(string $uuid): JsonResponse
    {
        $user = User::where('uuid', $uuid)->with('practitionerType')->firstOrFail();
        $this->assertCanManage($user);

        return response()->json(new UserResource($user));
    }

    public function update(UpdateUserRequest $request, string $uuid): JsonResponse
    {
        $user = User::where('uuid', $uuid)->firstOrFail();
        $this->assertCanManage($user);

        $data = [];

        if ($request->has('name'))     $data['name']     = $request->name;
        if ($request->has('email'))    $data['email']     = $request->email;
        if ($request->has('password')) $data['password']  = $request->password;
        if ($request->has('isActive')) $data['is_active'] = $request->boolean('isActive');

        if ($request->has('role')) {
            $newRole = $request->role;
            if ($newRole === 'superadmin' && $request->user()->role !== 'superadmin') {
                return response()->json(['message' => 'Only a super admin can assign the superadmin role'], 403);
            }
            $data['role'] = $newRole;
        }

        if ($request->has('practitionerTypeId')) {
            $pt = PractitionerType::where('uuid', $request->practitionerTypeId)->first();
            $data['practitioner_type_id'] = $pt?->id;
        }

        if ($request->has('permissions')) {
            $data = array_merge($data, RolePermissionService::toDatabaseColumns($request->permissions));
        }

        $passwordChanged = array_key_exists('password', $data);
        $user->update($data);

        if ($passwordChanged) {
            $user->tokens()->delete();
            ActivityLog::log(
                $request->user()->id,
                'password_reset',
                'user',
                $user->uuid,
                null,
                ['by' => $request->user()->email]
            );
        }

        $user->load('practitionerType');

        return response()->json(new UserResource($user));
    }

    /**
     * Admin / superadmin: set a new password for any manageable user.
     */
    public function resetPassword(ResetUserPasswordRequest $request, string $uuid): JsonResponse
    {
        $user = User::where('uuid', $uuid)->firstOrFail();
        $this->assertCanManage($user);

        $user->update(['password' => $request->password]);
        $user->tokens()->delete();

        ActivityLog::log(
            $request->user()->id,
            'password_reset',
            'user',
            $user->uuid,
            null,
            ['by' => $request->user()->email]
        );

        return response()->json([
            'message' => 'Password updated successfully',
            'user'    => new UserResource($user->load('practitionerType')),
        ]);
    }

    public function destroy(string $uuid): JsonResponse
    {
        $user = User::where('uuid', $uuid)->firstOrFail();
        $this->assertCanManage($user);

        if ($user->id === request()->user()->id) {
            return response()->json(['message' => 'Cannot delete your own account'], 422);
        }

        $user->tokens()->delete();
        $user->delete();

        return response()->json(['message' => 'User deleted']);
    }

    private function assertCanManage(User $target): void
    {
        $actor = request()->user();
        if (! $actor) {
            abort(401);
        }

        if ($actor->role === 'superadmin') {
            return;
        }

        if ($actor->role !== 'admin') {
            abort(403, 'Forbidden');
        }

        if ($target->role === 'superadmin') {
            abort(403, 'Admins cannot manage super admin accounts');
        }
    }
}
