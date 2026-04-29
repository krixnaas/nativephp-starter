<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Mail\OtpMail;
use App\Models\Otp;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Mail;

class PasswordResetController extends Controller
{
    public function sendCode(ForgotPasswordRequest $request): JsonResponse
    {
        $user = User::where('email', $request->email)->first();

        if ($user) {
            if (! Otp::canResend($request->email, 'password_reset')) {
                return response()->json(['message' => 'Please wait before requesting a new code.'], 429);
            }

            $code = Otp::generate($request->email, 'password_reset');
            Mail::to($user->email)->send(new OtpMail($code, 'password_reset'));
        }

        return response()->json(['message' => 'If this email is registered, a reset code has been sent.']);
    }

    public function reset(ResetPasswordRequest $request): JsonResponse
    {
        $user = User::where('email', $request->email)->first();

        if (! $user || ! Otp::verify($request->email, 'password_reset', $request->code)) {
            return response()->json(['message' => 'Invalid or expired reset code.'], 422);
        }

        $user->update(['password' => $request->password]);
        $user->tokens()->delete();

        return response()->json(['message' => 'Password reset successfully. Please sign in.']);
    }
}
