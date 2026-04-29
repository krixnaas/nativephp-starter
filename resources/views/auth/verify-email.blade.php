<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Verify Email &mdash; {{ config('app.name') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen flex items-center justify-center bg-gray-100 dark:bg-gray-900 p-4">
        <div class="w-full max-w-sm">

            {{-- Icon --}}
            <div class="flex justify-center mb-6">
                <div class="w-16 h-16 rounded-2xl bg-indigo-100 dark:bg-indigo-900/40 flex items-center justify-center">
                    <svg class="w-8 h-8 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75"/>
                    </svg>
                </div>
            </div>

            <h1 class="text-2xl font-semibold text-center text-gray-900 dark:text-white mb-2">Check your email</h1>
            <p class="text-sm text-center text-gray-500 dark:text-gray-400 mb-8">
                We sent a 6-digit code to<br>
                <span id="display-email" class="font-medium text-gray-700 dark:text-gray-300"></span>
            </p>

            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow p-8 flex flex-col gap-6">
                <div id="error-banner" class="hidden rounded-lg bg-red-50 dark:bg-red-900/30 px-4 py-3 text-sm text-red-700 dark:text-red-400"></div>

                {{-- OTP boxes --}}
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
                <div class="flex items-center justify-center gap-1.5 text-sm">
                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                    </svg>
                    <span id="timer" class="text-gray-500 dark:text-gray-400">Code expires in <span id="timer-value" class="font-medium text-gray-700 dark:text-gray-200">10:00</span></span>
                </div>

                <button
                    id="verify-btn"
                    class="w-full rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:opacity-50 disabled:cursor-not-allowed transition"
                >
                    Verify code
                </button>

                {{-- Resend --}}
                <div class="text-center">
                    <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Didn't receive it?</p>
                    <button
                        id="resend-btn"
                        disabled
                        class="text-sm font-medium text-indigo-600 dark:text-indigo-400 hover:text-indigo-500 disabled:text-gray-400 dark:disabled:text-gray-600 disabled:cursor-not-allowed transition"
                    >
                        <span id="resend-label">Resend code</span>
                        <span id="resend-timer" class="text-gray-400 dark:text-gray-500"></span>
                    </button>
                </div>
            </div>

            <p class="mt-6 text-center text-sm text-gray-500 dark:text-gray-400">
                Wrong account?
                <a href="{{ route('login') }}" class="font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">Sign in</a>
            </p>
        </div>

        <script type="module">
            const params = new URLSearchParams(window.location.search);
            const email = params.get('email') || localStorage.getItem('otp_email') || '';

            if (!email) {
                window.location.href = '{{ route('login') }}';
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
                    const next = Math.min(digits.length, inputs.length - 1);
                    inputs[next].focus();
                });
            });

            const getCode = () => inputs.map(i => i.value).join('');

            // --- Timer ---
            const timerValue = document.getElementById('timer-value');
            const timerWrapper = document.getElementById('timer');
            const resendBtn = document.getElementById('resend-btn');
            const resendLabel = document.getElementById('resend-label');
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

                if (remaining <= 0) {
                    timerValue.textContent = 'expired';
                    timerWrapper.className = 'flex items-center justify-center gap-1.5 text-sm text-red-500';
                } else {
                    timerValue.textContent = `${mins}:${secs}`;
                }

                if (resendRemaining <= 0) {
                    resendBtn.disabled = false;
                    resendTimer.textContent = '';
                } else {
                    resendBtn.disabled = true;
                    const rs = Math.ceil(resendRemaining / 1000);
                    resendTimer.textContent = ` (${rs}s)`;
                }
            }

            tick();
            const tickInterval = setInterval(tick, 1000);

            // --- Verify ---
            const verifyBtn = document.getElementById('verify-btn');
            const errorBanner = document.getElementById('error-banner');

            verifyBtn.addEventListener('click', async () => {
                const code = getCode();
                if (code.length < 6) {
                    errorBanner.textContent = 'Please enter the complete 6-digit code.';
                    errorBanner.classList.remove('hidden');
                    return;
                }

                errorBanner.classList.add('hidden');
                verifyBtn.disabled = true;
                verifyBtn.textContent = 'Verifying…';

                try {
                    const { data } = await axios.post('/api/auth/verify-email', { email, code });

                    localStorage.setItem('auth_token', data.token);
                    localStorage.removeItem('otp_expires_at');
                    localStorage.removeItem('otp_resend_at');
                    localStorage.removeItem('otp_email');
                    axios.defaults.headers.common['Authorization'] = `Bearer ${data.token}`;

                    window.location.href = '{{ route('dashboard') }}';
                } catch (err) {
                    errorBanner.textContent = err.response?.data?.message ?? 'Something went wrong. Please try again.';
                    errorBanner.classList.remove('hidden');
                    verifyBtn.disabled = false;
                    verifyBtn.textContent = 'Verify code';
                }
            });

            // --- Resend ---
            resendBtn.addEventListener('click', async () => {
                resendBtn.disabled = true;
                resendLabel.textContent = 'Sending…';

                try {
                    await axios.post('/api/auth/resend-verification', { email });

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
                    resendLabel.textContent = 'Resend code';
                }
            });

            inputs[0].focus();
        </script>
    </body>
</html>
