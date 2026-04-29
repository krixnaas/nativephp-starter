<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResendVerificationRequest;
use App\Http\Requests\Auth\VerifyEmailRequest;
use App\Mail\OtpMail;
use App\Models\Otp;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Mail;

class VerifyEmailController extends Controller
{
    public function verify(VerifyEmailRequest $request): JsonResponse
    {
        $user = User::where('email', $request->email)->first();

        if (! $user || ! Otp::verify($request->email, 'email_verification', $request->code)) {
            return response()->json(['message' => 'Invalid or expired verification code.'], 422);
        }

        $user->email_verified_at = now();
        $user->save();

        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json(['user' => $user, 'token' => $token]);
    }

    public function resend(ResendVerificationRequest $request): JsonResponse
    {
        $user = User::where('email', $request->email)
            ->whereNull('email_verified_at')
            ->first();

        if (! $user) {
            return response()->json(['message' => 'A new verification code has been sent if applicable.']);
        }

        if (! Otp::canResend($request->email, 'email_verification')) {
            return response()->json(['message' => 'Please wait before requesting a new code.'], 429);
        }

        $code = Otp::generate($request->email, 'email_verification');
        Mail::to($user->email)->send(new OtpMail($code, 'email_verification'));

        return response()->json(['message' => 'A new verification code has been sent.']);
    }
}
