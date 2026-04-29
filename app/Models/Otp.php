<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

class Otp extends Model
{
    protected $fillable = ['email', 'type', 'code', 'expires_at'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    public static function generate(string $email, string $type): string
    {
        self::where('email', $email)->where('type', $type)->delete();

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        self::create([
            'email' => $email,
            'type' => $type,
            'code' => Hash::make($code),
            'expires_at' => now()->addMinutes(10),
        ]);

        return $code;
    }

    public static function verify(string $email, string $type, string $code): bool
    {
        $otp = self::where('email', $email)
            ->where('type', $type)
            ->where('expires_at', '>', now())
            ->first();

        if (! $otp || ! Hash::check($code, $otp->code)) {
            return false;
        }

        $otp->delete();

        return true;
    }

    public static function canResend(string $email, string $type): bool
    {
        return ! self::where('email', $email)
            ->where('type', $type)
            ->where('created_at', '>', now()->subSeconds(60))
            ->exists();
    }
}
