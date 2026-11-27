<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:100',
            'email'    => 'required|email|max:150|unique:users,email',
            'password' => 'required|string|min:8|max:100',
            'role'     => 'required|in:student,owner',   // admins are created via seeder/tinker only
            'phone'    => 'nullable|string|max:30',
        ]);

        $user = User::create($data);
        $this->sendVerification($user);

        return response()->json([
            'token' => $user->createToken('web')->plainTextToken,
            'user'  => $this->present($user),
        ], 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        // Lock a given email + IP out for 15 minutes after 5 wrong passwords, so guessing is not practical.
        $throttleKey = Str::lower($data['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $minutes = (int) ceil(RateLimiter::availableIn($throttleKey) / 60);
            throw ValidationException::withMessages(['email' => "Too many failed attempts. Try again in $minutes minute(s), or reset your password."]);
        }

        $user = User::where('email', $data['email'])->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($throttleKey, 15 * 60);
            throw ValidationException::withMessages(['email' => 'Email or password is incorrect.']);
        }
        RateLimiter::clear($throttleKey);

        return response()->json([
            'token' => $user->createToken('web')->plainTextToken,
            'user'  => $this->present($user),
        ]);
    }

    /** Always answers the same way so nobody can probe which emails have accounts. */
    public function forgotPassword(Request $request)
    {
        $data = $request->validate(['email' => 'required|email']);

        try {
            Password::sendResetLink($data);
        } catch (\Throwable $e) {
            Log::warning('Password reset email failed: '.$e->getMessage());
        }

        return response()->json(['message' => 'If that email has an account, a reset link is on its way.']);
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'token'    => 'required|string',
            'email'    => 'required|email',
            'password' => 'required|string|min:8|max:100',
        ]);

        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            $user->tokens()->delete(); // sign out every device
            // Opening the emailed link proves the address is theirs.
            if (! $user->hasVerifiedEmail()) {
                $user->markEmailAsVerified();
            }
            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'This reset link is invalid or has expired. Request a new one.']);
        }

        return response()->json(['message' => 'Password updated. You can log in now.']);
    }

    public function changePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|string',
            'password'         => 'required|string|min:8|max:100|different:current_password',
        ]);

        $user = $request->user();
        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => 'Your current password is incorrect.']);
        }

        $user->update(['password' => $data['password']]);
        // Keep this session, sign out all the others.
        $user->tokens()->where('id', '!=', $user->currentAccessToken()->id)->delete();

        return response()->json(['message' => 'Password changed.']);
    }

    public function resendVerification(Request $request)
    {
        $user = $request->user();
        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'Your email is already verified.']);
        }
        $this->sendVerification($user);

        return response()->json(['message' => 'Verification email sent. Check your inbox.']);
    }

    public function me(Request $request)
    {
        return response()->json(['user' => $this->present($request->user())]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    private function sendVerification(User $user): void
    {
        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            Log::warning('Verification email failed: '.$e->getMessage());
        }
    }

    private function present(User $u): array
    {
        return [
            'id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role,
            'phone' => $u->phone, 'verified' => $u->hasVerifiedEmail(),
        ];
    }
}
