<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Token authentication with Laravel Sanctum.
 * [Course-mentioned: Lecture 08 names Sanctum but demonstrates Passport. Sanctum is lighter and is
 *  the default API auth in Laravel 13: simple personal access tokens, no OAuth2 server needed.]
 */
class AuthController extends Controller
{
    // POST /api/v1/login  -> 200 { token, token_type, user }  |  401 wrong credentials  |  422 validation
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json(['message' => 'Invalid email or password.'], 401);
        }

        // Plain-text token is shown only once; only its SHA-256 hash is stored in personal_access_tokens.
        $token = $user->createToken('API Token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ]);
    }

    // POST /api/v1/logout  (Authorization: Bearer <token>) -> revokes the current token
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out.']);
    }
}
