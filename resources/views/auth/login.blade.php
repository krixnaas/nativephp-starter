<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Login &mdash; {{ config('app.name') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen flex items-center justify-center bg-gray-100 dark:bg-gray-900 p-4">
        <div class="w-full max-w-sm">
            <h1 class="text-2xl font-semibold text-center text-gray-900 dark:text-white mb-8">
                Sign in to {{ config('app.name') }}
            </h1>

            <form id="login-form" class="bg-white dark:bg-gray-800 rounded-2xl shadow p-8 flex flex-col gap-5" novalidate>
                <div id="error-banner" class="hidden rounded-lg bg-red-50 dark:bg-red-900/30 px-4 py-3 text-sm text-red-700 dark:text-red-400"></div>

                <div class="flex flex-col gap-1.5">
                    <label for="email" class="text-sm font-medium text-gray-700 dark:text-gray-300">Email</label>
                    <input
                        id="email" name="email" type="email" autocomplete="email" required
                        class="rounded-xl border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2.5 text-sm text-gray-900 dark:text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition"
                        placeholder="you@example.com"
                    >
                    <p id="email-error" class="hidden text-xs text-red-600 dark:text-red-400"></p>
                </div>

                <div class="flex flex-col gap-1.5">
                    <div class="flex items-center justify-between">
                        <label for="password" class="text-sm font-medium text-gray-700 dark:text-gray-300">Password</label>
                        <a href="{{ route('forgot-password') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
                            Forgot password?
                        </a>
                    </div>
                    <input
                        id="password" name="password" type="password" autocomplete="current-password" required
                        class="rounded-xl border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2.5 text-sm text-gray-900 dark:text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition"
                        placeholder="••••••••"
                    >
                    <p id="password-error" class="hidden text-xs text-red-600 dark:text-red-400"></p>
                </div>

                <button
                    type="submit"
                    id="submit-btn"
                    class="w-full rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:opacity-50 disabled:cursor-not-allowed transition"
                >
                    Sign in
                </button>

                <p class="text-center text-sm text-gray-500 dark:text-gray-400">
                    Don't have an account?
                    <a href="{{ route('register') }}" class="font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">Register</a>
                </p>
            </form>
        </div>

        <script type="module">
            const form = document.getElementById('login-form');
            const submitBtn = document.getElementById('submit-btn');
            const errorBanner = document.getElementById('error-banner');

            function showFieldError(field, message) {
                const el = document.getElementById(field + '-error');
                if (el) { el.textContent = message; el.classList.remove('hidden'); }
            }

            function clearErrors() {
                errorBanner.classList.add('hidden');
                ['email', 'password'].forEach(f => {
                    const el = document.getElementById(f + '-error');
                    if (el) { el.textContent = ''; el.classList.add('hidden'); }
                });
            }

            form.addEventListener('submit', async function (e) {
                e.preventDefault();
                clearErrors();
                submitBtn.disabled = true;
                submitBtn.textContent = 'Signing in…';

                try {
                    const { data } = await axios.post('/api/auth/login', {
                        email: document.getElementById('email').value,
                        password: document.getElementById('password').value,
                    });

                    localStorage.setItem('auth_token', data.token);
                    axios.defaults.headers.common['Authorization'] = `Bearer ${data.token}`;

                    window.location.href = '{{ route('dashboard') }}';
                } catch (err) {
                    const data = err.response?.data;
                    const status = err.response?.status;

                    if (status === 403 && data?.email) {
                        // Email not verified — redirect to verify
                        localStorage.setItem('otp_email', data.email);
                        localStorage.setItem('otp_expires_at', Date.now() + 10 * 60 * 1000);
                        localStorage.setItem('otp_resend_at', Date.now());
                        window.location.href = `/verify-email?email=${encodeURIComponent(data.email)}`;
                        return;
                    }

                    if (status === 422) {
                        const errors = data?.errors ?? {};
                        Object.entries(errors).forEach(([field, messages]) => showFieldError(field, messages[0]));
                        if (data?.message && !Object.keys(errors).length) {
                            errorBanner.textContent = data.message;
                            errorBanner.classList.remove('hidden');
                        }
                    } else {
                        errorBanner.textContent = data?.message ?? 'Something went wrong. Please try again.';
                        errorBanner.classList.remove('hidden');
                    }
                } finally {
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Sign in';
                }
            });
        </script>
    </body>
</html>
