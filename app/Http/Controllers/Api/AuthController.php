<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Models\UserActivityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
class AuthController extends Controller
{
    /**
     * Authenticate an active user by email or username and issue a Sanctum token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $login = $request->string('login')->toString();
        $password = $request->string('password')->toString();

        $user = User::query()
            ->where(function ($query) use ($login): void {
                $query->where('email', $login)
                    ->orWhere('username', $login);
            })
            ->first();

        if ($user === null || ! Hash::check($password, $user->password)) {
            UserActivityLog::record(
                actorId: $user?->id,
                subjectType: 'user',
                subjectId: $user?->id,
                action: 'user.login_failed',
                description: 'Failed login attempt.',
                metadata: ['login' => $login],
                request: $request
            );

            return response()->json([
                'message' => 'Invalid credentials.',
            ], 401);
        }

        if (! $user->is_active) {
            UserActivityLog::record(
                actorId: $user->id,
                subjectType: 'user',
                subjectId: $user->id,
                action: 'user.login_blocked_inactive',
                description: 'Inactive user attempted to authenticate.',
                metadata: ['login' => $login],
                request: $request
            );

            return response()->json([
                'message' => 'Your user account is inactive. Please contact an administrator.',
            ], 403);
        }

        $deviceName = $request->input('device_name', 'api-token');
        $token = $user->createToken((string) $deviceName)->plainTextToken;

        $user->forceFill(['last_login_at' => now()])->save();
        $user->load(['employee', 'roles.permissions', 'organizationalUnits']);

        UserActivityLog::record(
            actorId: $user->id,
            subjectType: 'user',
            subjectId: $user->id,
            action: 'user.login',
            description: 'User authenticated successfully.',
            metadata: ['must_change_password' => $user->must_change_password],
            request: $request
        );

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'must_change_password' => $user->must_change_password,
            'user' => new UserResource($user),
        ]);
    }

    /**
     * Revoke the current API access token.
     */
    public function logout(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $token = $user->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        UserActivityLog::record(
            actorId: $user->id,
            subjectType: 'user',
            subjectId: $user->id,
            action: 'user.logout',
            description: 'User logged out and revoked current access token.',
            request: $request
        );

        return response()->json([
            'message' => 'Logged out successfully.',
        ]);
    }

    /**
     * Return the authenticated user's profile, roles, permissions, and org scope.
     */
    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->load(['employee', 'roles.permissions', 'organizationalUnits']);

        $permissions = $user->isSuperAdmin()
            ? \App\Models\Permission::query()->orderBy('code')->pluck('code')->values()->all()
            : $user->roles
                ->where('is_active', true)
                ->flatMap(fn ($role) => $role->permissions->pluck('code'))
                ->unique()
                ->sort()
                ->values()
                ->all();

        return response()->json([
            'user' => new UserResource($user),
            'permissions' => $permissions,
            'has_global_organizational_scope' => $user->hasGlobalOrganizationalScope(),
            'authorized_organizational_unit_ids' => $user->authorizedOrganizationalUnitIds(),
        ]);
    }

    /**
     * Allow an authenticated user to change their own password (including forced rotation).
     */
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $currentToken = $user->currentAccessToken();
        $currentTokenId = $currentToken instanceof PersonalAccessToken ? $currentToken->id : null;

        DB::transaction(function () use ($user, $request, $currentTokenId): void {
            $user->forceFill([
                'password' => $request->string('password')->toString(),
                'must_change_password' => false,
                'password_changed_at' => now(),
            ])->save();

            // Revoke all other tokens while keeping the current session usable if desired.
            if ($currentTokenId !== null) {
                $user->tokens()->where('id', '!=', $currentTokenId)->delete();
            } else {
                $user->tokens()->delete();
            }

            UserActivityLog::record(
                actorId: $user->id,
                subjectType: 'user',
                subjectId: $user->id,
                action: 'user.password_changed',
                description: 'User changed their own password.',
                request: $request
            );
        });

        return response()->json([
            'message' => 'Password updated successfully.',
            'must_change_password' => false,
        ]);
    }

    /**
     * Initiate self-service password recovery without disclosing account existence.
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $email = $request->string('email')->toString();
        $user = User::query()->where('email', $email)->first();

        if ($user !== null && $user->is_active) {
            Password::broker()->sendResetLink(['email' => $user->email]);

            UserActivityLog::record(
                actorId: null,
                subjectType: 'user',
                subjectId: $user->id,
                action: 'user.password_reset_requested',
                description: 'Self-service password reset link requested.',
                metadata: ['email' => $email],
                request: $request
            );
        }

        return response()->json([
            'message' => 'If an active account matches that email address, recovery instructions have been sent.',
        ]);
    }

    /**
     * Complete self-service password recovery using a valid reset token.
     */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $email = $request->string('email')->toString();
        $targetUser = User::query()->where('email', $email)->first();

        if ($targetUser !== null && ! $targetUser->is_active) {
            return response()->json([
                'message' => 'Inactive accounts cannot reset passwords.',
            ], 403);
        }

        $status = Password::broker()->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) use ($request): void {
                DB::transaction(function () use ($user, $password, $request): void {
                    $user->forceFill([
                        'password' => $password,
                        'must_change_password' => false,
                        'password_changed_at' => now(),
                        'remember_token' => Str::random(60),
                    ])->save();

                    $user->tokens()->delete();

                    UserActivityLog::record(
                        actorId: $user->id,
                        subjectType: 'user',
                        subjectId: $user->id,
                        action: 'user.password_reset_completed',
                        description: 'User completed self-service password reset.',
                        request: $request
                    );
                });
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json([
                'message' => __($status),
            ], 422);
        }

        return response()->json([
            'message' => 'Password has been reset successfully.',
        ]);
    }
}
