<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Register a new employer or job seeker account.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);
        $user->role = $data['role'];
        $user->status = User::STATUS_ACTIVE;
        $user->save();

        // Triggers the verification email (the User model implements MustVerifyEmail).
        event(new Registered($user));

        return $this->success(
            'Registration successful. Please check your email to verify your account.',
            ['user' => (new UserResource($user))->resolve()],
            201,
        );
    }

    /**
     * Log in and issue a Sanctum Bearer token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->first();

        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            return $this->error('Invalid email or password.', 401);
        }

        if (! $user->isActive()) {
            return $this->error('Your account has been suspended. Please contact support.', 403);
        }

        $minutes = config('sanctum.expiration');
        $expiresAt = $minutes ? now()->addMinutes((int) $minutes) : null;

        $token = $user->createToken($request->validated('device_name') ?? 'web', ['*'], $expiresAt);

        return $this->success('Login successful.', [
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt?->toIso8601String(),
            'user' => (new UserResource($user))->resolve(),
        ]);
    }

    /**
     * Revoke the token used for this request.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return $this->success('Logged out successfully.');
    }

    /**
     * Return the authenticated user.
     */
    public function me(Request $request): JsonResponse
    {
        return $this->success('Authenticated user retrieved.', [
            'user' => (new UserResource($request->user()))->resolve(),
        ]);
    }
}