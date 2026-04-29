<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Reset Password &mdash; {{ config('app.name') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen flex items-center justify-center bg-gray-100 dark:bg-gray-900 p-4">
        <div class="w-full max-w-sm">

            {{-- Icon --}}
            <div class="flex justify-center mb-6">
                <div class="w-16 h-16 rounded-2xl bg-indigo-100 dark:bg-indigo-900/40 flex items-center justify-center">
                    <svg class="w-8 h-8 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 0 1 21.75 8.25Z"/>
                    </svg>
                </div>
            </div>

            <h1 class="text-2xl font-semibold text-center text-gray-900 dark:text-white mb-2">Create new password</h1>
            <p class="text-sm text-center text-gray-500 dark:text-gray-400 mb-8">
                Enter the code sent to<br>
                <span id="display-email" class="font-medium text-gray-700 dark:text-gray-300"></span>
            </p>

            {{-- Success state --}}
            <div id="success-card" class="hidden bg-white dark:bg-gray-800 rounded-2xl shadow p-8 text-center flex flex-col items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-green-100 dark:bg-green-900/40 flex items-center justify-center">
                    <svg class="w-6 h-6 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/>
                    </svg>
                </div>
                <div>
                    <p class="font-medium text-gray-900 dark:text-white">Password reset!</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Redirecting you to sign in…</p>
                </div>
            </div>

            {{-- Form --}}
            <form id="reset-form" class="bg-white dark:bg-gray-800 rounded-2xl shadow p-8 flex flex-col gap-6" novalidate>
                <div id="error-banner" class="hidden rounded-lg bg-red-50 dark:bg-red-900/30 px-4 py-3 text-sm text-red-700 dark:text-red-400"></div>

                {{-- OTP boxes --}}
                <div class="flex flex-col gap-2">
                    <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Verification code</label>
                    <div class="flex justify-center gap-2">
                        @for ($i = 0; $i < 6; $i++)
                            <input
                                type="text"
                                inputmode="numeric"
                                maxlength="1"
                                class="otp-input w-11 h-14 text-center text-xl font-semibold border-2 border-gray-200 dark:border-gray-600 rounded-xl bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-white focus:border-indigo-500 focus:bg-white dark:focus:bg-gray-600 focus:outline-none transition"
                            >
                        @endfor
                    </div>

                    {{-- Timer --}}
                    <div class="flex items-center justify-center gap-1.5 text-xs mt-1">
                        <svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                        </svg>
                        <span class="text-gray-500 dark:text-gray-400">Expires in <span id="timer-value" class="font-medium text-gray-700 dark:text-gray-200">10:00</span></span>
                    </div>
                </div>

                {{-- New password --}}
                <div class="flex flex-col gap-1.5">
                    <label for="password" class="text-sm font-medium text-gray-700 dark:text-gray-300">New password</label>
                    <input
                        id="password" name="password" type="password" autocomplete="new-password" required
                        class="rounded-xl border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2.5 text-sm text-gray-900 dark:text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition"
                        placeholder="••••••••"
                    >
                    <p id="password-error" class="hidden text-xs text-red-600 dark:text-red-400"></p>
                </div>

                {{-- Confirm password --}}
                <div class="flex flex-col gap-1.5">
                    <label for="password_confirmation" class="text-sm font-medium text-gray-700 dark:text-gray-300">Confirm new password</label>
                    <input
                        id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required
                        class="rounded-xl border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2.5 text-sm text-gray-900 dark:text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition"
                        placeholder="••••••••"
                    >
                </div>

                <div class="flex flex-col gap-3">
                    <button
                        type="submit"
                        id="submit-btn"
                        class="w-full rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:opacity-50 disabled:cursor-not-allowed transition"
                    >
                        Reset password
                    </button>

                    <div class="flex items-center justify-center gap-2 text-sm text-gray-500 dark:text-gray-400">
                        <span>Didn't get the code?</span>
                        <button
                            type="button"
                            id="resend-btn"
                            disabled
                            class="font-medium text-indigo-600 dark:text-indigo-400 hover:text-indigo-500 disabled:text-gray-400 dark:disabled:text-gray-600 disabled:cursor-not-allowed transition"
                        >
                            Resend<span id="resend-timer"></span>
                        </button>
                    </div>
                </div>
            </form>

            <div class="mt-6 text-center">
                <a href="{{ route('login') }}" class="inline-flex items-center gap-1 text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/>
                    </svg>
                    Back to sign in
                </a>
            </div>
        </div>

        <script type="module">
            const params = new URLSearchParams(window.location.search);
            const email = params.get('email') || '';

            if (!email) {
                window.location.href = '{{ route('forgot-password') }}';
            }

            document.getElementById('display-email').textContent = email;

            // --- OTP input ---
            const inputs = Array.from(document.querySelectorAll('.otp-input'));

            inputs.forEach((input, idx) => {
                input.addEventListener('keydown', e => {
                    if (e.key === 'Backspace' && !input.value && idx > 0) {
                        inputs[idx - 1].focus();
                    }
                });
                input.addEventListener('input', () => {
                    input.value = input.value.replace(/\D/g, '').slice(0, 1);
                    if (input.value && idx < inputs.length - 1) {
                        inputs[idx + 1].focus();
                    }
                });
                input.addEventListener('paste', e => {
                    e.preventDefault();
                    const digits = e.clipboardData.getData('text').replace(/\D/g, '').slice(0, 6);
                    digits.split('').forEach((ch, i) => { if (inputs[i]) inputs[i].value = ch; });
                    inputs[Math.min(digits.length, inputs.length - 1)].focus();
                });
            });

            const getCode = () => inputs.map(i => i.value).join('');

            // --- Timer ---
            const timerValue = document.getElementById('timer-value');
            const resendBtn = document.getElementById('resend-btn');
            const resendTimer = document.getElementById('resend-timer');

            let expiresAt = parseInt(localStorage.getItem('otp_expires_at') || '0');
            let resendAt = parseInt(localStorage.getItem('otp_resend_at') || '0');

            if (!expiresAt || expiresAt < Date.now()) {
                expiresAt = Date.now() + 10 * 60 * 1000;
                resendAt = Date.now() + 60 * 1000;
                localStorage.setItem('otp_expires_at', expiresAt);
                localStorage.setItem('otp_resend_at', resendAt);
            }

            function tick() {
                const now = Date.now();
                const remaining = Math.max(0, expiresAt - now);
                const resendRemaining = Math.max(0, resendAt - now);
                const mins = String(Math.floor(remaining / 60000)).padStart(2, '0');
                const secs = String(Math.floor((remaining % 60000) / 1000)).padStart(2, '0');

                timerValue.textContent = remaining <= 0 ? 'expired' : `${mins}:${secs}`;
                if (remaining <= 0) {
                    timerValue.className = 'font-medium text-red-500';
                }

                if (resendRemaining <= 0) {
                    resendBtn.disabled = false;
                    resendTimer.textContent = '';
                } else {
                    resendBtn.disabled = true;
                    resendTimer.textContent = ` (${Math.ceil(resendRemaining / 1000)}s)`;
                }
            }

            tick();
            setInterval(tick, 1000);

            // --- Submit ---
            const form = document.getElementById('reset-form');
            const submitBtn = document.getElementById('submit-btn');
            const errorBanner = document.getElementById('error-banner');

            form.addEventListener('submit', async function (e) {
                e.preventDefault();

                const code = getCode();
                const password = document.getElementById('password').value;
                const passwordConfirmation = document.getElementById('password_confirmation').value;

                errorBanner.classList.add('hidden');
                document.getElementById('password-error').classList.add('hidden');

                if (code.length < 6) {
                    errorBanner.textContent = 'Please enter the complete 6-digit code.';
                    errorBanner.classList.remove('hidden');
                    return;
                }

                submitBtn.disabled = true;
                submitBtn.textContent = 'Resetting…';

                try {
                    await axios.post('/api/auth/reset-password', {
                        email,
                        code,
                        password,
                        password_confirmation: passwordConfirmation,
                    });

                    localStorage.removeItem('otp_expires_at');
                    localStorage.removeItem('otp_resend_at');

                    form.classList.add('hidden');
                    document.getElementById('success-card').classList.remove('hidden');

                    setTimeout(() => { window.location.href = '{{ route('login') }}'; }, 1500);
                } catch (err) {
                    const data = err.response?.data;
                    if (err.response?.status === 422) {
                        const errors = data?.errors ?? {};
                        if (errors.password) {
                            document.getElementById('password-error').textContent = errors.password[0];
                            document.getElementById('password-error').classList.remove('hidden');
                        } else {
                            errorBanner.textContent = data?.message ?? 'Invalid or expired reset code.';
                            errorBanner.classList.remove('hidden');
                        }
                    } else {
                        errorBanner.textContent = data?.message ?? 'Something went wrong. Please try again.';
                        errorBanner.classList.remove('hidden');
                    }
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Reset password';
                }
            });

            // --- Resend ---
            resendBtn.addEventListener('click', async () => {
                resendBtn.disabled = true;
                resendBtn.textContent = 'Sending…';

                try {
                    await axios.post('/api/auth/forgot-password', { email });

                    expiresAt = Date.now() + 10 * 60 * 1000;
                    resendAt = Date.now() + 60 * 1000;
                    localStorage.setItem('otp_expires_at', expiresAt);
                    localStorage.setItem('otp_resend_at', resendAt);
                    inputs.forEach(i => i.value = '');
                    inputs[0].focus();
                    errorBanner.classList.add('hidden');
                } catch (err) {
                    errorBanner.textContent = err.response?.data?.message ?? 'Could not resend. Please try again.';
                    errorBanner.classList.remove('hidden');
                } finally {
                    resendBtn.textContent = 'Resend';
                    resendTimer.textContent = '';
                }
            });

            inputs[0].focus();
        </script>
    </body>
</html>
