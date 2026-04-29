<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Forgot Password &mdash; {{ config('app.name') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen flex items-center justify-center bg-gray-100 dark:bg-gray-900 p-4">
        <div class="w-full max-w-sm">

            {{-- Icon --}}
            <div class="flex justify-center mb-6">
                <div class="w-16 h-16 rounded-2xl bg-indigo-100 dark:bg-indigo-900/40 flex items-center justify-center">
                    <svg class="w-8 h-8 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/>
                    </svg>
                </div>
            </div>

            <h1 class="text-2xl font-semibold text-center text-gray-900 dark:text-white mb-2">Forgot your password?</h1>
            <p class="text-sm text-center text-gray-500 dark:text-gray-400 mb-8">
                Enter your email and we'll send you a reset code.
            </p>

            {{-- Success state --}}
            <div id="success-card" class="hidden bg-white dark:bg-gray-800 rounded-2xl shadow p-8 text-center flex flex-col items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-green-100 dark:bg-green-900/40 flex items-center justify-center">
                    <svg class="w-6 h-6 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/>
                    </svg>
                </div>
                <div>
                    <p class="font-medium text-gray-900 dark:text-white">Check your email</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">If that address is registered, a reset code is on its way.</p>
                </div>
                <a id="continue-link" href="#"
                   class="w-full rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white hover:bg-indigo-500 transition text-center block">
                    Enter reset code
                </a>
            </div>

            {{-- Form --}}
            <form id="forgot-form" class="bg-white dark:bg-gray-800 rounded-2xl shadow p-8 flex flex-col gap-5" novalidate>
                <div id="error-banner" class="hidden rounded-lg bg-red-50 dark:bg-red-900/30 px-4 py-3 text-sm text-red-700 dark:text-red-400"></div>

                <div class="flex flex-col gap-1.5">
                    <label for="email" class="text-sm font-medium text-gray-700 dark:text-gray-300">Email address</label>
                    <input
                        id="email" name="email" type="email" autocomplete="email" required
                        class="rounded-xl border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2.5 text-sm text-gray-900 dark:text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition"
                        placeholder="you@example.com"
                    >
                    <p id="email-error" class="hidden text-xs text-red-600 dark:text-red-400"></p>
                </div>

                <button
                    type="submit"
                    id="submit-btn"
                    class="w-full rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:opacity-50 disabled:cursor-not-allowed transition"
                >
                    Send reset code
                </button>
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
            const form = document.getElementById('forgot-form');
            const submitBtn = document.getElementById('submit-btn');
            const errorBanner = document.getElementById('error-banner');
            const successCard = document.getElementById('success-card');
            const continueLink = document.getElementById('continue-link');

            form.addEventListener('submit', async function (e) {
                e.preventDefault();

                const emailVal = document.getElementById('email').value.trim();
                errorBanner.classList.add('hidden');
                document.getElementById('email-error').classList.add('hidden');

                if (!emailVal) {
                    document.getElementById('email-error').textContent = 'Please enter your email address.';
                    document.getElementById('email-error').classList.remove('hidden');
                    return;
                }

                submitBtn.disabled = true;
                submitBtn.textContent = 'Sending…';

                try {
                    await axios.post('/api/auth/forgot-password', { email: emailVal });

                    const expiresAt = Date.now() + 10 * 60 * 1000;
                    localStorage.setItem('otp_expires_at', expiresAt);
                    localStorage.setItem('otp_resend_at', Date.now() + 60 * 1000);

                    continueLink.href = `/reset-password?email=${encodeURIComponent(emailVal)}`;
                    form.classList.add('hidden');
                    successCard.classList.remove('hidden');
                } catch (err) {
                    if (err.response?.status === 429) {
                        errorBanner.textContent = 'Please wait before requesting another code.';
                    } else if (err.response?.status === 422) {
                        document.getElementById('email-error').textContent = 'Please enter a valid email address.';
                        document.getElementById('email-error').classList.remove('hidden');
                    } else {
                        errorBanner.textContent = 'Something went wrong. Please try again.';
                    }
                    errorBanner.classList.remove('hidden');
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Send reset code';
                }
            });
        </script>
    </body>
</html>
