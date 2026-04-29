<x-mail::message>
# {{ $type === 'password_reset' ? 'Reset your password' : 'Verify your email' }}

Your one-time code for **{{ config('app.name') }}**:

<x-mail::panel>
<p style="font-size:2.25rem;font-weight:700;letter-spacing:0.6rem;text-align:center;font-family:monospace;margin:0.5rem 0;">{{ $code }}</p>
</x-mail::panel>

This code expires in **10 minutes**. Do not share it with anyone.

If you didn't request this, you can safely ignore this email.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
