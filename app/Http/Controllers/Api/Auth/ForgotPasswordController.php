<?php
namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\PasswordResetChallenge;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class ForgotPasswordController extends Controller
{
    public function sendOtp(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = strtolower(trim($request->email));

        $user = User::where('email', $email)->first();

        if (!$user || !$user->recovery_email || !$user->recovery_email_verified) {
            return response()->json([
                'message' => 'If the account is eligible, an OTP will be sent to its recovery email.'
            ]);
        }

        $key = 'password-reset-send:' . $user->id;

        if (RateLimiter::tooManyAttempts($key . ':minute', 2) ||
            RateLimiter::tooManyAttempts($key . ':hour', 5)) {
            return response()->json([
                'message' => 'Please wait before requesting another OTP.'
            ], 429);
        }

        RateLimiter::hit($key . ':minute', 60);
        RateLimiter::hit($key . ':hour', 3600);

        $otp = (string) random_int(100000, 999999);

        $otpRecord = DB::transaction(function () use ($user, $otp) {
            $user->passwordResetOtps()->delete();
            $user->passwordResetChallenges()->delete();

            return $user->passwordResetOtps()->create([
                'otp' => Hash::make($otp),
                'expires_at' => now()->addMinutes(5),
                'attempts' => 0,
                'sent_at' => now(),
            ]);
        });

        try {
            Mail::raw(
                "Your password reset OTP is: {$otp}\n\nThis code expires in 5 minutes. Do not share it with anyone.",
                function ($message) use ($user) {
                    $message->to($user->recovery_email)
                        ->subject('Password Reset OTP');
                }
            );
        } catch (\Throwable $e) {
            $otpRecord->delete();

            report($e);

            return response()->json([
                'message' => 'Unable to send the verification code right now. Please try again later.'
            ], 500);
        }

        return response()->json([
            'message' => 'If the account is eligible, an OTP will be sent to its recovery email.'
        ]);
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
            'otp' => ['required', 'digits:6'],
        ]);

        $user = User::where('email', strtolower(trim($request->email)))->first();

        if (!$user) {
            return response()->json([
                'message' => 'Invalid or expired OTP.'
            ], 422);
        }

        $result = DB::transaction(function () use ($user, $request) {
            $otpRecord = $user->passwordResetOtps()
                ->whereNull('verified_at')
                ->where('expires_at', '>', now())
                ->latest()
                ->lockForUpdate()
                ->first();

            if (!$otpRecord || $otpRecord->attempts >= 5) {
                return null;
            }

            if (!Hash::check($request->otp, $otpRecord->otp)) {
                $otpRecord->increment('attempts');

                if ($otpRecord->attempts >= 5) {
                    $otpRecord->delete();
                }

                return null;
            }

            $otpRecord->delete();

            $user->passwordResetChallenges()->delete();

            $resetToken = Str::random(64);

            $user->passwordResetChallenges()->create([
                'token_hash' => hash('sha256', $resetToken),
                'expires_at' => now()->addMinutes(10),
            ]);

            return $resetToken;
        });

        if (!$result) {
            return response()->json([
                'message' => 'Invalid, expired, or exhausted OTP. Please request a new code.'
            ], 422);
        }

        return response()->json([
            'message' => 'OTP verified successfully.',
            'reset_token' => $result,
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'reset_token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $tokenHash = hash('sha256', $request->reset_token);

        $success = DB::transaction(function () use ($tokenHash, $request) {
            $challenge = PasswordResetChallenge::where('token_hash', $tokenHash)
                ->whereNull('used_at')
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->first();

            if (!$challenge) {
                return false;
            }

            $challenge->user->update([
                'password' => Hash::make($request->password),
                'remember_token' => Str::random(60),
            ]);

            $challenge->update([
                'used_at' => now(),
            ]);

            $challenge->user->passwordResetOtps()->delete();
            $challenge->user->passwordResetChallenges()
                ->where('id', '!=', $challenge->id)
                ->delete();

            return true;
        });

        if (!$success) {
            return response()->json([
                'message' => 'Password reset authorization is invalid, expired, or already used.'
            ], 422);
        }

        return response()->json([
            'message' => 'Password reset successful. You can now log in.'
        ]);
    }
}