<?php

namespace App\Http\Controllers\Admin\Api;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $auth)
    {
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'remember' => 'nullable|boolean',
        ]);

        return response()->json($this->auth->login($data));
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'mobile' => 'nullable|string|max:30',
        ]);

        return response()->json($this->auth->register($data), 201);
    }

    public function logout(Request $request)
    {
        $this->auth->logout($request->user());

        return response()->json(['message' => 'Successfully logged out.']);
    }

    public function me(Request $request)
    {
        return response()->json($this->auth->payload($request->user()));
    }

    public function refresh(Request $request)
    {
        $user = $request->user();
        $this->auth->logout($user);

        return response()->json($this->auth->session($user));
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => 'sometimes|required|email|max:255|unique:users,email,'.$user->id,
            'mobile' => 'nullable|string|max:30',
            'password' => 'nullable|string|min:8|confirmed',
        ]);

        $this->auth->guardedUpdate($user, $data);

        return response()->json($this->auth->payload($user->refresh()));
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = $request->user();

        if (! Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'message' => 'The current password is incorrect.',
                'errors' => ['current_password' => ['The current password is incorrect.']],
            ], 422);
        }

        $user->update(['password' => Hash::make($request->password)]);
        $user->tokens()->where('name', 'admin-panel')->delete();

        return response()->json([
            'message' => 'Password updated successfully.',
            'access_token' => $user->createToken('admin-panel')->plainTextToken,
            'token_type' => 'Bearer',
        ]);
    }
}
