<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Tymon\JWTAuth\Facades\JWTAuth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Socialite;

class AuthController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:api', ['except' => ['login', 'register', 'forgotPassword', 'resetPassword', 'socialRedirect', 'socialCallback']]);
    }

    // ----------------------
    // REGISTER
    // ----------------------
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users',
            'mobile'   => 'required|string|min:10|max:15|unique:users',
            'password' => 'required|string|min:6|confirmed',
            'is_vendor' => 'sometimes|boolean'
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        $isVendor = $request->boolean('is_vendor', false);
        
        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'mobile'   => $request->mobile,
            'password' => Hash::make($request->password),
            'is_vendor' => $isVendor,
            'vendor_status' => $isVendor ? 'pending' : null,
        ]);

        if ($isVendor) {
            // Assign 'user' role initially. Admin must approve to upgrade to 'vendor'
            $user->assignRole('user'); 
        } else {
            $user->assignRole('user'); // default role
        }

        $token = JWTAuth::fromUser($user);

        return response()->json([
            'user'       => $user,
            'token'      => $token,
            'token_type' => 'bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60
        ], 201);
    }

    // ----------------------
    // LOGIN (email OR mobile)
    // ----------------------
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'login'    => 'required|string',
            'password' => 'required|string|min:6',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        $login    = $request->input('login'); 
        $password = $request->input('password');

        // Detect if login is email or mobile
        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'mobile';

        if (! $token = auth('api')->attempt([$field => $login, 'password' => $password])) {
            return response()->json(['error' => 'Invalid login credentials'], 401);
        }

        return $this->respondWithToken($token);
    }

    protected function respondWithToken($token)
    {
        $user = auth()->user();
        $role = $user->getRoleNames()->first();  // returns: admin, supplier, customer, vendor, etc.

        return response()->json([
            'token' => $token,
            'user'  => $user,
            'role'  => $role,  // <-- IMPORTANT FOR REACT NATIVE
            'token_type' => 'bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60
        ]);
    }

    // ----------------------
    // FORGOT PASSWORD (send email link)
    // ----------------------
    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $status = Password::sendResetLink($request->only('email'));

        if ($status === Password::RESET_LINK_SENT) {
            return response()->json(['message' => 'Password reset link sent to your email']);
        }

        return response()->json(['error' => 'Unable to send reset link'], 500);
    }

    // ----------------------
    // RESET PASSWORD
    // ----------------------
    public function resetPassword(Request $request)
    {
        $request->validate([
            'token'    => 'required',
            'email'    => 'required|email',
            'password' => 'required|confirmed|min:6'
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user) use ($request) {
                $user->forceFill([
                    'password' => Hash::make($request->password),
                ])->save();
            }
        );

        if ($status == Password::PASSWORD_RESET) {
            return response()->json(['message' => 'Password successfully reset']);
        }

        return response()->json(['error' => 'Invalid token or email'], 500);
    }

    // ----------------------
    // AUTH USER
    // ----------------------
    public function me()
    {
        return response()->json(auth('api')->user());
    }

    public function logout()
    {
        auth('api')->logout();
        return response()->json(['message' => 'Successfully logged out']);
    }

    public function refresh()
    {
        return $this->respondWithToken(auth('api')->refresh());
    }

    

    // ----------------------
    // SOCIAL LOGIN
    // ----------------------
    public function socialRedirect($provider)
    {
        return Socialite::driver($provider)->stateless()->redirect();
    }

    public function socialCallback(Request $request, $provider)
    {
        try {
            $socialUser = Socialite::driver($provider)->stateless()->user();
        } catch (\Exception $e) {
            return response()->json(['error' => 'Unable to login with ' . $provider], 500);
        }

        $user = User::where('provider', $provider)
                    ->where('provider_id', $socialUser->getId())
                    ->orWhere('email', $socialUser->getEmail())
                    ->first();

        if (!$user) {
            $user = User::create([
                'name'        => $socialUser->getName(),
                'email'       => $socialUser->getEmail(),
                'mobile'      => null,
                'password'    => Hash::make(Str::random(10)),
                'provider'    => $provider,
                'provider_id' => $socialUser->getId(),
            ]);

            $user->assignRole('normal-user');
        }

        $token = JWTAuth::fromUser($user);

        return response()->json([
            'user'        => $user,
            'access_token'=> $token,
            'token_type'  => 'bearer',
            'expires_in'  => auth('api')->factory()->getTTL() * 60
        ]);
    }
}
